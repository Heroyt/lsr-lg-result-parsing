<?php

declare(strict_types=1);

/**
 * Registers the autoloader of the Laserforce test helpers (the library's composer.json has no autoload-dev section).
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'Lsr\\Lg\\Results\\Tests\\';
    if ( ! str_starts_with($class, $prefix)) {
        return;
    }
    $file = dirname(__DIR__, 2) . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// The ORM writes the model configuration cache of the mock models into TMP_DIR.
if ( ! defined('TMP_DIR')) {
    $tmpDir = sys_get_temp_dir() . '/lsr-lg-results-tests-' . getmypid() . '/';
    define('TMP_DIR', $tmpDir);
    register_shutdown_function(static function () use ($tmpDir): void {
        $files = glob($tmpDir . 'models/*') ?: [];
        foreach ($files as $file) {
            @unlink($file);
        }
        @rmdir($tmpDir . 'models');
        @rmdir($tmpDir);
    });
}
