<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use RuntimeException;

final class PerfilLaboral
{
    private function __construct()
    {
    }

    /** @param array<string,mixed> $data */
    public static function create(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO perfiles_laborales
                (colaborador_id, tipo_empleado_id, tipo_planilla_id, ocupacion_id, salario,
                 fecha_inicio, fecha_fin, cargo_activo, empleado_activo, motivo_baja,
                 firma_integridad, algoritmo_firma)
            VALUES
                (:colaborador_id, :tipo_empleado_id, :tipo_planilla_id, :ocupacion_id, :salario,
                 :fecha_inicio, NULL, 1, 1, NULL, :firma_integridad, :algoritmo_firma)
        SQL;
        $statement = Database::connection()->prepare($sql);
        $statement->execute($data);
        return (int) Database::connection()->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public static function currentForEmployee(int $employeeId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM perfiles_laborales WHERE colaborador_id = :id AND cargo_activo = 1 LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $statement = Database::connection()->prepare($sql);
        $statement->execute(['id' => $employeeId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public static function closeCurrentForPromotion(int $employeeId, string $endDate): ?array
    {
        $current = self::currentForEmployee($employeeId, true);
        if ($current === null) {
            return null;
        }

        if ($endDate < (string) $current['fecha_inicio']) {
            throw new RuntimeException('La nueva fecha de inicio no puede ser anterior al cargo actual.');
        }

        $statement = Database::connection()->prepare(
            <<<'SQL'
                UPDATE perfiles_laborales SET
                    fecha_fin = :fecha_fin,
                    cargo_activo = 0,
                    empleado_activo = 0,
                    motivo_baja = 'Promoción interna',
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
            SQL
        );
        $statement->execute([
            'fecha_fin' => $endDate,
            'id' => $current['id'],
        ]);

        return $current;
    }

    /** @return array<string,mixed> */
    public static function terminateCurrent(int $employeeId, string $endDate, string $reason): array
    {
        $current = self::currentForEmployee($employeeId, true);
        if ($current === null) {
            throw new RuntimeException('El colaborador no tiene un perfil laboral activo.');
        }

        $statement = Database::connection()->prepare(
            <<<'SQL'
                UPDATE perfiles_laborales SET
                    fecha_fin = :fecha_fin,
                    cargo_activo = 0,
                    empleado_activo = 0,
                    motivo_baja = :motivo_baja,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
            SQL
        );
        $statement->execute([
            'fecha_fin' => $endDate,
            'motivo_baja' => $reason,
            'id' => $current['id'],
        ]);

        return $current;
    }
}
