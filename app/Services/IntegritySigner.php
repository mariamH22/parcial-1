<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class IntegritySigner
{
    private const ALGORITHM_LABEL = 'SHA256withRSA';

    private function __construct()
    {
    }

    public static function algorithm(): string
    {
        return self::ALGORITHM_LABEL;
    }

    public static function ensureKeyPair(): void
    {
        if (!extension_loaded('openssl')) {
            throw new RuntimeException('La extensión OpenSSL de PHP debe estar habilitada.');
        }

        $privatePath = self::privateKeyPath();
        $publicPath = self::publicKeyPath();

        if (is_file($privatePath) && is_file($publicPath)) {
            return;
        }

        $directory = dirname($privatePath);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo crear el directorio de llaves de integridad.');
        }

        $key = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'digest_alg' => 'sha256',
        ]);

        if ($key === false) {
            throw new RuntimeException('OpenSSL no pudo generar el par de llaves.');
        }

        if (!openssl_pkey_export($key, $privateKey)) {
            throw new RuntimeException('No se pudo exportar la llave privada.');
        }

        $details = openssl_pkey_get_details($key);
        if ($details === false || empty($details['key'])) {
            throw new RuntimeException('No se pudo obtener la llave pública.');
        }

        self::atomicWrite($privatePath, $privateKey, 0600);
        self::atomicWrite($publicPath, (string) $details['key'], 0644);
    }

    /** @param array<string,mixed> $profile */
    public static function sign(array $profile): string
    {
        self::ensureKeyPair();
        $privateKey = openssl_pkey_get_private((string) file_get_contents(self::privateKeyPath()));
        if ($privateKey === false) {
            throw new RuntimeException('La llave privada de integridad no es válida.');
        }

        $signature = '';
        $signed = openssl_sign(self::canonicalPayload($profile), $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (!$signed) {
            throw new RuntimeException('No se pudo firmar el perfil laboral.');
        }

        return base64_encode($signature);
    }

    /** @param array<string,mixed> $profile */
    public static function verify(array $profile, ?string $signature): bool
    {
        if ($signature === null || trim($signature) === '') {
            return false;
        }

        self::ensureKeyPair();
        $publicKey = openssl_pkey_get_public((string) file_get_contents(self::publicKeyPath()));
        $decoded = base64_decode($signature, true);

        if ($publicKey === false || $decoded === false) {
            return false;
        }

        return openssl_verify(
            self::canonicalPayload($profile),
            $decoded,
            $publicKey,
            OPENSSL_ALGO_SHA256
        ) === 1;
    }

    public static function publicKeyFingerprint(): string
    {
        self::ensureKeyPair();
        $publicKey = (string) file_get_contents(self::publicKeyPath());
        return strtoupper(implode(':', str_split(hash('sha256', $publicKey), 2)));
    }

    /** @param array<string,mixed> $profile */
    public static function canonicalPayload(array $profile): string
    {
        $payload = [
            'codigo_empleado' => (string) ($profile['codigo_empleado'] ?? $profile['colaborador_id'] ?? ''),
            'salario' => number_format((float) ($profile['salario'] ?? 0), 2, '.', ''),
            'tipo_empleado' => (string) ($profile['tipo_empleado_id'] ?? ''),
            'planilla' => (string) ($profile['tipo_planilla_id'] ?? ''),
            'ocupacion' => (string) ($profile['ocupacion_id'] ?? ''),
            'fecha_inicio' => (string) ($profile['fecha_inicio'] ?? ''),
        ];

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('No se pudo serializar la información para firmarla.');
        }

        return $json;
    }

    private static function privateKeyPath(): string
    {
        return APP_ROOT . '/storage/keys/private.pem';
    }

    private static function publicKeyPath(): string
    {
        return APP_ROOT . '/storage/keys/public.pem';
    }

    private static function atomicWrite(string $path, string $contents, int $permissions): void
    {
        $temporary = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
            throw new RuntimeException("No se pudo escribir {$path}.");
        }
        @chmod($temporary, $permissions);

        if (!rename($temporary, $path)) {
            @unlink($temporary);
            throw new RuntimeException("No se pudo instalar {$path}.");
        }
    }
}
