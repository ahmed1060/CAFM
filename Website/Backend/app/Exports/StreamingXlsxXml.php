<?php

namespace App\Exports;

/**
 * Shared OOXML helpers for streaming XLSX writers.
 */
final class StreamingXlsxXml
{
    public static function worksheetOpenTag(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<sheetData>';
    }

    public static function worksheetCloseTag(): string
    {
        return '</sheetData></worksheet>';
    }

    public static function dimensionRef(int $maxRow, int $maxCol): string
    {
        if ($maxRow < 1 || $maxCol < 1) {
            return 'A1';
        }

        return 'A1:' . self::columnLetter($maxCol) . $maxRow;
    }

    /**
     * @param  array<int, mixed>  $values
     */
    public static function rowXml(int $rowNumber, array $values): string
    {
        $xml = '<row r="' . $rowNumber . '">';
        $col = 1;
        foreach ($values as $value) {
            $xml .= self::cellXml($col, $rowNumber, $value);
            $col++;
        }

        return $xml . '</row>';
    }

    public static function cellXml(int $col, int $row, mixed $value): string
    {
        $ref = self::columnLetter($col) . $row;
        $value = SpreadsheetCellValue::forExport($value);

        if ($value === '' || $value === null) {
            return '<c r="' . $ref . '"/>';
        }

        if (is_int($value) || is_float($value)) {
            return '<c r="' . $ref . '"><v>' . $value . '</v></c>';
        }

        $text = self::escapeText((string) $value);

        return '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . $text . '</t></is></c>';
    }

    public static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26);
        }

        return $letter;
    }

    public static function escapeText(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public static function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public static function stylesXml(): string
    {
        // Excel rejects workbooks whose stylesheet has a single fill or an empty xf.
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    public static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '</Relationships>';
    }

    /**
     * @param  list<string>  $worksheetPartNames  e.g. ["/xl/worksheets/sheet1.xml"]
     */
    public static function contentTypesXml(array $worksheetPartNames): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-officedocument.core-properties+xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        foreach ($worksheetPartNames as $partName) {
            $xml .= '<Override PartName="' . self::escapeAttribute($partName) . '" '
                . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $xml . '</Types>';
    }

    public static function docPropsCoreXml(): string
    {
        $created = gmdate('Y-m-d\TH:i:s\Z');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
            . 'xmlns:dc="http://purl.org/dc/elements/1.1/" '
            . 'xmlns:dcterms="http://purl.org/dc/terms/" '
            . 'xmlns:dcmitype="http://purl.org/dc/dcmitype/" '
            . 'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:creator>Tameer</dc:creator>'
            . '<cp:lastModifiedBy>Tameer</cp:lastModifiedBy>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $created . '</dcterms:created>'
            . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $created . '</dcterms:modified>'
            . '</cp:coreProperties>';
    }

    /**
     * @param  list<string>  $sheetNames
     */
    public static function docPropsAppXml(array $sheetNames): string
    {
        unset($sheetNames);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
            . '<Application>Tameer Export</Application>'
            . '</Properties>';
    }

    public static function assertValidXlsxFile(string $path): void
    {
        if (! is_file($path) || filesize($path) < 4) {
            throw new \RuntimeException('Generated export file is missing or empty.');
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to read generated export file.');
        }

        $magic = fread($handle, 2);
        fclose($handle);

        if ($magic !== 'PK') {
            throw new \RuntimeException('Generated export file is not a valid XLSX archive.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Generated export file is not a readable XLSX zip.');
        }

        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/styles.xml', 'xl/_rels/workbook.xml.rels'] as $required) {
            if ($zip->locateName($required) === false) {
                $zip->close();

                throw new \RuntimeException('Generated XLSX is missing required part: ' . $required);
            }
        }

        $sheetCount = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! is_string($name) || ! str_starts_with($name, 'xl/worksheets/sheet') || ! str_ends_with($name, '.xml')) {
                continue;
            }

            $stat = $zip->statIndex($i);
            $size = is_array($stat) ? (int) ($stat['size'] ?? 0) : 0;
            if ($size < 64) {
                $zip->close();

                throw new \RuntimeException('Generated XLSX worksheet is empty or truncated: ' . $name);
            }

            // Read only the closing bytes when possible so huge sheets do not blow memory.
            $stream = $zip->getStream($name);
            if ($stream === false) {
                $zip->close();

                throw new \RuntimeException('Unable to read generated XLSX worksheet: ' . $name);
            }

            $tail = '';
            if (@fseek($stream, max(0, $size - 512), SEEK_SET) === 0) {
                $tail = (string) stream_get_contents($stream);
            } else {
                // Stream may not seek; drain and keep only the last 512 bytes.
                $buffer = '';
                while (! feof($stream)) {
                    $chunk = fread($stream, 8192);
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    $buffer .= $chunk;
                    if (strlen($buffer) > 1024) {
                        $buffer = substr($buffer, -512);
                    }
                }
                $tail = $buffer;
            }
            fclose($stream);

            if (! str_contains($tail, '</worksheet>')) {
                $zip->close();

                throw new \RuntimeException('Generated XLSX worksheet is truncated: ' . $name);
            }

            $sheetCount++;
        }

        $zip->close();

        if ($sheetCount < 1) {
            throw new \RuntimeException('Generated XLSX has no worksheets.');
        }
    }
}
