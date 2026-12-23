<?php
define('ADMIN_ROUTER_ENTRY', true);
header('X-Robots-Tag: noindex, nofollow, noarchive');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$currentUser = requireRole('admin');
$pdo = getDB();

require_once __DIR__ . '/../modules/admin/users_handler.php';
$accountData = handleAdminAccountRequest($pdo, $currentUser);

require __DIR__ . '/../modules/admin/dispatch.php';
