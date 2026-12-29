<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'VitaCalc\\Evenements\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $name = substr($class, strlen($prefix));
    if (!preg_match('/\A[A-Za-z]+\z/', $name)) {
        return;
    }
    foreach (['model', 'controller'] as $directory) {
        $file = __DIR__ . '/../' . $directory . '/evenements/' . $name . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
