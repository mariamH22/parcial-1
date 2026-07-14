<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $staticFile = __DIR__ . $requestPath;
    if ($requestPath !== '/' && is_file($staticFile)) {
        return false;
    }
    // El servidor incorporado coloca la ruta solicitada en SCRIPT_NAME.
    // Se normaliza para que el router y los enlaces usen la raíz correcta.
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = APP_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_ROOT . '/app/Core/helpers.php';

date_default_timezone_set((string) config('app.timezone', 'America/Panama'));
session_name('itech_contrataciones_session');
session_start();

set_exception_handler(static function (Throwable $exception): void {
    $logLine = sprintf(
        "[%s] %s in %s:%d\n%s\n\n",
        date('c'),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );
    @file_put_contents(APP_ROOT . '/storage/logs/app.log', $logLine, FILE_APPEND | LOCK_EX);

    $currentStatus = http_response_code();
    if ($currentStatus < 400) {
        http_response_code(500);
    }
    $debug = (bool) config('app.debug', false);
    $message = $debug
        ? $exception->getMessage()
        : 'Ocurrió un error interno. Revisa storage/logs/app.log.';

    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Error</title>';
    echo '<style>body{font-family:system-ui;background:#f8fafc;padding:3rem;color:#172033}.box{max-width:760px;margin:auto;background:white;padding:2rem;border-radius:16px;box-shadow:0 12px 34px #0f172a1f}h1{color:#b42318}a{color:#175cd3}</style>';
    echo '<div class="box"><h1>No se pudo completar la operación</h1><p>' . e($message) . '</p><p><a href="' . e(url('')) . '">Volver al inicio</a></p></div></html>';
});

use App\Controllers\ColaboradorController;
use App\Controllers\ReporteController;
use App\Core\Router;

$router = new Router();
$router->get('/', [ColaboradorController::class, 'index']);
$router->get('/colaboradores/crear', [ColaboradorController::class, 'create']);
$router->post('/colaboradores/guardar', [ColaboradorController::class, 'store']);
$router->get('/colaboradores/{id}/editar', [ColaboradorController::class, 'edit']);
$router->post('/colaboradores/{id}/actualizar', [ColaboradorController::class, 'update']);
$router->get('/colaboradores/{id}/promover', [ColaboradorController::class, 'promotionForm']);
$router->post('/colaboradores/{id}/promover', [ColaboradorController::class, 'promote']);
$router->get('/colaboradores/{id}/baja', [ColaboradorController::class, 'terminationForm']);
$router->post('/colaboradores/{id}/baja', [ColaboradorController::class, 'terminate']);
$router->get('/reportes', [ReporteController::class, 'index']);
$router->get('/reportes/exportar', [ReporteController::class, 'export']);
$router->dispatch();
