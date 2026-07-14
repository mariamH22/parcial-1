<?php
/** @var array<int,array<string,mixed>> $rows */
/** @var string $fingerprint */
/** @var array{valid:int,invalid:int,without_profile:int,total:int} $integritySummary */
?>
<section class="hero hero-report">
    <div>
        <span class="eyebrow">Validación y auditoría</span>
        <h1>Reporte de integridad</h1>
        <p>Consulta todo el historial laboral mediante LEFT OUTER JOIN y verifica cada firma OpenSSL.</p>
    </div>
    <div class="hero-actions">
        <a class="button button-primary" href="<?= e(url('reportes/exportar')) ?>">Exportar a Excel</a>
        <a class="button button-secondary" href="<?= e(url('')) ?>">Directorio</a>
    </div>
</section>

<section class="stats-grid four-columns" aria-label="Resumen de integridad">
    <article class="stat-card"><span>Filas del reporte</span><strong><?= e($integritySummary['total']) ?></strong><small>incluye perfiles históricos</small></article>
    <article class="stat-card stat-success"><span>Íntegras</span><strong><?= e($integritySummary['valid']) ?></strong><small>firma válida</small></article>
    <article class="stat-card stat-danger"><span>Adulteradas</span><strong><?= e($integritySummary['invalid']) ?></strong><small>firma no coincide</small></article>
    <article class="stat-card"><span>Sin perfil</span><strong><?= e($integritySummary['without_profile']) ?></strong><small>LEFT JOIN sin coincidencia</small></article>
</section>

<section class="audit-panel">
    <div>
        <span class="audit-icon">✓</span>
        <div><strong>Firma RSA con SHA-256</strong><p>Verde significa que los datos sensibles coinciden con la firma guardada; rojo indica una modificación posterior.</p></div>
    </div>
    <details>
        <summary>Huella de la llave pública</summary>
        <code><?= e($fingerprint) ?></code>
    </details>
</section>

<section class="panel panel-wide">
    <div class="panel-header">
        <div><h2>Historial completo</h2><p>Los campos del resumen también se exportan separados por comas.</p></div>
        <div class="legend"><span><i class="legend-dot green"></i>Íntegro</span><span><i class="legend-dot red"></i>Adulterado</span></div>
    </div>

    <?php if ($rows === []): ?>
        <div class="empty-state"><h3>No hay datos para reportar</h3><p>Registra al menos un colaborador.</p></div>
    <?php else: ?>
        <div class="table-wrap report-table-wrap">
            <table class="data-table report-table">
                <thead><tr>
                    <th>Código</th><th>Identidad</th><th>Colaborador</th><th>Ruta</th><th>Contacto</th>
                    <th>Tipo</th><th>Planilla</th><th>Ocupación</th><th>Salario</th><th>Inicio</th><th>Fin</th>
                    <th>Cargo activo</th><th>Empleado activo</th><th>Motivo</th><th>Integridad</th><th>Resumen CSV</th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr class="<?= $row['integridad_estado'] === 'Adulterado' ? 'row-invalid' : '' ?>">
                        <td><span class="code-chip">EMP-<?= e(str_pad((string) $row['codigo_empleado'], 5, '0', STR_PAD_LEFT)) ?></span></td>
                        <td><?= e($row['identidad']) ?></td>
                        <td><strong><?= e($row['nombre'] . ' ' . $row['apellido']) ?></strong><small><?= e($row['nacionalidad']) ?> · <?= e($row['sexo_texto']) ?></small></td>
                        <td><?= e($row['ruta']) ?></td>
                        <td><?= e($row['email']) ?><small><?= e($row['celular']) ?></small></td>
                        <?php if (!empty($row['perfil_id'])): ?>
                            <td><?= e($row['tipo_empleado']) ?></td>
                            <td><span class="code-chip"><?= e($row['planilla_codigo']) ?></span> <?= e($row['tipo_planilla']) ?></td>
                            <td><?= e($row['ocupacion']) ?></td>
                            <td><?= e(display_money($row['salario'])) ?></td>
                            <td><?= e(display_date($row['fecha_inicio'])) ?></td>
                            <td><?= e(display_date($row['fecha_fin'])) ?></td>
                            <td><?= e($row['cargo_activo_texto']) ?></td>
                            <td><?= e($row['empleado_activo_texto']) ?></td>
                            <td><?= e($row['motivo_baja'] ?: '—') ?></td>
                        <?php else: ?>
                            <td colspan="9"><span class="muted">Sin perfil laboral asociado</span></td>
                        <?php endif; ?>
                        <td>
                            <?php if ($row['integridad_estado'] === 'Íntegro'): ?>
                                <span class="badge badge-ok">✓ Íntegro</span>
                            <?php elseif ($row['integridad_estado'] === 'Adulterado'): ?>
                                <span class="badge badge-danger">! Adulterado</span>
                            <?php else: ?>
                                <span class="badge badge-neutral">Sin perfil</span>
                            <?php endif; ?>
                        </td>
                        <td class="csv-cell"><?= e($row['resumen_csv']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
