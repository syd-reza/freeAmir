<?php

namespace App\Services\Export;

use RuntimeException;
use ZipArchive;

/**
 * Builds a minimal Excel 2007+ workbook without an external spreadsheet package.
 *
 * All existing report exports already produce CSV, so the same data can be
 * converted into a styled XLSX workbook in one place instead of duplicating
 * each report query.
 */
class XlsxExporter
{
    public function fromCsv(string $csv, string $sheetName = 'Report', array $numericColumns = []): string
    {
        $handle = fopen('php://temp', 'w+');
        if ($handle === false) {
            throw new RuntimeException(__('A temporary export file could not be created.'));
        }

        fwrite($handle, $this->stripBom($csv));
        rewind($handle);

        $headers = [];
        $rows = [];
        $isHeader = true;

        while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($isHeader) {
                $headers = array_map(fn ($value) => (string) $value, $values);
                $isHeader = false;

                continue;
            }

            $rows[] = array_map(fn ($value) => $value, $values);
        }

        fclose($handle);

        return $this->fromArray($sheetName, $headers, $rows, $numericColumns);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     * @param  array<int, int>  $numericColumns  Zero-based column indexes that must stay numeric.
     */
    public function fromArray(string $sheetName, array $headers, iterable $rows, array $numericColumns = []): string
    {
        $normalizedRows = [];
        foreach ($rows as $row) {
            $normalizedRows[] = array_values($row);
        }

        return $this->build(
            $this->safeSheetName($sheetName),
            array_values($headers),
            $normalizedRows,
            array_flip($numericColumns),
        );
    }

    private function build(string $sheetName, array $headers, array $rows, array $numericColumns): string
    {
        $columnCount = max(1, count($headers));
        foreach ($rows as $row) {
            $columnCount = max($columnCount, count($row));
        }

        $lastColumn = $this->columnLetter($columnCount - 1);
        $lastRow = max(1, count($rows) + 1);

        $sheetRows = [$this->rowXml(1, $headers, true, $numericColumns, $columnCount)];
        foreach ($rows as $index => $row) {
            $sheetRows[] = $this->rowXml($index + 2, $row, false, $numericColumns, $columnCount);
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$lastColumn.$lastRow.'"/>'
            .'<sheetViews><sheetView rightToLeft="1" workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<cols>'.$this->columnsXml($headers, $rows, $columnCount).'</cols>'
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            .'<autoFilter ref="A1:'.$lastColumn.$lastRow.'"/>'
            .'</worksheet>';

        $temporaryPath = tempnam(sys_get_temp_dir(), 'freeamir-xlsx-');
        if ($temporaryPath === false) {
            throw new RuntimeException(__('A temporary export file could not be created.'));
        }

        $zip = new ZipArchive;
        if ($zip->open($temporaryPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException(__('The Excel export could not be created.'));
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->packageRelationshipsXml());
        $zip->addFromString('docProps/app.xml', $this->appPropertiesXml());
        $zip->addFromString('docProps/core.xml', $this->corePropertiesXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationshipsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $content = file_get_contents($temporaryPath);
        unlink($temporaryPath);

        if ($content === false) {
            throw new RuntimeException(__('The Excel export could not be read.'));
        }

        return $content;
    }

    private function rowXml(int $number, array $values, bool $header, array $numericColumns, int $columnCount): string
    {
        $cells = '';

        for ($index = 0; $index < $columnCount; $index++) {
            $value = $values[$index] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $reference = $this->columnLetter($index).$number;
            $numeric = ! $header && (isset($numericColumns[$index]) || $this->isNumericValue($value));

            if ($numeric) {
                $cells .= '<c r="'.$reference.'" s="2"><v>'.$this->numberText($value).'</v></c>';
            } else {
                $cells .= '<c r="'.$reference.'" s="'.($header ? 3 : 1).'" t="inlineStr"><is><t xml:space="preserve">'
                    .$this->xml((string) $value).'</t></is></c>';
            }
        }

        return '<row r="'.$number.'">'.$cells.'</row>';
    }

    private function columnsXml(array $headers, array $rows, int $columnCount): string
    {
        $widths = [];

        foreach ($headers as $index => $header) {
            $widths[$index] = $this->displayLength($header);
        }

        foreach ($rows as $row) {
            foreach ($row as $index => $value) {
                $widths[$index] = max($widths[$index] ?? 0, $this->displayLength($value));
            }
        }

        $columns = '';
        for ($index = 0; $index < $columnCount; $index++) {
            $width = min(50, max(10, ($widths[$index] ?? 10) + 2));
            $columns .= '<col min="'.($index + 1).'" max="'.($index + 1).'" width="'.$width.'" customWidth="1"/>';
        }

        return $columns;
    }

    private function displayLength(mixed $value): int
    {
        if ($value === null) {
            return 0;
        }

        return mb_strlen((string) $value);
    }

    private function isNumericValue(mixed $value): bool
    {
        if (is_int($value) || is_float($value)) {
            return true;
        }

        if (! is_string($value)) {
            return false;
        }

        $value = trim($value);
        if ($value === '') {
            return false;
        }

        // Keep account/product codes with leading zeros as text.
        if (preg_match('/^-?0\d/', $value) === 1) {
            return false;
        }

        return preg_match('/^-?\d+(\.\d+)?$/', $value) === 1;
    }

    private function numberText(mixed $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 10, '.', ''), '0'), '.');
        }

        return trim((string) $value);
    }

    private function columnLetter(int $index): string
    {
        $index++;
        $letters = '';

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $index = intdiv($index - 1, 26);
        }

        return $letters;
    }

    private function stripBom(string $content): string
    {
        return str_starts_with($content, "\xEF\xBB\xBF") ? substr($content, 3) : $content;
    }

    private function safeSheetName(string $name): string
    {
        $name = trim(preg_replace('/[\\\\\\/?*\[\]:]/u', ' ', $name) ?? '');
        $name = mb_substr($name === '' ? __('Report') : $name, 0, 31);

        return $name;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/><Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/></Types>';
    }

    private function packageRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/></Relationships>';
    }

    private function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews><sheets><sheet name="'.$this->xml($sheetName).'" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><name val="Tahoma"/><sz val="11"/></font><font><name val="Tahoma"/><sz val="11"/><b/><color rgb="FFFFFFFF"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1F2937"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf><xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function appPropertiesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>FreeAmir</Application></Properties>';
    }

    private function corePropertiesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:creator>FreeAmir</dc:creator><dcterms:created xsi:type="dcterms:W3CDTF">'.now()->toIso8601String().'</dcterms:created></cp:coreProperties>';
    }
}
