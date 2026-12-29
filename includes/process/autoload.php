<?php

/**
 * Class autoloader for Processes
 *
 * Based on PSR-4 autoloader example:
 * https://github.com/php-fig/fig-standards/blob/master/accepted/PSR-4-autoloader-examples.md
 * @param string $class The fully-qualified class name.
 * @return void
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
spl_autoload_register(function($class)
{
    $prefix = 'WeatherStation\\Process\\';

    $baseDir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);

    $file = $baseDir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});
?>
