<?php

declare(strict_types=1);

namespace App\Services;

final class DataSanitizer
{
    private function __construct()
    {
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public static function collaborator(array $input): array
    {
        return [
            'identidad' => self::identity($input['identidad'] ?? ''),
            'nombre' => self::title($input['nombre'] ?? ''),
            'apellido' => self::title($input['apellido'] ?? ''),
            'edad' => self::integer($input['edad'] ?? 0),
            'tipo_sangre_id' => self::integer($input['tipo_sangre_id'] ?? 0),
            'sexo' => strtoupper(self::text($input['sexo'] ?? '')),
            'nacionalidad' => self::title($input['nacionalidad'] ?? ''),
            'ruta_id' => self::integer($input['ruta_id'] ?? 0),
            'email' => strtolower(self::text($input['email'] ?? '')),
            'celular' => self::phone($input['celular'] ?? ''),
        ];
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    public static function profile(array $input): array
    {
        return [
            'tipo_empleado_id' => self::integer($input['tipo_empleado_id'] ?? 0),
            'tipo_planilla_id' => self::integer($input['tipo_planilla_id'] ?? 0),
            'ocupacion_id' => self::integer($input['ocupacion_id'] ?? 0),
            'salario' => self::decimal($input['salario'] ?? ''),
            'fecha_inicio' => self::date($input['fecha_inicio'] ?? ''),
        ];
    }

    /** @param array<string,mixed> $input @return array{fecha_fin:string,motivo_baja:string} */
    public static function termination(array $input): array
    {
        return [
            'fecha_fin' => self::date($input['fecha_fin'] ?? ''),
            'motivo_baja' => self::text($input['motivo_baja'] ?? ''),
        ];
    }

    public static function text(mixed $value): string
    {
        $text = trim(strip_tags((string) $value));
        return (string) preg_replace('/\s+/u', ' ', $text);
    }

    public static function title(mixed $value): string
    {
        $text = self::text($value);
        if ($text === '') {
            return '';
        }

        if (function_exists('mb_convert_case')) {
            return mb_convert_case(mb_strtolower($text, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        return ucwords(strtolower($text));
    }

    public static function identity(mixed $value): string
    {
        $identity = strtoupper(self::text($value));
        $identity = str_replace(' ', '', $identity);
        return (string) preg_replace('/[^A-Z0-9-]/', '', $identity);
    }

    public static function phone(mixed $value): string
    {
        return (string) preg_replace('/\D+/', '', (string) $value);
    }

    public static function integer(mixed $value): int
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : 0;
    }

    public static function decimal(mixed $value): string
    {
        $number = str_replace(['B/.', '$', ' ', "\u{00A0}"], '', (string) $value);
        $number = trim($number);

        $lastComma = strrpos($number, ',');
        $lastDot = strrpos($number, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $number = str_replace('.', '', $number);
                $number = str_replace(',', '.', $number);
            } else {
                $number = str_replace(',', '', $number);
            }
        } elseif ($lastComma !== false) {
            $number = str_replace(',', '.', $number);
        }

        $number = (string) preg_replace('/[^0-9.\-]/', '', $number);
        if (!is_numeric($number)) {
            return '0.00';
        }

        return number_format((float) $number, 2, '.', '');
    }

    public static function date(mixed $value): string
    {
        return trim((string) $value);
    }
}
