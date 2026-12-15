<?php

/**
 * Bootstrap aplikasi: keamanan header, session hardening, autoloader, dan helpers.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// HTTP Security Headers (hanya jika dijalankan via web server, bukan CLI)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

// Session Hardening (HttpOnly & SameSite=Lax)
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once BASE_PATH . '/core/Autoloader.php';
require_once BASE_PATH . '/core/helpers.php';

\Core\Autoloader::register(BASE_PATH);
