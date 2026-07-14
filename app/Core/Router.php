<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int,array{method:string,pattern:string,handler:array{0:class-string,1:string}}> */
    private array $routes = [];

    /** @param array{0:class-string,1:string} $handler */
    public function get(string $pattern, array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    /** @param array{0:class-string,1:string} $handler */
    public function post(string $pattern, array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /** @param array{0:class-string,1:string} $handler */
    private function add(string $method, string $pattern, array $handler): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        $this->routes[] = [
            'method' => $method,
            'pattern' => $normalized,
            'handler' => $handler,
        ];
    }

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = $this->requestPath();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $regex = preg_replace_callback(
                '/\{([A-Za-z_][A-Za-z0-9_]*)\}/',
                static fn (array $match): string => '(?P<' . $match[1] . '>[^/]+)',
                $route['pattern']
            );

            if ($regex === null || !preg_match('#^' . $regex . '$#', $path, $matches)) {
                continue;
            }

            $parameters = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $parameters[] = urldecode((string) $value);
                }
            }

            [$class, $action] = $route['handler'];
            $controller = new $class();
            $controller->{$action}(...$parameters);
            return;
        }

        http_response_code(404);
        $controller = new class extends Controller {
            public function show(): void
            {
                $this->notFound();
            }
        };
        $controller->show();
    }

    private function requestPath(): string
    {
        if (isset($_GET['route'])) {
            $path = '/' . trim((string) $_GET['route'], '/');
            return $path === '//' ? '/' : $path;
        }

        $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $base = rtrim(dirname($scriptName), '/.');

        if ($base !== '' && $base !== '/' && str_starts_with($uriPath, $base)) {
            $uriPath = substr($uriPath, strlen($base)) ?: '/';
        }

        if (str_starts_with($uriPath, '/index.php')) {
            $uriPath = substr($uriPath, strlen('/index.php')) ?: '/';
        }

        $path = '/' . trim($uriPath, '/');
        return $path === '//' ? '/' : $path;
    }
}
