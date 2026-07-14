<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_ROOT . '/app/Core/helpers.php';

use App\Services\IntegritySigner;

IntegritySigner::ensureKeyPair();
echo "Llaves listas.\n";
echo "Huella pública: " . IntegritySigner::publicKeyFingerprint() . "\n";
