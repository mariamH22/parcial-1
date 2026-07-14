<?php
/** @var array<string,mixed> $collaborator */
/** @var array<string,mixed> $currentProfile */
/** @var array<string,mixed> $old */
/** @var array<string,string> $errors */
$value = static fn (string $key, mixed $default = ''): mixed => $old[$key] ?? $default;
$error = static fn (string $key): string => $errors[$key] ?? '';
?>
<section class="page-heading">
    <div><span class="eyebrow">Finalización laboral</span><h1>Registrar baja</h1><p><?= e($collaborator['nombre'] . ' ' . $collaborator['apellido']) ?> · cargo iniciado el <?= e(display_date($currentProfile['fecha_inicio'])) ?></p></div>
    <a class="button button-ghost" href="<?= e(url('')) ?>">← Volver</a>
</section>

<div class="callout callout-warning"><strong>Efecto de la operación:</strong> se asignará Fecha_fin, Cargo_Activo = 0 y Empleado_Activo = 0. El motivo es obligatorio y el registro permanecerá en el historial.</div>

<form class="form-stack" method="post" action="<?= e(url('colaboradores/' . $collaborator['id'] . '/baja')) ?>" data-confirm="¿Confirmas la baja del colaborador?">
    <?= csrf_field() ?>
    <section class="form-card">
        <div class="section-title"><span>!</span><div><h2>Datos de la baja</h2><p>No se elimina ninguna información de la base de datos.</p></div></div>
        <div class="form-grid two-columns">
            <label class="field"><span>Fecha de finalización *</span><input type="date" name="fecha_fin" value="<?= e($value('fecha_fin', date('Y-m-d'))) ?>" min="<?= e($currentProfile['fecha_inicio']) ?>" required><?php if ($error('fecha_fin')): ?><small class="field-error"><?= e($error('fecha_fin')) ?></small><?php endif; ?></label>
            <label class="field"><span>Motivo *</span><textarea name="motivo_baja" maxlength="255" rows="4" required placeholder="Renuncia, terminación de contrato, jubilación..."><?= e($value('motivo_baja')) ?></textarea><?php if ($error('motivo_baja')): ?><small class="field-error"><?= e($error('motivo_baja')) ?></small><?php endif; ?></label>
        </div>
    </section>
    <div class="form-actions"><a class="button button-ghost" href="<?= e(url('')) ?>">Cancelar</a><button class="button button-danger" type="submit">Confirmar baja</button></div>
</form>
