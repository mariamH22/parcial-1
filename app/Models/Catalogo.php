<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Catalogo
{
    /** @var array<string,string> */
    private const TABLES = [
        'tipos_sangre' => 'cat_tipos_sangre',
        'rutas' => 'cat_rutas',
        'tipos_empleado' => 'cat_tipos_empleado',
        'tipos_planilla' => 'cat_tipos_planilla',
        'ocupaciones' => 'cat_ocupaciones',
    ];

    private function __construct()
    {
    }

    /** @return array<int,array<string,mixed>> */
    public static function all(string $catalog): array
    {
        if (!isset(self::TABLES[$catalog])) {
            throw new \InvalidArgumentException('Catálogo no permitido.');
        }

        $table = self::TABLES[$catalog];
        $order = $catalog === 'tipos_planilla' ? 'codigo, nombre' : 'nombre';
        $statement = Database::connection()->query("SELECT * FROM {$table} ORDER BY {$order}");
        return $statement->fetchAll();
    }

    /** @return array<string,array<int,array<string,mixed>>> */
    public static function formOptions(): array
    {
        return [
            'tipos_sangre' => self::all('tipos_sangre'),
            'rutas' => self::all('rutas'),
            'tipos_empleado' => self::all('tipos_empleado'),
            'tipos_planilla' => self::all('tipos_planilla'),
            'ocupaciones' => self::all('ocupaciones'),
        ];
    }
}
