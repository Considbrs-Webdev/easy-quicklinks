<?php

declare(strict_types=1);

namespace EasyQuicklinks\Tests;

class AutoloaderTest extends \WP_UnitTestCase
{
    public function test_classes_load_without_composers_autoloader(): void
    {
        $plugin = dirname(__DIR__);
        $code   = 'require ' . var_export($plugin . '/autoload.php', true) . ';'
            . 'echo class_exists("EasyQuicklinks\\\\PostTypes") ? "loaded" : "missing";'
            . 'echo class_exists("Other\\\\Thing") ? "wrong" : "";';

        // A separate process, so Composer's autoloader is not already registered.
        $output = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1');

        $this->assertSame('loaded', $output);
    }
}
