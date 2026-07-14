<?php
/** @var array<string,mixed> $collaborator */
/** @var array<string,mixed>|null $currentProfile */
/** @var array<string,mixed> $old */
/** @var array<string,string> $errors */
/** @var array<string,array<int,array<string,mixed>>> $catalogs */
$value = static fn (string $key, mixed $default = ''): mixed => $old[$key] ?? $default;
$error = static fn (string $key): string => $errors[$key] ?? '';
?>
<section class="page-heading">
    <div><span class="eyebrow">Historial laboral</span><h1>Nuevo perfil / promoción</h1><p><?= e($collaborator['nombre'] . ' ' . $collaborator['apellido']) ?> · EMP-<?= e(str_pad((string) $collaborator['id'], 5, '0', STR_PAD_LEFT)) ?></p></div>
    <a class="button button-ghost" href="<?= e(url('')) ?>">← Volver</a>
</section>

<div class="callout callout-info">
    <?php if ($currentProfile !== null): ?>
        <strong>Promoción controlada:</strong> al guardar, el perfil vigente iniciado el <?= e(display_date($currentProfile['fecha_inicio'])) ?> se desactivará y conservará en el historial. Su Fecha_fin será la fecha de inicio del nuevo cargo.
    <?php else: ?>
        <strong>Reactivación:</strong> este colaborador no tiene un perfil activo. Se creará uno nuevo sin borrar el historial anterior.
    <?php endif; ?>
</div>

<?php if ($error('general')): ?><div class="alert alert-error"><?= e($error('general')) ?></div><?php endif; ?>

<form class="form-stack" method="post" action="<?= e(url('colaboradores/' . $collaborator['id'] . '/promover')) ?>">
    <?= csrf_field() ?>
    <section class="form-card accent-card">
        <div class="section-title"><span>+</span><div><h2>Nuevo cargo</h2><p>Solo este perfil quedará con Cargo_Activo = 1.</p></div></div>
        <div class="form-grid three-columns">
            <label class="field"><span>Tipo de empleado *</span><select name="tipo_empleado_id" required><option value="">Seleccionar</option><?php foreach ($catalogs['tipos_empleado'] as $item): ?><option value="<?= e($item['id']) ?>"<?= selected($value('tipo_empleado_id'), $item['id']) ?>><?= e($item['nombre']) ?></option><?php endforeach; ?></select><?php if ($error('tipo_empleado_id')): ?><small class="field-error"><?= e($error('tipo_empleado_id')) ?></small><?php endif; ?></label>
            <label class="field"><span>Planilla *</span><select name="tipo_planilla_id" required><option value="">Seleccionar</option><?php foreach ($catalogs['tipos_planilla'] as $item): ?><option value="<?= e($item['id']) ?>"<?= selected($value('tipo_planilla_id'), $item['id']) ?>><?= e($item['codigo'] . ' — ' . $item['nombre']) ?></option><?php endforeach; ?></select><?php if ($error('tipo_planilla_id')): ?><small class="field-error"><?= e($error('tipo_planilla_id')) ?></small><?php endif; ?></label>
            <label class="field"><span>Ocupación *</span><select name="ocupacion_id" required><option value="">Seleccionar</option><?php foreach ($catalogs['ocupaciones'] as $item): ?><option value="<?= e($item['id']) ?>"<?= selected($value('ocupacion_id'), $item['id']) ?>><?= e($item['nombre']) ?></option><?php endforeach; ?></select><?php if ($error('ocupacion_id')): ?><small class="field-error"><?= e($error('ocupacion_id')) ?></small><?php endif; ?></label>
            <label class="field"><span>Salario *</span><div class="input-prefix"><span>B/.</span><input type="number" name="salario" value="<?= e($value('salario')) ?>" min="0.01" step="0.01" required></div><?php if ($error('salario')): ?><small class="field-error"><?= e($error('salario')) ?></small><?php endif; ?></label>
            <label class="field"><span>Fecha de inicio *</span><input type="date" name="fecha_inicio" value="<?= e($value('fecha_inicio', date('Y-m-d'))) ?>" required><?php if ($error('fecha_inicio')): ?><small class="field-error"><?= e($error('fecha_inicio')) ?></small><?php endif; ?></label>
            <div class="info-tile"><strong>Firma nueva</strong><span>OpenSSL + SHA-256</span><span>Indicador verde/rojo</span></div>
        </div>
    </section>
    <div class="form-actions"><a class="button button-ghost" href="<?= e(url('')) ?>">Cancelar</a><button class="button button-primary" type="submit">Crear nuevo perfil</button></div>
</form>
