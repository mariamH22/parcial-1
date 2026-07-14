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

use App\Services\XlsxExporter;

$output = APP_ROOT . '/storage/reporte_demo.xlsx';
XlsxExporter::createFile($output, [[
    'codigo_empleado' => 1,
    'identidad' => '8-888-8888',
    'nombre' => 'Ana',
    'apellido' => 'Pérez',
    'edad' => 30,
    'tipo_sangre' => 'O+',
    'sexo_texto' => 'Femenino',
    'nacionalidad' => 'Panameña',
    'ruta' => 'Panamá Este',
    'email' => 'ana@example.com',
    'celular' => '60000000',
    'tipo_empleado' => 'Técnico',
    'tipo_planilla' => 'Permanente',
    'ocupacion' => 'Ingeniero',
    'salario' => 2500,
    'fecha_inicio' => '2026-01-01',
    'fecha_fin' => '',
    'cargo_activo_texto' => 'Sí',
    'empleado_activo_texto' => 'Sí',
    'motivo_baja' => '',
    'integridad_estado' => 'Íntegro',
    'resumen_csv' => 'Código: 1, Nombre: Ana Pérez, Integridad: Íntegro',
]]);

echo "Excel de prueba creado en {$output}\n";
