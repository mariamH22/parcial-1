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

$profile = [
    'codigo_empleado' => 1001,
    'salario' => '1850.00',
    'tipo_empleado_id' => 3,
    'tipo_planilla_id' => 1,
    'ocupacion_id' => 6,
    'fecha_inicio' => '2026-01-15',
];

$signature = IntegritySigner::sign($profile);
$originalIsValid = IntegritySigner::verify($profile, $signature);

$tampered = $profile;
$tampered['salario'] = '2850.00';
$tamperedIsValid = IntegritySigner::verify($tampered, $signature);

if ($originalIsValid !== true || $tamperedIsValid !== false) {
    fwrite(STDERR, "FALLO: la prueba de integridad no produjo el resultado esperado.\n");
    exit(1);
}

echo "OK: registro original = íntegro.\n";
echo "OK: registro con salario adulterado = rechazado.\n";
