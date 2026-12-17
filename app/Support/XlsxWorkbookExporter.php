<?php

namespace App\Support;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class XlsxWorkbookExporter
{
    /**
     * Membuat file .xlsx sementara dari daftar sheet dan mengirimkannya sebagai unduhan HTTP.
     *
     * @param  array<int, array{
     *     name: string,
     *     freeze_row?: int,
     *     auto_filter?: string,
     *     col_widths?: array<int, int|float>,
     *     rows: array<int, array<int, mixed>>
     * }>  $sheets
     */
    public static function streamDownload(string $filename, array $sheets): StreamedResponse
    {
        $tempPath = self::buildWorkbookFile($sheets);

        return response()->streamDownload(function () use ($tempPath): void {
            $stream = fopen($tempPath, 'rb');
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
            @unlink($tempPath);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Menyusun paket OOXML .xlsx valid pada file sementara dan mengembalikan path file tersebut.
     *
     * @param  array<int, array{
     *     name: string,
     *     freeze_row?: int,
     *     auto_filter?: string,
     *     col_widths?: array<int, int|float>,
     *     rows: array<int, array<int, mixed>>
     * }>  $sheets
     */
    public static function buildWorkbookFile(array $sheets): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk ekspor Excel (.xlsx).');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'toya_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara ekspor Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal menginisialisasi arsip Excel (.xlsx).');
        }

        $sharedStrings = [];
        $sharedStringMap = [];
        $internString = static function (string $value) use (&$sharedStrings, &$sharedStringMap): int {
            $clean = self::sanitizeXmlText($value);
            if (isset($sharedStringMap[$clean])) {
                return $sharedStringMap[$clean];
            }
            $idx = count($sharedStrings);
            $sharedStrings[] = $clean;
            $sharedStringMap[$clean] = $idx;

            return $idx;
        };

        $normalizedSheets = [];
        foreach ($sheets as $idx => $sheet) {
            $normalizedSheets[] = [
                'name' => self::sanitizeSheetName((string) ($sheet['name'] ?? 'Sheet'.($idx + 1)), $idx),
                'freeze_row' => (int) ($sheet['freeze_row'] ?? 0),
                'auto_filter' => (string) ($sheet['auto_filter'] ?? ''),
                'col_widths' => $sheet['col_widths'] ?? [],
                'rows' => $sheet['rows'] ?? [],
            ];
        }

        foreach ($normalizedSheets as $idx => $sheet) {
            $sheetXml = self::buildWorksheetXml($sheet, $internString);
            $zip->addFromString('xl/worksheets/sheet'.($idx + 1).'.xml', $sheetXml);
        }

        $zip->addFromString('[Content_Types].xml', self::buildContentTypesXml(count($normalizedSheets)));
        $zip->addFromString('_rels/.rels', self::buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', self::buildWorkbookXml($normalizedSheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::buildWorkbookRelsXml(count($normalizedSheets)));
        $zip->addFromString('xl/styles.xml', self::buildStylesXml());
        $zip->addFromString('xl/sharedStrings.xml', self::buildSharedStringsXml($sharedStrings));

        $zip->close();

        return $tempPath;
    }

    /**
     * Mengonversi indeks kolom berbasis 0 ke huruf kolom Excel (0 -> A, 26 -> AA).
     */
    public static function colLetter(int $colIndex): string
    {
        $dividend = $colIndex + 1;
        $letter = '';
        while ($dividend > 0) {
            $modulo = ($dividend - 1) % 26;
            $letter = chr(65 + $modulo).$letter;
            $dividend = (int) (($dividend - $modulo) / 26);
        }

        return $letter;
    }

    /**
     * @param  array{
     *     name: string,
     *     freeze_row: int,
     *     auto_filter: string,
     *     col_widths: array<int, int|float>,
     *     rows: array<int, array<int, mixed>>
     * }  $sheet
     * @param  callable(string): int  $internString
     */
    private static function buildWorksheetXml(array $sheet, callable $internString): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        if ($sheet['freeze_row'] > 0) {
            $split = $sheet['freeze_row'];
            $topLeft = 'A'.($split + 1);
            $xml .= '<sheetViews><sheetView tabSelected="0" workbookViewId="0">'
                .'<pane ySplit="'.$split.'" topLeftCell="'.$topLeft.'" activePane="bottomLeft" state="frozen"/>'
                .'<selection pane="bottomLeft" activeCell="'.$topLeft.'" sqref="'.$topLeft.'"/>'
                .'</sheetView></sheetViews>';
        } else {
            $xml .= '<sheetViews><sheetView workbookViewId="0"/></sheetViews>';
        }

        $xml .= '<sheetFormatPr defaultRowHeight="20"/>';

        if (! empty($sheet['col_widths'])) {
            $xml .= '<cols>';
            foreach ($sheet['col_widths'] as $colIdx => $width) {
                $colNum = (int) $colIdx + 1;
                $xml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.number_format((float) $width, 2, '.', '').'" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach ($sheet['rows'] as $rowIdx => $rowCells) {
            $excelRowNum = $rowIdx + 1;
            $xml .= '<row r="'.$excelRowNum.'">';

            foreach ($rowCells as $colIdx => $cellDef) {
                $cellRef = self::colLetter((int) $colIdx).$excelRowNum;
                $xml .= self::buildCellXml($cellRef, $cellDef, $internString);
            }

            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        if ($sheet['auto_filter'] !== '') {
            $xml .= '<autoFilter ref="'.self::xmlEscape($sheet['auto_filter']).'"/>';
        }

        $xml .= '</worksheet>';

        return $xml;
    }

    /**
     * @param  callable(string): int  $internString
     */
    private static function buildCellXml(string $cellRef, mixed $cellDef, callable $internString): string
    {
        if (! is_array($cellDef)) {
            if (is_int($cellDef) || is_float($cellDef)) {
                return '<c r="'.$cellRef.'" s="3"><v>'.$cellDef.'</v></c>';
            }

            $strIdx = $internString((string) $cellDef);

            return '<c r="'.$cellRef.'" s="2" t="s"><v>'.$strIdx.'</v></c>';
        }

        $style = (int) ($cellDef['s'] ?? 0);
        $type = (string) ($cellDef['type'] ?? 'auto');
        $formula = isset($cellDef['f']) ? ltrim((string) $cellDef['f'], '=') : '';
        $value = $cellDef['v'] ?? '';

        if ($type === 'f' || $formula !== '') {
            $numVal = is_numeric($value) ? (string) $value : '0';

            return '<c r="'.$cellRef.'" s="'.$style.'"><f>'.self::xmlEscape($formula).'</f><v>'.$numVal.'</v></c>';
        }

        if ($type === 'n' || ($type === 'auto' && (is_int($value) || is_float($value)))) {
            return '<c r="'.$cellRef.'" s="'.$style.'"><v>'.(is_numeric($value) ? $value : 0).'</v></c>';
        }

        $text = (string) $value;
        if ($text === '' && $style === 0) {
            return '';
        }

        $strIdx = $internString($text);

        return '<c r="'.$cellRef.'" s="'.$style.'" t="s"><v>'.$strIdx.'</v></c>';
    }

    private static function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            .$overrides
            .'</Types>';
    }

    private static function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int, array{name: string}>  $sheets
     */
    private static function buildWorkbookXml(array $sheets): string
    {
        $sheetTags = '';
        foreach ($sheets as $idx => $sheet) {
            $sheetId = $idx + 1;
            $rId = 'rId'.$sheetId;
            $sheetTags .= '<sheet name="'.self::xmlEscape($sheet['name']).'" sheetId="'.$sheetId.'" r:id="'.$rId.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetTags.'</sheets>'
            .'<calcPr calcId="191029" fullCalcOnLoad="1"/>'
            .'</workbook>';
    }

    private static function buildWorkbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $stylesRid = 'rId'.($sheetCount + 1);
        $stringsRid = 'rId'.($sheetCount + 2);
        $rels .= '<Relationship Id="'.$stylesRid.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $rels .= '<Relationship Id="'.$stringsRid.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private static function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="3">'
            .'<numFmt numFmtId="164" formatCode="#,##0"/>'
            .'<numFmt numFmtId="165" formatCode="0.0%"/>'
            .'<numFmt numFmtId="166" formatCode="&quot;Rp &quot;#,##0"/>'
            .'</numFmts>'
            .'<fonts count="5">'
            .'<font><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FF1D6FE8"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="5">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1D6FE8"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="3">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FF94A3B8"/></top><bottom style="medium"><color rgb="FF1D6FE8"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="15">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="2" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="165" fontId="2" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="166" fontId="2" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  array<int, string>  $strings
     */
    private static function buildSharedStringsXml(array $strings): string
    {
        $count = count($strings);
        $items = '';
        foreach ($strings as $s) {
            $items .= '<si><t xml:space="preserve">'.self::xmlEscape($s).'</t></si>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.$count.'" uniqueCount="'.$count.'">'
            .$items
            .'</sst>';
    }

    private static function sanitizeSheetName(string $name, int $fallbackIndex): string
    {
        $clean = str_replace([':', '\\', '/', '?', '*', '[', ']'], '-', trim($name));
        if ($clean === '') {
            $clean = 'Sheet'.($fallbackIndex + 1);
        }

        return mb_substr($clean, 0, 31);
    }

    private static function sanitizeXmlText(string $text): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? '';
    }

    private static function xmlEscape(string $text): string
    {
        return htmlspecialchars(self::sanitizeXmlText($text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
