<?php
/**
 * Handler & data loader terpusat untuk manajemen akun admin/pengunjung.
 * Seluruh aksi POST divalidasi dengan requireRole('admin') + CSRF dan diproses langsung di /admin/.
 */
if (!defined('ADMIN_ROUTER_ENTRY')) {
    http_response_code(403);
    exit('Akses langsung ditolak. Gunakan portal /admin/.');
}

function handleAdminAccountRequest(PDO $pdo, array $currentUser): array
{
    $errors = [];
    $form = [
        'nama' => '',
        'username' => '',
        'email' => '',
        'role' => 'admin',
        'nim' => '',
        'divisi_prodi' => 'Divisi Teknik & Program MMTC Radio',
        'no_hp' => '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['account_action'])) {
        requireValidCsrf();
        $action = trim((string) $_POST['account_action']);

        if ($action === 'create') {
            foreach ($form as $k => $_) {
                $form[$k] = trim((string) ($_POST[$k] ?? ''));
            }
            $form['username'] = (string) preg_replace('/\s+/', ' ', $form['username']);
            $form['email'] = strtolower($form['email']);
            $password = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['password_confirm'] ?? '');

            if (mb_strlen($form['nama']) < 3) {
                $errors[] = 'Nama lengkap minimal 3 karakter.';
            }
            if (!preg_match('/^[a-zA-Z0-9_ .-]{3,60}$/', $form['username'])) {
                $errors[] = 'Username harus 3–60 karakter (huruf, angka, spasi, titik, strip, atau garis bawah).';
            }
            if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format email tidak valid.';
            }
            if (!in_array($form['role'], ['admin', 'mahasiswa'], true)) {
                $errors[] = 'Peran (role) tidak valid.';
            }
            if (mb_strlen($password) < 8) {
                $errors[] = 'Kata sandi minimal 8 karakter.';
            }
            if ($password !== $confirm) {
                $errors[] = 'Konfirmasi kata sandi tidak cocok.';
            }

            if (empty($errors)) {
                $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?)');
                $chk->execute([$form['email'], $form['username']]);
                if ((int) $chk->fetchColumn() > 0) {
                    $errors[] = 'Email atau username sudah terdaftar.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $avatar = $form['role'] === 'admin' ? 'assets/img/avatar-sarah.jpg' : 'assets/img/avatar-raka.jpg';
                    $ins = $pdo->prepare('INSERT INTO users (nama, username, email, password_hash, role, nim, divisi_prodi, no_hp, avatar, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
                    $ins->execute([
                        $form['nama'],
                        $form['username'],
                        $form['email'],
                        $hash,
                        $form['role'],
                        $form['nim'] !== '' ? $form['nim'] : ($form['role'] === 'admin' ? 'STAF-TEK' : 'MAHASISWA'),
                        $form['divisi_prodi'] !== '' ? $form['divisi_prodi'] : ($form['role'] === 'admin' ? 'Divisi Teknik & Program MMTC Radio' : 'Mahasiswa STMM'),
                        $form['no_hp'] !== '' ? $form['no_hp'] : '-',
                        $avatar,
                    ]);
                    $newId = (int) $pdo->lastInsertId();
                    addAuditLog(
                        $pdo,
                        (int) $currentUser['id'],
                        'CREATE_USER',
                        'user',
                        $newId,
                        "Menambahkan akun {$form['role']} '{$form['username']}' ({$form['email']})."
                    );
                    setFlash('success', "Akun {$form['role']} '{$form['username']}' berhasil didaftarkan.");
                    header('Location: ' . url('admin/#akun'));
                    exit;
                }
            }
        } elseif ($action === 'toggle_active') {
            $targetId = (int) ($_POST['user_id'] ?? 0);
            if ($targetId === (int) $currentUser['id']) {
                setFlash('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai.');
            } elseif ($targetId > 0) {
                $st = $pdo->prepare('SELECT id, username, role, is_active FROM users WHERE id = ? LIMIT 1');
                $st->execute([$targetId]);
                $target = $st->fetch();
                if ($target) {
                    $newState = ((int) $target['is_active'] === 1) ? 0 : 1;
                    $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newState, $targetId]);
                    $stateLabel = $newState === 1 ? 'diaktifkan' : 'dinonaktifkan';
                    addAuditLog(
                        $pdo,
                        (int) $currentUser['id'],
                        'TOGGLE_USER_STATUS',
                        'user',
                        $targetId,
                        "Akun '{$target['username']}' ({$target['role']}) {$stateLabel}."
                    );
                    setFlash('success', "Akun '{$target['username']}' berhasil {$stateLabel}.");
                }
            }
            header('Location: ' . url('admin/#akun'));
            exit;
        } elseif ($action === 'reset_password') {
            $targetId = (int) ($_POST['user_id'] ?? 0);
            $newPass = (string) ($_POST['new_password'] ?? '');
            if ($targetId <= 0 || mb_strlen($newPass) < 8) {
                setFlash('error', 'Kata sandi baru minimal 8 karakter.');
            } else {
                $st = $pdo->prepare('SELECT id, username FROM users WHERE id = ? LIMIT 1');
                $st->execute([$targetId]);
                $target = $st->fetch();
                if ($target) {
                    $hash = password_hash($newPass, PASSWORD_DEFAULT);
                    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $targetId]);
                    addAuditLog(
                        $pdo,
                        (int) $currentUser['id'],
                        'RESET_USER_PASSWORD',
                        'user',
                        $targetId,
                        "Mereset kata sandi untuk akun '{$target['username']}'."
                    );
                    setFlash('success', "Kata sandi akun '{$target['username']}' berhasil diperbarui.");
                }
            }
            header('Location: ' . url('admin/#akun'));
            exit;
        }
    }

    $search = trim((string) ($_GET['uq'] ?? ''));
    $roleFilter = trim((string) ($_GET['urole'] ?? 'all'));
    if (!in_array($roleFilter, ['all', 'admin', 'mahasiswa'], true)) {
        $roleFilter = 'all';
    }

    $sql = 'SELECT id, nama, username, email, role, nim, divisi_prodi, is_active, created_at FROM users WHERE 1=1';
    $params = [];
    if ($roleFilter !== 'all') {
        $sql .= ' AND role = ?';
        $params[] = $roleFilter;
    }
    if ($search !== '') {
        $sql .= ' AND (LOWER(nama) LIKE LOWER(?) OR LOWER(username) LIKE LOWER(?) OR LOWER(email) LIKE LOWER(?) OR LOWER(COALESCE(nim, \'\')) LIKE LOWER(?))';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $sql .= " ORDER BY CASE role WHEN 'admin' THEN 1 ELSE 2 END, id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
    $memberCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa' AND is_active = 1")->fetchColumn();

    return [
        'errors' => $errors,
        'form' => $form,
        'users' => $users,
        'search' => $search,
        'roleFilter' => $roleFilter,
        'adminCount' => $adminCount,
        'memberCount' => $memberCount,
    ];
}
