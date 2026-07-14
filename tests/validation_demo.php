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

use App\Services\DataSanitizer;
use App\Services\Validator;

$collaborator = DataSanitizer::collaborator([
    'identidad' => ' 8-888-8888 ',
    'nombre' => '  juan   carlos ',
    'apellido' => ' perez ',
    'edad' => '30',
    'tipo_sangre_id' => '1',
    'sexo' => 'm',
    'nacionalidad' => ' panameña ',
    'ruta_id' => '1',
    'email' => ' USUARIO@EJEMPLO.COM ',
    'celular' => '+507 6000-0000',
]);
$profile = DataSanitizer::profile([
    'tipo_empleado_id' => '3',
    'tipo_planilla_id' => '1',
    'ocupacion_id' => '6',
    'salario' => '1.250,50',
    'fecha_inicio' => '2026-01-15',
]);

$errors = array_merge(Validator::collaborator($collaborator), Validator::profile($profile));

$expected = [
    $collaborator['nombre'] === 'Juan Carlos',
    $collaborator['apellido'] === 'Perez',
    $collaborator['email'] === 'usuario@ejemplo.com',
    $collaborator['celular'] === '50760000000',
    $profile['salario'] === '1250.50',
    $errors === [],
];

if (in_array(false, $expected, true)) {
    fwrite(STDERR, "FALLO: sanitización o validación inesperada.\n");
    var_export(['collaborator' => $collaborator, 'profile' => $profile, 'errors' => $errors]);
    exit(1);
}

echo "OK: sanitización, formato título, teléfono, correo, decimal y validaciones.\n";
