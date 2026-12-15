<?php

namespace Core;

/**
 * Autoloader PSR-4 sederhana tanpa Composer.
 * Memetakan namespace Core\ -> core/ dan App\ -> app/.
 */
class Autoloader
{
    public static function register($baseDir)
    {
        spl_autoload_register(function ($class) use ($baseDir) {
            $prefixes = [
                'Core\\' => $baseDir . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR,
                'App\\'  => $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR,
            ];

            foreach ($prefixes as $prefix => $dir) {
                $len = strlen($prefix);
                if (strncmp($prefix, $class, $len) !== 0) {
                    continue;
                }

                $relativeClass = substr($class, $len);
                $file = $dir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

                if (is_file($file)) {
                    require_once $file;
                    return;
                }
            }
        });
    }
}
