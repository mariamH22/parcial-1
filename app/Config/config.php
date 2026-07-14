<?php

declare(strict_types=1);

$configuration = [
    'app' => [
        'name' => 'iTECH Contrataciones',
        'environment' => 'development',
        'debug' => true,
        'timezone' => 'America/Panama',
        'contact_email' => 'contacto@itech.local',
        'contact_phone' => '+507 6000-0000',
    ],
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'itech_contrataciones',
        'user' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
];

$localFile = __DIR__ . '/local.php';
if (is_file($localFile)) {
    $localConfiguration = require $localFile;
    if (is_array($localConfiguration)) {
        $configuration = array_replace_recursive($configuration, $localConfiguration);
    }
}

return $configuration;
