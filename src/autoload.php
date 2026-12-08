<?php

// src/autoload.php
// Autoloader maison — charge toutes les classes de src/

spl_autoload_register(function (string $class) {
    $dirs = ['Auth', 'Controllers', 'Middleware', 'Services'];

    foreach ($dirs as $dir) {
        $file = __DIR__ . "/{$dir}/{$class}.php";
        if (file_exists($file)) {
            require $file;
            return;
        }
    }

    // Fallback : directement dans src/
    $file = __DIR__ . "/{$class}.php";
    if (file_exists($file)) {
        require $file;
    }
});

?>
