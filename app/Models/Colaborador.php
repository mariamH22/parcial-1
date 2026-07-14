<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Colaborador
{
    private function __construct()
    {
    }

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        $sql = <<<'SQL'
            SELECT
                c.id AS codigo_empleado,
                c.identidad,
                c.nombre,
                c.apellido,
                c.edad,
                c.email,
                c.celular,
                c.activo,
                ts.nombre AS tipo_sangre,
                r.nombre AS ruta,
                p.id AS perfil_id,
                p.salario,
                p.fecha_inicio,
                te.nombre AS tipo_empleado,
                tp.nombre AS tipo_planilla,
                o.nombre AS ocupacion
            FROM colaboradores c
            INNER JOIN cat_tipos_sangre ts ON ts.id = c.tipo_sangre_id
            INNER JOIN cat_rutas r ON r.id = c.ruta_id
            LEFT JOIN perfiles_laborales p
                ON p.colaborador_id = c.id AND p.cargo_activo = 1
            LEFT JOIN cat_tipos_empleado te ON te.id = p.tipo_empleado_id
            LEFT JOIN cat_tipos_planilla tp ON tp.id = p.tipo_planilla_id
            LEFT JOIN cat_ocupaciones o ON o.id = p.ocupacion_id
            ORDER BY c.apellido, c.nombre, c.id
        SQL;

        return Database::connection()->query($sql)->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM colaboradores WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    /** @param array<string,mixed> $data */
    public static function create(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO colaboradores
                (identidad, nombre, apellido, edad, tipo_sangre_id, sexo, nacionalidad, ruta_id, email, celular, activo)
            VALUES
                (:identidad, :nombre, :apellido, :edad, :tipo_sangre_id, :sexo, :nacionalidad, :ruta_id, :email, :celular, 1)
        SQL;
        $statement = Database::connection()->prepare($sql);
        $statement->execute($data);
        return (int) Database::connection()->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public static function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $sql = <<<'SQL'
            UPDATE colaboradores SET
                identidad = :identidad,
                nombre = :nombre,
                apellido = :apellido,
                edad = :edad,
                tipo_sangre_id = :tipo_sangre_id,
                sexo = :sexo,
                nacionalidad = :nacionalidad,
                ruta_id = :ruta_id,
                email = :email,
                celular = :celular,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        SQL;
        Database::connection()->prepare($sql)->execute($data);
    }

    public static function setActive(int $id, bool $active): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE colaboradores SET activo = :activo, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->execute(['activo' => $active ? 1 : 0, 'id' => $id]);
    }

    public static function identityExists(string $identity, ?int $exceptId = null): bool
    {
        return self::valueExists('identidad', $identity, $exceptId);
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        return self::valueExists('email', $email, $exceptId);
    }

    /** @return array<int,array<string,mixed>> */
    public static function reportRows(): array
    {
        $sql = <<<'SQL'
            SELECT
                c.id AS codigo_empleado,
                c.identidad,
                c.nombre,
                c.apellido,
                c.edad,
                c.sexo,
                c.nacionalidad,
                c.email,
                c.celular,
                c.activo AS colaborador_activo,
                ts.nombre AS tipo_sangre,
                r.nombre AS ruta,
                p.id AS perfil_id,
                p.tipo_empleado_id,
                p.tipo_planilla_id,
                p.ocupacion_id,
                p.salario,
                p.fecha_inicio,
                p.fecha_fin,
                p.cargo_activo,
                p.empleado_activo,
                p.motivo_baja,
                p.firma_integridad,
                p.algoritmo_firma,
                te.nombre AS tipo_empleado,
                tp.nombre AS tipo_planilla,
                tp.codigo AS planilla_codigo,
                o.nombre AS ocupacion
            FROM colaboradores c
            INNER JOIN cat_tipos_sangre ts ON ts.id = c.tipo_sangre_id
            INNER JOIN cat_rutas r ON r.id = c.ruta_id
            LEFT JOIN perfiles_laborales p ON p.colaborador_id = c.id
            LEFT JOIN cat_tipos_empleado te ON te.id = p.tipo_empleado_id
            LEFT JOIN cat_tipos_planilla tp ON tp.id = p.tipo_planilla_id
            LEFT JOIN cat_ocupaciones o ON o.id = p.ocupacion_id
            ORDER BY c.apellido, c.nombre, p.fecha_inicio DESC, p.id DESC
        SQL;

        return Database::connection()->query($sql)->fetchAll();
    }

    private static function valueExists(string $column, string $value, ?int $exceptId): bool
    {
        if (!in_array($column, ['identidad', 'email'], true)) {
            throw new \InvalidArgumentException('Columna de búsqueda no permitida.');
        }

        $sql = "SELECT 1 FROM colaboradores WHERE {$column} = :value";
        $parameters = ['value' => $value];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $parameters['id'] = $exceptId;
        }
        $sql .= ' LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchColumn() !== false;
    }
}
