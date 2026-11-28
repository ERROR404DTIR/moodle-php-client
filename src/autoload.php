<?php
/**
 * PSR-4 loader for the MoodleWS\ namespace -> src/. No Composer needed.
 * Usage: require 'src/autoload.php';
 */
spl_autoload_register(function ($class) {
    $prefix = 'MoodleWS\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
