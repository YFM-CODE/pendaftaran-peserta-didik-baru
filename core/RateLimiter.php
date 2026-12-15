<?php

namespace Core;

/**
 * Anti Brute-Force & Anti-Flooding RateLimiter berbasis Session (Standar /yz-1).
 */
class RateLimiter
{
    const SESSION_KEY = '_ppdb_rate_limits';

    public static function tooManyAttempts($key, $maxAttempts, $decaySeconds = 60)
    {
        self::prune($key, $decaySeconds);
        $attempts = $_SESSION[self::SESSION_KEY][$key] ?? [];

        return count($attempts) >= (int) $maxAttempts;
    }

    public static function hit($key, $decaySeconds = 60)
    {
        self::prune($key, $decaySeconds);
        if (!isset($_SESSION[self::SESSION_KEY][$key])) {
            $_SESSION[self::SESSION_KEY][$key] = [];
        }
        $_SESSION[self::SESSION_KEY][$key][] = time();
    }

    public static function clear($key)
    {
        unset($_SESSION[self::SESSION_KEY][$key]);
    }

    public static function availableIn($key, $decaySeconds = 60)
    {
        self::prune($key, $decaySeconds);
        $attempts = $_SESSION[self::SESSION_KEY][$key] ?? [];
        if (empty($attempts)) {
            return 0;
        }

        $oldest = (int) $attempts[0];
        return max(1, ($oldest + (int) $decaySeconds) - time());
    }

    private static function prune($key, $decaySeconds)
    {
        if (empty($_SESSION[self::SESSION_KEY][$key])) {
            return;
        }

        $cutoff = time() - (int) $decaySeconds;
        $_SESSION[self::SESSION_KEY][$key] = array_values(array_filter(
            $_SESSION[self::SESSION_KEY][$key],
            function ($timestamp) use ($cutoff) {
                return (int) $timestamp > $cutoff;
            }
        ));
    }
}
