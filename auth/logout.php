<?php
/**
 * Logout Pengguna SIAKAD Sekolah
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'] ?? '',
        $params['secure'] ?? false,
        $params['httponly'] ?? true
    );
}

session_destroy();
session_start();
set_flash('success', 'Anda telah keluar dari sistem SIAKAD.');
redirect('index.php');
