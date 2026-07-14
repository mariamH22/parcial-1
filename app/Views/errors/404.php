<?php /** @var string $message */ ?>
<section class="empty-state standalone-empty">
    <div class="empty-icon">404</div>
    <h1>No encontrado</h1>
    <p><?= e($message) ?></p>
    <a class="button button-primary" href="<?= e(url('')) ?>">Volver al inicio</a>
</section>
