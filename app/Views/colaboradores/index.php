<?php
/** @var array<int,array<string,mixed>> $colaboradores */
$total = count($colaboradores);
$active = count(array_filter($colaboradores, static fn (array $row): bool => (int) $row['activo'] === 1));
$withProfile = count(array_filter($colaboradores, static fn (array $row): bool => !empty($row['perfil_id'])));
?>
<section class="hero hero-compact">
    <div>
        <span class="eyebrow">Gestión de talento</span>
        <h1>Colaboradores</h1>
        <p>Administra datos personales, contacto, perfil vigente e historial de promociones.</p>
    </div>
    <div class="hero-actions">
        <a class="button button-primary" href="<?= e(url('colaboradores/crear')) ?>">+ Registrar colaborador</a>
        <a class="button button-secondary" href="<?= e(url('reportes')) ?>">Ver reporte</a>
    </div>
</section>

<section class="stats-grid" aria-label="Resumen">
    <article class="stat-card">
        <span>Total</span>
        <strong><?= e($total) ?></strong>
        <small>colaboradores registrados</small>
    </article>
    <article class="stat-card">
        <span>Activos</span>
        <strong><?= e($active) ?></strong>
        <small>empleados con estado vigente</small>
    </article>
    <article class="stat-card">
        <span>Perfil vigente</span>
        <strong><?= e($withProfile) ?></strong>
        <small>cargos activos encontrados</small>
    </article>
</section>

<section class="panel">
    <div class="panel-header">
        <div>
            <h2>Directorio</h2>
            <p>El código es autonumérico y se usa para vincular el historial laboral.</p>
        </div>
    </div>

    <?php if ($colaboradores === []): ?>
        <div class="empty-state">
            <div class="empty-icon">◎</div>
            <h3>Aún no hay colaboradores</h3>
            <p>Registra el primer colaborador junto con su perfil laboral inicial.</p>
            <a class="button button-primary" href="<?= e(url('colaboradores/crear')) ?>">Crear primer registro</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Código</th>
                    <th>Colaborador</th>
                    <th>Contacto</th>
                    <th>Ruta</th>
                    <th>Perfil actual</th>
                    <th>Salario</th>
                    <th>Estado</th>
                    <th class="text-right">Acciones</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($colaboradores as $row): ?>
                    <tr>
                        <td><span class="code-chip">EMP-<?= e(str_pad((string) $row['codigo_empleado'], 5, '0', STR_PAD_LEFT)) ?></span></td>
                        <td>
                            <strong><?= e($row['nombre'] . ' ' . $row['apellido']) ?></strong>
                            <small><?= e($row['identidad']) ?> · <?= e($row['tipo_sangre']) ?></small>
                        </td>
                        <td>
                            <?= e($row['email']) ?>
                            <small><?= e($row['celular']) ?></small>
                        </td>
                        <td><?= e($row['ruta']) ?></td>
                        <td>
                            <?php if (!empty($row['perfil_id'])): ?>
                                <strong><?= e($row['ocupacion']) ?></strong>
                                <small><?= e($row['tipo_planilla']) ?> · desde <?= e(display_date($row['fecha_inicio'])) ?></small>
                            <?php else: ?>
                                <span class="muted">Sin cargo activo</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(display_money($row['salario'])) ?></td>
                        <td>
                            <?php if ((int) $row['activo'] === 1): ?>
                                <span class="badge badge-ok">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-neutral">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="<?= e(url('colaboradores/' . $row['codigo_empleado'] . '/editar')) ?>">Editar</a>
                                <a href="<?= e(url('colaboradores/' . $row['codigo_empleado'] . '/promover')) ?>">
                                    <?= empty($row['perfil_id']) ? 'Nuevo perfil' : 'Promover' ?>
                                </a>
                                <?php if (!empty($row['perfil_id'])): ?>
                                    <a class="danger-link" href="<?= e(url('colaboradores/' . $row['codigo_empleado'] . '/baja')) ?>">Baja</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
