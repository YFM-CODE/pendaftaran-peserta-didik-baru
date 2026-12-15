<?php

namespace Core;

/**
 * Manajemen sesi Panitia PPDB dengan Session Regeneration & User-Agent Fingerprinting (/yz-1).
 */
class Auth
{
    const SESSION_KEY = '_ppdb_admin_auth';

    public static function attempt($username, $password, array $adminConfig)
    {
        $expectedUser = (string) ($adminConfig['username'] ?? '');
        $expectedHash = (string) ($adminConfig['password_hash'] ?? '');

        if (!hash_equals($expectedUser, (string) $username)) {
            return false;
        }

        if (!password_verify((string) $password, $expectedHash)) {
            return false;
        }

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION[self::SESSION_KEY] = [
            'username'     => $expectedUser,
            'display_name' => $adminConfig['display_name'] ?? 'Panitia PPDB',
            'ua_hash'      => self::userAgentHash(),
            'logged_in_at' => time(),
        ];

        Csrf::regenerate();

        return true;
    }

    public static function check()
    {
        if (empty($_SESSION[self::SESSION_KEY]) || !is_array($_SESSION[self::SESSION_KEY])) {
            return false;
        }

        $storedUa = (string) ($_SESSION[self::SESSION_KEY]['ua_hash'] ?? '');
        if (!hash_equals($storedUa, self::userAgentHash())) {
            self::logout();
            return false;
        }

        return true;
    }

    public static function user()
    {
        return self::check() ? $_SESSION[self::SESSION_KEY] : null;
    }

    public static function requireAdmin()
    {
        if (!self::check()) {
            $_SESSION['_admin_error'] = 'Silakan login sebagai Panitia PPDB terlebih dahulu.';
            redirect('admin_login.php');
        }
    }

    public static function logout()
    {
        unset($_SESSION[self::SESSION_KEY]);
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        Csrf::regenerate();
    }

    private static function userAgentHash()
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'cli'));
    }
}
