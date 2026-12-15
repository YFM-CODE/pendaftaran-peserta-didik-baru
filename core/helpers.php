<?php

/**
 * Helper global untuk escaping output HTML (Anti-XSS) dan manajemen Flash Session.
 */

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('old')) {
    function old($key, $default = '')
    {
        if (isset($_SESSION['_old_input'][$key])) {
            return $_SESSION['_old_input'][$key];
        }

        return $default;
    }
}

if (!function_exists('flash_pull')) {
    function flash_pull($key, $default = null)
    {
        if (!array_key_exists($key, $_SESSION)) {
            return $default;
        }

        $value = $_SESSION[$key];
        unset($_SESSION[$key]);

        return $value;
    }
}

if (!function_exists('redirect')) {
    function redirect($location)
    {
        header('Location: ' . $location, true, 303);
        exit;
    }
}

if (!function_exists('mask_phone')) {
    function mask_phone($phone)
    {
        $str = trim((string) $phone);
        $len = strlen($str);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($str, 0, 4) . str_repeat('*', $len - 7) . substr($str, -3);
    }
}
