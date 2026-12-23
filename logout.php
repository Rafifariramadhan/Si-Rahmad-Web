<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
}

$user = currentUser();
if ($user) {
    $pdo = getDB();
    addAuditLog($pdo, (int) $user['id'], 'LOGOUT', 'user', (int) $user['id'], "Pengguna {$user['nama']} keluar dari sistem.");
}

logoutUser();
session_start();
setFlash('success', 'Anda telah keluar dari sesi SiRahmat.');
header('Location: ' . url('login.php'));
exit;

