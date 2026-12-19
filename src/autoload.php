<?php

declare(strict_types=1);

// Maps Cadence\Foo\Bar to src/Foo/Bar.php and loads the namespaced UI helpers.
spl_autoload_register(static function (string $class): void {
    $prefix = 'Cadence\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/Ui/widgets.php';
