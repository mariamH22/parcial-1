<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class XlsxExporter
{
    /** @var array<int,array{key:string,label:string,width:float,type?:string}> */
    private const COLUMNS = [
        ['key' => 'codigo_empleado', 'label' => 'Código', 'width' => 11],
        ['key' => 'identidad', 'label' => 'Identidad', 'width' => 18],
        ['key' => 'nombre', 'label' => 'Nombre', 'width' => 18],
        ['key' => 'apellido', 'label' => 'Apellido', 'width' => 18],
        ['key' => 'edad', 'label' => 'Edad', 'width' => 9],
        ['key' => 'tipo_sangre', 'label' => 'Sangre', 'width' => 10],
        ['key' => 'sexo_texto', 'label' => 'Sexo', 'width' => 12],
        ['key' => 'nacionalidad', 'label' => 'Nacionalidad', 'width' => 18],
        ['key' => 'ruta', 'label' => 'Ruta', 'width' => 17],
        ['key' => 'email', 'label' => 'Correo', 'width' => 28],
        ['key' => 'celular', 'label' => 'Celular', 'width' => 16],
        ['key' => 'tipo_empleado', 'label' => 'Tipo empleado', 'width' => 18],
        ['key' => 'tipo_planilla', 'label' => 'Planilla', 'width' => 18],
        ['key' => 'ocupacion', 'label' => 'Ocupación', 'width' => 22],
        ['key' => 'salario', 'label' => 'Salario', 'width' => 14, 'type' => 'money'],
        ['key' => 'fecha_inicio', 'label' => 'Fecha inicio', 'width' => 14],
        ['key' => 'fecha_fin', 'label' => 'Fecha fin', 'width' => 14],
        ['key' => 'cargo_activo_texto', 'label' => 'Cargo activo', 'width' => 14],
        ['key' => 'empleado_activo_texto', 'label' => 'Empleado activo', 'width' => 17],
        ['key' => 'motivo_baja', 'label' => 'Motivo', 'width' => 28],
        ['key' => 'integridad_estado', 'label' => 'Integridad', 'width' => 16],
        ['key' => 'resumen_csv', 'label' => 'Resumen separado por comas', 'width' => 55],
    ];

    private function __construct()
    {
    }

    /** @param array<int,array<string,mixed>> $rows */
    public static function download(string $filename, array $rows): never
    {
        $temporary = tempnam(sys_get_temp_dir(), 'itech_xlsx_');
        if ($temporary === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para la exportación.');
        }

        self::createFile($temporary, $rows);

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'reporte.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . (string) filesize($temporary));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($temporary);
        @unlink($temporary);
        exit;
    }

    /** @param array<int,array<string,mixed>> $rows */
    public static function createFile(string $path, array $rows): void
    {
        $files = [
            '[Content_Types].xml' => self::contentTypesXml(),
            '_rels/.rels' => self::rootRelationshipsXml(),
            'docProps/app.xml' => self::appPropertiesXml(),
            'docProps/core.xml' => self::corePropertiesXml(),
            'xl/workbook.xml' => self::workbookXml(),
            'xl/_rels/workbook.xml.rels' => self::workbookRelationshipsXml(),
            'xl/styles.xml' => self::stylesXml(),
            'xl/worksheets/sheet1.xml' => self::worksheetXml($rows),
        ];

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo construir el archivo Excel.');
            }
            foreach ($files as $name => $contents) {
                $zip->addFromString($name, $contents);
            }
            $zip->close();
            return;
        }

        SimpleZipWriter::write($path, $files);
    }

    /** @param array<int,array<string,mixed>> $rows */
    private static function worksheetXml(array $rows): string
    {
        $columnXml = '';
        foreach (self::COLUMNS as $index => $column) {
            $number = $index + 1;
            $columnXml .= sprintf('<col min="%d" max="%d" width="%s" customWidth="1"/>', $number, $number, $column['width']);
        }

        $sheetRows = '<row r="1" ht="26" customHeight="1">';
        foreach (self::COLUMNS as $index => $column) {
            $sheetRows .= self::inlineCell(self::columnName($index + 1) . '1', $column['label'], 1);
        }
        $sheetRows .= '</row>';

        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 2;
            $sheetRows .= '<row r="' . $excelRow . '">';

            foreach (self::COLUMNS as $columnIndex => $column) {
                $reference = self::columnName($columnIndex + 1) . $excelRow;
                $value = $row[$column['key']] ?? '';
                $style = 5;

                if ($column['key'] === 'integridad_estado') {
                    $style = $value === 'Íntegro' ? 3 : ($value === 'Adulterado' ? 4 : 5);
                }

                if (($column['type'] ?? '') === 'money' && $value !== '' && $value !== null) {
                    $sheetRows .= self::numberCell($reference, (float) $value, 2);
                } else {
                    $sheetRows .= self::inlineCell($reference, (string) ($value ?? ''), $style);
                }
            }

            $sheetRows .= '</row>';
        }

        $lastRow = max(1, count($rows) + 1);
        $lastColumn = self::columnName(count(self::COLUMNS));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . '<cols>' . $columnXml . '</cols>'
            . '<sheetData>' . $sheetRows . '</sheetData>'
            . '<autoFilter ref="A1:' . $lastColumn . $lastRow . '"/>'
            . '</worksheet>';
    }

    private static function inlineCell(string $reference, string $value, int $style): string
    {
        return '<c r="' . $reference . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">'
            . self::xml($value)
            . '</t></is></c>';
    }

    private static function numberCell(string $reference, float $value, int $style): string
    {
        return '<c r="' . $reference . '" s="' . $style . '"><v>'
            . number_format($value, 2, '.', '')
            . '</v></c>';
    }

    private static function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $number = intdiv($number - 1, 26);
        }
        return $name;
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '</Types>';
    }

    private static function rootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Reporte de colaboradores" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;B/. &quot;#,##0.00"/></numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF175CD3"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFD1FADF"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE4E2"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD0D5DD"/></left><right style="thin"><color rgb="FFD0D5DD"/></right><top style="thin"><color rgb="FFD0D5DD"/></top><bottom style="thin"><color rgb="FFD0D5DD"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private static function appPropertiesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            . '<Application>iTECH Contrataciones</Application><DocSecurity>0</DocSecurity><ScaleCrop>false</ScaleCrop>'
            . '<HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Worksheets</vt:lpstr></vt:variant><vt:variant><vt:i4>1</vt:i4></vt:variant></vt:vector></HeadingPairs>'
            . '<TitlesOfParts><vt:vector size="1" baseType="lpstr"><vt:lpstr>Reporte de colaboradores</vt:lpstr></vt:vector></TitlesOfParts>'
            . '</Properties>';
    }

    private static function corePropertiesXml(): string
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:creator>iTECH Contrataciones</dc:creator><cp:lastModifiedBy>iTECH Contrataciones</cp:lastModifiedBy>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:created>'
            . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:modified>'
            . '</cp:coreProperties>';
    }
}
