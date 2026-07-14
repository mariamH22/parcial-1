<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Escritor ZIP mínimo (método STORE, sin compresión) para generar .xlsx
 * aun cuando la extensión ext-zip no esté instalada.
 */
final class SimpleZipWriter
{
    private function __construct()
    {
    }

    /** @param array<string,string> $files */
    public static function write(string $path, array $files): void
    {
        [$dosTime, $dosDate] = self::dosDateTime();
        $archive = '';
        $centralDirectory = '';
        $offset = 0;
        $entries = 0;

        foreach ($files as $name => $contents) {
            $name = str_replace('\\', '/', $name);
            $nameLength = strlen($name);
            $size = strlen($contents);
            $crc = (int) sprintf('%u', crc32($contents));

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0,
                0,
                $dosTime,
                $dosDate,
                $crc,
                $size,
                $size,
                $nameLength,
                0
            );

            $archive .= $localHeader . $name . $contents;

            $centralDirectory .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                0,
                $dosTime,
                $dosDate,
                $crc,
                $size,
                $size,
                $nameLength,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $offset += strlen($localHeader) + $nameLength + $size;
            $entries++;
        }

        if ($entries > 65535) {
            throw new RuntimeException('La exportación excede el límite del escritor ZIP simple.');
        }

        $endRecord = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $entries,
            $entries,
            strlen($centralDirectory),
            strlen($archive),
            0
        );

        if (file_put_contents($path, $archive . $centralDirectory . $endRecord, LOCK_EX) === false) {
            throw new RuntimeException('No se pudo escribir el archivo Excel.');
        }
    }

    /** @return array{0:int,1:int} */
    private static function dosDateTime(): array
    {
        $year = max(1980, (int) date('Y'));
        $month = (int) date('n');
        $day = (int) date('j');
        $hour = (int) date('G');
        $minute = (int) date('i');
        $second = (int) date('s');

        $time = ($hour << 11) | ($minute << 5) | intdiv($second, 2);
        $date = (($year - 1980) << 9) | ($month << 5) | $day;

        return [$time, $date];
    }
}
