<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$user = currentUser();
if ($user && $user['role'] === 'admin') {
    header('Location: ' . url('admin/dispatch.php'));
    exit;
}

header('Location: ' . url('admin/login.php'));
exit;
