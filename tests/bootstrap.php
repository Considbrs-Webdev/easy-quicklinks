<?php

declare(strict_types=1);

// The WordPress test library is provided by wp-env.
$testsDir = getenv('WP_TESTS_DIR') ?: '/wordpress-phpunit';

if (! getenv('WP_TESTS_PHPUNIT_POLYFILLS_PATH')) {
    putenv('WP_TESTS_PHPUNIT_POLYFILLS_PATH=' . dirname(__DIR__) . '/vendor/yoast/phpunit-polyfills');
}

require_once $testsDir . '/includes/functions.php';

tests_add_filter('muplugins_loaded', static function (): void {
    require dirname(__DIR__) . '/easy-quicklinks.php';
});

require $testsDir . '/includes/bootstrap.php';
