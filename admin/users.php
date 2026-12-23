<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Location: ' . url('admin/#akun'), true, 302);
exit;
