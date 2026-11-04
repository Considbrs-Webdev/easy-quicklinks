<?php

declare(strict_types=1);

// Fallback PSR-4 autoloader for installs without Composer's vendor directory,
// such as a downloaded release archive. When Composer's autoloader is present
// it resolves the classes first and this one is never reached.
spl_autoload_register(static function (string $class): void {
    $prefix = 'EasyQuicklinks\\';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
