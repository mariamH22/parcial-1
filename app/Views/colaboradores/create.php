<?php
/** @var array<string,mixed> $old */
/** @var array<string,string> $errors */
/** @var array<string,array<int,array<string,mixed>>> $catalogs */
$value = static fn (string $key, mixed $default = ''): mixed => $old[$key] ?? $default;
$error = static fn (string $key): string => $errors[$key] ?? '';
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">Alta de personal</span>
        <h1>Registrar colaborador</h1>
        <p>El registro crea los datos personales y el primer perfil laboral en una sola transacción.</p>
    </div>
    <a class="button button-ghost" href="<?= e(url('')) ?>">← Volver</a>
</section>

<?php if ($error('general') !== ''): ?>
    <div class="alert alert-error"><?= e($error('general')) ?></div>
<?php endif; ?>

<form class="form-stack" method="post" action="<?= e(url('colaboradores/guardar')) ?>">
    <?= csrf_field() ?>

    <section class="form-card">
        <div class="section-title">
            <span>01</span>
            <div><h2>Identificación personal</h2><p>Información principal del colaborador.</p></div>
        </div>
        <div class="form-grid three-columns">
            <label class="field">
                <span>Identidad *</span>
                <input name="identidad" value="<?= e($value('identidad')) ?>" maxlength="20" required placeholder="8-888-8888">
                <?php if ($error('identidad')): ?><small class="field-error"><?= e($error('identidad')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Nombre *</span>
                <input name="nombre" value="<?= e($value('nombre')) ?>" maxlength="80" required autocomplete="given-name">
                <?php if ($error('nombre')): ?><small class="field-error"><?= e($error('nombre')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Apellido *</span>
                <input name="apellido" value="<?= e($value('apellido')) ?>" maxlength="80" required autocomplete="family-name">
                <?php if ($error('apellido')): ?><small class="field-error"><?= e($error('apellido')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Edad *</span>
                <input type="number" name="edad" value="<?= e($value('edad')) ?>" min="18" max="100" required>
                <?php if ($error('edad')): ?><small class="field-error"><?= e($error('edad')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Tipo de sangre *</span>
                <select name="tipo_sangre_id" required>
                    <option value="">Seleccionar</option>
                    <?php foreach ($catalogs['tipos_sangre'] as $item): ?>
                        <option value="<?= e($item['id']) ?>"<?= selected($value('tipo_sangre_id'), $item['id']) ?>><?= e($item['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($error('tipo_sangre_id')): ?><small class="field-error"><?= e($error('tipo_sangre_id')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Sexo *</span>
                <select name="sexo" required>
                    <option value="">Seleccionar</option>
                    <option value="F"<?= selected($value('sexo'), 'F') ?>>Femenino</option>
                    <option value="M"<?= selected($value('sexo'), 'M') ?>>Masculino</option>
                    <option value="O"<?= selected($value('sexo'), 'O') ?>>Otro / No especificado</option>
                </select>
                <?php if ($error('sexo')): ?><small class="field-error"><?= e($error('sexo')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Nacionalidad *</span>
                <input name="nacionalidad" value="<?= e($value('nacionalidad', 'Panameña')) ?>" maxlength="80" required>
                <?php if ($error('nacionalidad')): ?><small class="field-error"><?= e($error('nacionalidad')) ?></small><?php endif; ?>
            </label>
            <label class="field span-two">
                <span>Ruta del colaborador *</span>
                <select name="ruta_id" required>
                    <option value="">Seleccionar ruta</option>
                    <?php foreach ($catalogs['rutas'] as $item): ?>
                        <option value="<?= e($item['id']) ?>"<?= selected($value('ruta_id'), $item['id']) ?>><?= e($item['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($error('ruta_id')): ?><small class="field-error"><?= e($error('ruta_id')) ?></small><?php endif; ?>
            </label>
        </div>
    </section>

    <section class="form-card">
        <div class="section-title">
            <span>02</span>
            <div><h2>Información de contacto</h2><p>Correo único y celular con restricciones de longitud.</p></div>
        </div>
        <div class="form-grid two-columns">
            <label class="field">
                <span>Correo *</span>
                <input type="email" name="email" value="<?= e($value('email')) ?>" maxlength="120" required autocomplete="email" placeholder="nombre@correo.com">
                <?php if ($error('email')): ?><small class="field-error"><?= e($error('email')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Celular *</span>
                <input type="tel" name="celular" value="<?= e($value('celular')) ?>" minlength="8" maxlength="15" required autocomplete="tel" placeholder="60000000">
                <?php if ($error('celular')): ?><small class="field-error"><?= e($error('celular')) ?></small><?php endif; ?>
            </label>
        </div>
    </section>

    <section class="form-card accent-card">
        <div class="section-title">
            <span>03</span>
            <div><h2>Perfil laboral inicial</h2><p>Estos datos se firman con OpenSSL para poder detectar adulteraciones.</p></div>
        </div>
        <div class="form-grid three-columns">
            <label class="field">
                <span>Tipo de empleado *</span>
                <select name="tipo_empleado_id" required>
                    <option value="">Seleccionar</option>
                    <?php foreach ($catalogs['tipos_empleado'] as $item): ?>
                        <option value="<?= e($item['id']) ?>"<?= selected($value('tipo_empleado_id'), $item['id']) ?>><?= e($item['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($error('tipo_empleado_id')): ?><small class="field-error"><?= e($error('tipo_empleado_id')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Planilla *</span>
                <select name="tipo_planilla_id" required>
                    <option value="">Seleccionar</option>
                    <?php foreach ($catalogs['tipos_planilla'] as $item): ?>
                        <option value="<?= e($item['id']) ?>"<?= selected($value('tipo_planilla_id'), $item['id']) ?>><?= e($item['codigo'] . ' — ' . $item['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($error('tipo_planilla_id')): ?><small class="field-error"><?= e($error('tipo_planilla_id')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Ocupación / puesto *</span>
                <select name="ocupacion_id" required>
                    <option value="">Seleccionar</option>
                    <?php foreach ($catalogs['ocupaciones'] as $item): ?>
                        <option value="<?= e($item['id']) ?>"<?= selected($value('ocupacion_id'), $item['id']) ?>><?= e($item['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($error('ocupacion_id')): ?><small class="field-error"><?= e($error('ocupacion_id')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Salario *</span>
                <div class="input-prefix"><span>B/.</span><input type="number" name="salario" value="<?= e($value('salario')) ?>" min="0.01" step="0.01" required></div>
                <?php if ($error('salario')): ?><small class="field-error"><?= e($error('salario')) ?></small><?php endif; ?>
            </label>
            <label class="field">
                <span>Fecha de inicio *</span>
                <input type="date" name="fecha_inicio" value="<?= e($value('fecha_inicio', date('Y-m-d'))) ?>" required>
                <?php if ($error('fecha_inicio')): ?><small class="field-error"><?= e($error('fecha_inicio')) ?></small><?php endif; ?>
            </label>
            <div class="info-tile">
                <strong>Estado inicial</strong>
                <span>Cargo_Activo = 1</span>
                <span>Empleado_Activo = 1</span>
            </div>
        </div>
        <div class="integrity-note">
            <strong>Datos sensibles firmados:</strong> salario, código del empleado, tipo de empleado, planilla, ocupación y fecha de inicio.
        </div>
    </section>

    <div class="form-actions">
        <a class="button button-ghost" href="<?= e(url('')) ?>">Cancelar</a>
        <button class="button button-primary" type="submit">Guardar colaborador</button>
    </div>
</form>
