<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
}

$user = currentUser();
if ($user) {
    $pdo = getDB();
    addAuditLog($pdo, (int) $user['id'], 'ADMIN_LOGOUT', 'user', (int) $user['id'], "Staf {$user['nama']} keluar dari portal /admin/.");
}

logoutUser();
session_start();
setFlash('success', 'Anda telah keluar dari Panel Admin.');
header('Location: ' . url('admin/login.php'));
exit;
