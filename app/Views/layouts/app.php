<?php
/** @var string $content */
$flashMessages = consume_flash();
$appName = (string) config('app.name', 'iTECH Contrataciones');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e(($title ?? 'Inicio') . ' | ' . $appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('')) ?>" aria-label="Inicio">
            <span class="brand-mark">iT</span>
            <span>
                <strong>iTECH</strong>
                <small>Contrataciones</small>
            </span>
        </a>
        <nav class="main-nav" aria-label="Navegación principal">
            <a href="<?= e(url('')) ?>">Colaboradores</a>
            <a href="<?= e(url('colaboradores/crear')) ?>">Nuevo registro</a>
            <a href="<?= e(url('reportes')) ?>">Reporte e integridad</a>
        </nav>
    </div>
</header>

<main class="container page-shell">
    <?php foreach ($flashMessages as $type => $messages): ?>
        <?php foreach ($messages as $message): ?>
            <div class="alert alert-<?= e($type) ?>" role="alert">
                <span class="alert-dot" aria-hidden="true"></span>
                <span><?= e($message) ?></span>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <p>© <?= e(date('Y')) ?> iTECH Contrataciones. All rights reserved.</p>
        <p>
            Contacto: <a href="mailto:<?= e((string) config('app.contact_email')) ?>"><?= e((string) config('app.contact_email')) ?></a>
            <span aria-hidden="true">·</span>
            <?= e((string) config('app.contact_phone')) ?>
        </p>
    </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
