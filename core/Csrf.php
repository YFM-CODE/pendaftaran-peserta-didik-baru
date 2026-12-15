<?php

namespace Core;

/**
 * Proteksi CSRF ringan berbasis PHP Session.
 */
class Csrf
{
    const SESSION_KEY = '_ppdb_csrf_token';

    public static function token()
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function verify($submittedToken)
    {
        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($submittedToken)) {
            return false;
        }

        return hash_equals($_SESSION[self::SESSION_KEY], $submittedToken);
    }

    public static function regenerate()
    {
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        return $_SESSION[self::SESSION_KEY];
    }
}
