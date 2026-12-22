<?php

namespace App\Exports;

/**
 * Memory-safe XLSX writer: streams rows to disk, then zips OOXML parts.
 * Uses inline strings (no sharedStrings table) so rows never accumulate in RAM.
 */
class StreamingXlsxWriter
{
    private string $tempDir;

    private string $sheetPath;

    /** @var resource */
    private $sheetHandle;

    private int $rowNumber = 0;

    private int $maxCol = 0;

    private bool $closed = false;

    public function __construct(private string $sheetTitle = 'Sheet1')
    {
        $this->tempDir = storage_path('app/temp/xlsx_' . uniqid('', true));
        if (! is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }

        $this->sheetPath = $this->tempDir . DIRECTORY_SEPARATOR . 'sheet1.xml';
        $handle = fopen($this->sheetPath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open temporary sheet file for XLSX export.');
        }

        $this->sheetHandle = $handle;
        fwrite($this->sheetHandle, StreamingXlsxXml::worksheetOpenTag());
    }

    /**
     * @param  array<int, mixed>  $values
     */
    public function addRow(array $values): void
    {
        if ($this->closed) {
            throw new \RuntimeException('Cannot write to a closed XLSX writer.');
        }

        $this->rowNumber++;
        $this->maxCol = max($this->maxCol, count($values));
        fwrite($this->sheetHandle, StreamingXlsxXml::rowXml($this->rowNumber, $values));
    }

    public function closeAndSave(string $destinationPath): string
    {
        if ($this->closed) {
            return $destinationPath;
        }

        fwrite($this->sheetHandle, StreamingXlsxXml::worksheetCloseTag());
        fclose($this->sheetHandle);
        $this->closed = true;

        $dir = dirname($destinationPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (is_file($destinationPath)) {
            @unlink($destinationPath);
        }

        $zip = new \ZipArchive();
        if ($zip->open($destinationPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            $this->cleanup();

            throw new \RuntimeException('Unable to create XLSX zip archive.');
        }

        $sheetName = mb_substr(trim($this->sheetTitle) !== '' ? $this->sheetTitle : 'Sheet1', 0, 31);

        $zip->addFromString('[Content_Types].xml', StreamingXlsxXml::contentTypesXml(['/xl/worksheets/sheet1.xml']));
        $zip->addFromString('_rels/.rels', StreamingXlsxXml::rootRelsXml());
        $zip->addFromString('docProps/core.xml', StreamingXlsxXml::docPropsCoreXml());
        $zip->addFromString('docProps/app.xml', StreamingXlsxXml::docPropsAppXml([$sheetName]));
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', StreamingXlsxXml::stylesXml());

        $realPath = realpath($this->sheetPath);
        if ($realPath === false || ! is_file($realPath)) {
            $zip->close();
            $this->cleanup();

            throw new \RuntimeException('Temporary worksheet file is missing for XLSX export.');
        }

        if (! $zip->addFile($realPath, 'xl/worksheets/sheet1.xml')) {
            $zip->close();
            $this->cleanup();

            throw new \RuntimeException('Unable to add worksheet to XLSX archive.');
        }

        if (! $zip->close()) {
            $this->cleanup();

            throw new \RuntimeException('Unable to finalize XLSX zip archive.');
        }

        $this->cleanup();
        StreamingXlsxXml::assertValidXlsxFile($destinationPath);

        return $destinationPath;
    }

    private function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView activeTab="0"/></bookViews>'
            . '<sheets><sheet name="' . StreamingXlsxXml::escapeAttribute($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function cleanup(): void
    {
        if (is_file($this->sheetPath)) {
            @unlink($this->sheetPath);
        }
        if (is_dir($this->tempDir)) {
            @rmdir($this->tempDir);
        }
    }
}
