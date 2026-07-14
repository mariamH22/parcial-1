<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

final class Validator
{
    private function __construct()
    {
    }

    /** @param array<string,mixed> $data @return array<string,string> */
    public static function collaborator(array $data): array
    {
        $errors = [];

        if (!preg_match('/^[A-Z0-9-]{5,20}$/', (string) ($data['identidad'] ?? ''))) {
            $errors['identidad'] = 'Usa entre 5 y 20 caracteres: letras, números o guion.';
        }

        foreach (['nombre' => 'nombre', 'apellido' => 'apellido'] as $key => $label) {
            $value = (string) ($data[$key] ?? '');
            if (!preg_match("/^[\\p{L}][\\p{L} '\\-]{1,79}$/u", $value)) {
                $errors[$key] = "Escribe un {$label} válido de 2 a 80 caracteres.";
            }
        }

        $age = (int) ($data['edad'] ?? 0);
        if ($age < 18 || $age > 100) {
            $errors['edad'] = 'La edad debe estar entre 18 y 100 años.';
        }

        if ((int) ($data['tipo_sangre_id'] ?? 0) < 1) {
            $errors['tipo_sangre_id'] = 'Selecciona el tipo de sangre.';
        }

        if (!in_array((string) ($data['sexo'] ?? ''), ['F', 'M', 'O'], true)) {
            $errors['sexo'] = 'Selecciona una opción válida.';
        }

        $nationality = (string) ($data['nacionalidad'] ?? '');
        if (self::length($nationality) < 3 || self::length($nationality) > 80) {
            $errors['nacionalidad'] = 'La nacionalidad debe tener entre 3 y 80 caracteres.';
        }

        if ((int) ($data['ruta_id'] ?? 0) < 1) {
            $errors['ruta_id'] = 'Selecciona la ruta del colaborador.';
        }

        $email = (string) ($data['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $errors['email'] = 'Escribe un correo válido.';
        }

        if (!preg_match('/^\d{8,15}$/', (string) ($data['celular'] ?? ''))) {
            $errors['celular'] = 'El celular debe contener entre 8 y 15 dígitos.';
        }

        return $errors;
    }

    /** @param array<string,mixed> $data @return array<string,string> */
    public static function profile(array $data): array
    {
        $errors = [];

        foreach ([
            'tipo_empleado_id' => 'Selecciona el tipo de empleado.',
            'tipo_planilla_id' => 'Selecciona el tipo de planilla.',
            'ocupacion_id' => 'Selecciona la ocupación.',
        ] as $field => $message) {
            if ((int) ($data[$field] ?? 0) < 1) {
                $errors[$field] = $message;
            }
        }

        $salary = (float) ($data['salario'] ?? 0);
        if ($salary <= 0 || $salary > 9999999999.99) {
            $errors['salario'] = 'El salario debe ser mayor que cero.';
        }

        if (!self::isDate((string) ($data['fecha_inicio'] ?? ''))) {
            $errors['fecha_inicio'] = 'Selecciona una fecha de inicio válida.';
        }

        return $errors;
    }

    /** @param array{fecha_fin:string,motivo_baja:string} $data @return array<string,string> */
    public static function termination(array $data, string $startDate): array
    {
        $errors = [];

        if (!self::isDate($data['fecha_fin'])) {
            $errors['fecha_fin'] = 'Selecciona una fecha de finalización válida.';
        } elseif (self::isDate($startDate) && $data['fecha_fin'] < $startDate) {
            $errors['fecha_fin'] = 'La fecha final no puede ser anterior a la fecha de inicio.';
        }

        $reasonLength = self::length($data['motivo_baja']);
        if ($reasonLength < 3 || $reasonLength > 255) {
            $errors['motivo_baja'] = 'Indica un motivo de 3 a 255 caracteres.';
        }

        return $errors;
    }

    private static function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    public static function isDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }
}
