<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /** @param array<string,mixed> $data */
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        extract($data, EXTR_SKIP);

        $viewFile = APP_ROOT . '/app/Views/' . $view . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException("Vista no encontrada: {$view}");
        }

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        require APP_ROOT . '/app/Views/layouts/app.php';
    }

    protected function notFound(string $message = 'El recurso solicitado no existe.'): void
    {
        $this->render('errors/404', [
            'title' => 'No encontrado',
            'message' => $message,
        ], 404);
    }
}
