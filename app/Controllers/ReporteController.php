<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Colaborador;
use App\Services\IntegritySigner;
use App\Services\XlsxExporter;

final class ReporteController extends Controller
{
    public function index(): void
    {
        $rows = $this->preparedRows();
        $this->render('reportes/index', [
            'title' => 'Reporte e integridad',
            'rows' => $rows,
            'fingerprint' => IntegritySigner::publicKeyFingerprint(),
            'integritySummary' => $this->summary($rows),
        ]);
    }

    public function export(): never
    {
        $filename = 'reporte_colaboradores_' . date('Ymd_His') . '.xlsx';
        XlsxExporter::download($filename, $this->preparedRows());
    }

    /** @return array<int,array<string,mixed>> */
    private function preparedRows(): array
    {
        $rows = Colaborador::reportRows();
        $sexLabels = ['F' => 'Femenino', 'M' => 'Masculino', 'O' => 'Otro'];

        foreach ($rows as &$row) {
            $hasProfile = !empty($row['perfil_id']);
            $valid = $hasProfile && IntegritySigner::verify($row, (string) ($row['firma_integridad'] ?? ''));

            $row['sexo_texto'] = $sexLabels[$row['sexo']] ?? 'No indicado';
            $row['cargo_activo_texto'] = $hasProfile ? ((int) $row['cargo_activo'] === 1 ? 'Sí' : 'No') : '—';
            $row['empleado_activo_texto'] = $hasProfile ? ((int) $row['empleado_activo'] === 1 ? 'Sí' : 'No') : '—';
            $row['integridad_valida'] = $valid;
            $row['integridad_estado'] = !$hasProfile ? 'Sin perfil' : ($valid ? 'Íntegro' : 'Adulterado');
            $row['resumen_csv'] = implode(', ', array_filter([
                'Código: ' . $row['codigo_empleado'],
                'Identidad: ' . $row['identidad'],
                'Nombre: ' . $row['nombre'] . ' ' . $row['apellido'],
                'Ruta: ' . $row['ruta'],
                $hasProfile ? 'Tipo: ' . $row['tipo_empleado'] : null,
                $hasProfile ? 'Planilla: ' . $row['tipo_planilla'] : null,
                $hasProfile ? 'Ocupación: ' . $row['ocupacion'] : null,
                $hasProfile ? 'Salario: B/. ' . number_format((float) $row['salario'], 2, '.', ',') : null,
                $hasProfile ? 'Inicio: ' . $row['fecha_inicio'] : null,
                'Integridad: ' . $row['integridad_estado'],
            ], static fn (mixed $value): bool => $value !== null && $value !== ''));
        }
        unset($row);

        return $rows;
    }

    /** @param array<int,array<string,mixed>> $rows @return array{valid:int,invalid:int,without_profile:int,total:int} */
    private function summary(array $rows): array
    {
        $summary = ['valid' => 0, 'invalid' => 0, 'without_profile' => 0, 'total' => count($rows)];
        foreach ($rows as $row) {
            if ($row['integridad_estado'] === 'Íntegro') {
                $summary['valid']++;
            } elseif ($row['integridad_estado'] === 'Adulterado') {
                $summary['invalid']++;
            } else {
                $summary['without_profile']++;
            }
        }
        return $summary;
    }
}
