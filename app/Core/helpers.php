<?php

declare(strict_types=1);

/** @return mixed */
function config(?string $key = null, mixed $default = null): mixed
{
    static $configuration;

    if ($configuration === null) {
        $configuration = require APP_ROOT . '/app/Config/config.php';
    }

    if ($key === null || $key === '') {
        return $configuration;
    }

    $value = $configuration;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $base = rtrim(dirname($scriptName), '/.');
    $base = $base === '/' ? '' : $base;

    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path, int $status = 302): never
{
    header('Location: ' . url($path), true, $status);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][$type][] = $message;
}

/** @return array<string, array<int, string>> */
function consume_flash(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $provided = (string) ($_POST['_token'] ?? '');
    $stored = (string) ($_SESSION['_csrf_token'] ?? '');

    if ($stored === '' || $provided === '' || !hash_equals($stored, $provided)) {
        http_response_code(419);
        throw new RuntimeException('La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.');
    }
}

function selected(mixed $actual, mixed $expected): string
{
    return (string) $actual === (string) $expected ? ' selected' : '';
}

function checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}

function display_date(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }

    $timestamp = strtotime($date);
    return $timestamp === false ? $date : date('d/m/Y', $timestamp);
}

function display_money(mixed $amount): string
{
    if ($amount === null || $amount === '') {
        return '—';
    }

    return 'B/. ' . number_format((float) $amount, 2, '.', ',');
}
