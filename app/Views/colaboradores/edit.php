<?php
/** @var array<string,mixed> $collaborator */
/** @var array<string,mixed> $old */
/** @var array<string,string> $errors */
/** @var array<string,array<int,array<string,mixed>>> $catalogs */
$value = static fn (string $key, mixed $default = ''): mixed => $old[$key] ?? $default;
$error = static fn (string $key): string => $errors[$key] ?? '';
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">EMP-<?= e(str_pad((string) $collaborator['id'], 5, '0', STR_PAD_LEFT)) ?></span>
        <h1>Editar colaborador</h1>
        <p>Actualiza datos personales y de contacto. El historial laboral se administra mediante promociones y bajas.</p>
    </div>
    <a class="button button-ghost" href="<?= e(url('')) ?>">← Volver</a>
</section>

<form class="form-stack" method="post" action="<?= e(url('colaboradores/' . $collaborator['id'] . '/actualizar')) ?>">
    <?= csrf_field() ?>
    <section class="form-card">
        <div class="section-title"><span>01</span><div><h2>Datos personales</h2><p>Los nombres se guardan automáticamente en formato título.</p></div></div>
        <div class="form-grid three-columns">
            <label class="field"><span>Identidad *</span><input name="identidad" value="<?= e($value('identidad')) ?>" maxlength="20" required><?php if ($error('identidad')): ?><small class="field-error"><?= e($error('identidad')) ?></small><?php endif; ?></label>
            <label class="field"><span>Nombre *</span><input name="nombre" value="<?= e($value('nombre')) ?>" maxlength="80" required><?php if ($error('nombre')): ?><small class="field-error"><?= e($error('nombre')) ?></small><?php endif; ?></label>
            <label class="field"><span>Apellido *</span><input name="apellido" value="<?= e($value('apellido')) ?>" maxlength="80" required><?php if ($error('apellido')): ?><small class="field-error"><?= e($error('apellido')) ?></small><?php endif; ?></label>
            <label class="field"><span>Edad *</span><input type="number" name="edad" value="<?= e($value('edad')) ?>" min="18" max="100" required><?php if ($error('edad')): ?><small class="field-error"><?= e($error('edad')) ?></small><?php endif; ?></label>
            <label class="field"><span>Tipo de sangre *</span><select name="tipo_sangre_id" required><option value="">Seleccionar</option><?php foreach ($catalogs['tipos_sangre'] as $item): ?><option value="<?= e($item['id']) ?>"<?= selected($value('tipo_sangre_id'), $item['id']) ?>><?= e($item['nombre']) ?></option><?php endforeach; ?></select><?php if ($error('tipo_sangre_id')): ?><small class="field-error"><?= e($error('tipo_sangre_id')) ?></small><?php endif; ?></label>
            <label class="field"><span>Sexo *</span><select name="sexo" required><option value="">Seleccionar</option><option value="F"<?= selected($value('sexo'), 'F') ?>>Femenino</option><option value="M"<?= selected($value('sexo'), 'M') ?>>Masculino</option><option value="O"<?= selected($value('sexo'), 'O') ?>>Otro / No especificado</option></select><?php if ($error('sexo')): ?><small class="field-error"><?= e($error('sexo')) ?></small><?php endif; ?></label>
            <label class="field"><span>Nacionalidad *</span><input name="nacionalidad" value="<?= e($value('nacionalidad')) ?>" maxlength="80" required><?php if ($error('nacionalidad')): ?><small class="field-error"><?= e($error('nacionalidad')) ?></small><?php endif; ?></label>
            <label class="field span-two"><span>Ruta *</span><select name="ruta_id" required><option value="">Seleccionar</option><?php foreach ($catalogs['rutas'] as $item): ?><option value="<?= e($item['id']) ?>"<?= selected($value('ruta_id'), $item['id']) ?>><?= e($item['nombre']) ?></option><?php endforeach; ?></select><?php if ($error('ruta_id')): ?><small class="field-error"><?= e($error('ruta_id')) ?></small><?php endif; ?></label>
        </div>
    </section>

    <section class="form-card">
        <div class="section-title"><span>02</span><div><h2>Contacto</h2><p>Las restricciones de unicidad también se validan en la base de datos.</p></div></div>
        <div class="form-grid two-columns">
            <label class="field"><span>Correo *</span><input type="email" name="email" value="<?= e($value('email')) ?>" maxlength="120" required><?php if ($error('email')): ?><small class="field-error"><?= e($error('email')) ?></small><?php endif; ?></label>
            <label class="field"><span>Celular *</span><input type="tel" name="celular" value="<?= e($value('celular')) ?>" minlength="8" maxlength="15" required><?php if ($error('celular')): ?><small class="field-error"><?= e($error('celular')) ?></small><?php endif; ?></label>
        </div>
    </section>

    <div class="form-actions"><a class="button button-ghost" href="<?= e(url('')) ?>">Cancelar</a><button class="button button-primary" type="submit">Guardar cambios</button></div>
</form>
