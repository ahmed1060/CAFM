<?php

namespace App\Exports;

/**
 * Memory-safe multi-sheet XLSX writer: each sheet streams rows to its own temp file, then zips OOXML parts.
 */
class MultiSheetStreamingXlsxWriter
{
    /** Excel's hard row limit per worksheet; rows past it continue on "<name> (2)", "(3)", ... */
    public const MAX_ROWS_PER_SHEET = 1048576;

    private string $tempDir = '';

    /** @var list<array{name: string, baseName: string, headers: array<int, mixed>, part: int, path: string, rowNumber: int, maxCol: int}> */
    private array $sheets = [];

    private int $activeSheetIndex = -1;

    /** @var resource|null */
    private $activeHandle = null;

    /** @var resource|null */
    private $out = null;

    /**
     * @var array{name: string, offset: int, crc: \HashContext, comp: int, uncomp: int, deflate: \DeflateContext}|null
     */
    private ?array $openEntry = null;

    /** @var list<array{name: string, crc: int, comp: int, uncomp: int, offset: int, method: int, flag: int}> */
    private array $central = [];

    private int $offset = 0;

    private int $pendingFlush = 0;

    private int $dosTime = 0;

    private int $dosDate = 0;

    private bool $closed = false;

    /**
     * @param  resource  $handle
     */
    public function bindOutput($handle): void
    {
        if (! is_resource($handle)) {
            throw new \InvalidArgumentException('Export output must be a stream resource.');
        }

        $this->out = $handle;
    }

    /**
     * @param  array<int, mixed>  $headers
     */
    public function addSheet(string $name, array $headers = [], int $part = 1): void
    {
        if ($this->closed) {
            throw new \RuntimeException('Cannot add sheets to a closed XLSX writer.');
        }

        $this->closeActiveSheet();

        $sheetIndex = count($this->sheets) + 1;
        $maxCol = count($headers);
        $suffix = $part > 1 ? ' (' . $part . ')' : '';
        $this->sheets[] = [
            'name' => mb_substr($this->sanitizeSheetName($name), 0, 31 - mb_strlen($suffix)) . $suffix,
            'baseName' => $name,
            'headers' => $headers,
            'part' => $part,
            'path' => '',
            'rowNumber' => 0,
            'maxCol' => $maxCol,
        ];
        $this->activeSheetIndex = count($this->sheets) - 1;

        if ($this->out !== null) {
            $this->activeHandle = null;
            $this->startStreamEntry('xl/worksheets/sheet' . $sheetIndex . '.xml');
            $this->writeStreamData(StreamingXlsxXml::worksheetOpenTag());
        } else {
            $path = $this->ensureTempDir() . DIRECTORY_SEPARATOR . 'sheet' . $sheetIndex . '.xml';
            $handle = fopen($path, 'wb');
            if ($handle === false) {
                throw new \RuntimeException('Unable to open temporary sheet file for XLSX export.');
            }

            fwrite($handle, StreamingXlsxXml::worksheetOpenTag());
            $this->sheets[$this->activeSheetIndex]['path'] = $path;
            $this->activeHandle = $handle;
        }

        if ($headers !== []) {
            $this->addRow($headers);
        }
    }

    /**
     * @param  array<int, mixed>  $values
     */
    public function addRow(array $values): void
    {
        if ($this->closed || $this->activeSheetIndex < 0 || ($this->out === null && $this->activeHandle === null)) {
            throw new \RuntimeException('No active sheet. Call addSheet() first.');
        }

        if ($this->sheets[$this->activeSheetIndex]['rowNumber'] >= self::MAX_ROWS_PER_SHEET) {
            $full = $this->sheets[$this->activeSheetIndex];
            $this->addSheet($full['baseName'], $full['headers'], $full['part'] + 1);
        }

        $this->sheets[$this->activeSheetIndex]['rowNumber']++;
        $rowNumber = $this->sheets[$this->activeSheetIndex]['rowNumber'];
        $this->sheets[$this->activeSheetIndex]['maxCol'] = max(
            $this->sheets[$this->activeSheetIndex]['maxCol'],
            count($values)
        );

        $xml = StreamingXlsxXml::rowXml($rowNumber, $values);
        if ($this->out !== null) {
            $this->writeStreamData($xml);
        } else {
            fwrite($this->activeHandle, $xml);
        }
    }

    public function finishOutput(): void
    {
        if ($this->out === null) {
            throw new \RuntimeException('No output stream is bound.');
        }

        if ($this->closed) {
            return;
        }

        $this->closeActiveSheet();
        $this->closed = true;

        if ($this->sheets === []) {
            throw new \RuntimeException('Cannot save XLSX with no worksheets.');
        }

        $worksheetParts = [];
        foreach ($this->sheets as $index => $sheet) {
            unset($sheet);
            $worksheetParts[] = '/xl/worksheets/sheet' . ($index + 1) . '.xml';
        }

        $sheetNames = array_map(static fn (array $sheet) => $sheet['name'], $this->sheets);

        $this->writeCompleteEntry('[Content_Types].xml', StreamingXlsxXml::contentTypesXml($worksheetParts));
        $this->writeCompleteEntry('_rels/.rels', StreamingXlsxXml::rootRelsXml());
        $this->writeCompleteEntry('docProps/core.xml', StreamingXlsxXml::docPropsCoreXml());
        $this->writeCompleteEntry('docProps/app.xml', StreamingXlsxXml::docPropsAppXml($sheetNames));
        $this->writeCompleteEntry('xl/workbook.xml', $this->workbookXml());
        $this->writeCompleteEntry('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $this->writeCompleteEntry('xl/styles.xml', StreamingXlsxXml::stylesXml());
        $this->writeCentralDirectory();
        $this->flushOutput();
    }

    public function closeAndSave(string $destinationPath): string
    {
        if ($this->closed) {
            return $destinationPath;
        }

        $this->closeActiveSheet();
        $this->closed = true;

        if ($this->sheets === []) {
            throw new \RuntimeException('Cannot save XLSX with no worksheets.');
        }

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

        $worksheetParts = [];
        foreach ($this->sheets as $index => $sheet) {
            $worksheetParts[] = '/xl/worksheets/sheet' . ($index + 1) . '.xml';
        }

        $sheetNames = array_map(static fn (array $sheet) => $sheet['name'], $this->sheets);

        $zip->addFromString('[Content_Types].xml', StreamingXlsxXml::contentTypesXml($worksheetParts));
        $zip->addFromString('_rels/.rels', StreamingXlsxXml::rootRelsXml());
        $zip->addFromString('docProps/core.xml', StreamingXlsxXml::docPropsCoreXml());
        $zip->addFromString('docProps/app.xml', StreamingXlsxXml::docPropsAppXml($sheetNames));
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', StreamingXlsxXml::stylesXml());

        foreach ($this->sheets as $index => $sheet) {
            $this->addWorksheetEntry($zip, $sheet['path'], 'xl/worksheets/sheet' . ($index + 1) . '.xml');
        }

        if (! $zip->close()) {
            $this->cleanup();

            throw new \RuntimeException('Unable to finalize XLSX zip archive.');
        }

        $this->assertWorksheetPartsInArchive($destinationPath, count($this->sheets));
        $this->cleanup();

        return $destinationPath;
    }

    private function closeActiveSheet(): void
    {
        if ($this->out !== null && $this->openEntry !== null) {
            $this->writeStreamData(StreamingXlsxXml::worksheetCloseTag());
            $this->finishStreamEntry();

            return;
        }

        if ($this->activeHandle !== null) {
            fwrite($this->activeHandle, StreamingXlsxXml::worksheetCloseTag());
            fclose($this->activeHandle);
            $this->activeHandle = null;
        }
    }

    private function ensureTempDir(): string
    {
        if ($this->tempDir === '') {
            $this->tempDir = storage_path('app/temp/xlsx_ms_' . uniqid('', true));
            if (! is_dir($this->tempDir)) {
                mkdir($this->tempDir, 0755, true);
            }
        }

        return $this->tempDir;
    }

    private function bootDosTime(): void
    {
        if ($this->dosTime !== 0 || $this->dosDate !== 0) {
            return;
        }

        $now = time();
        $this->dosTime = ((int) date('H', $now) << 11) | ((int) date('i', $now) << 5) | intdiv((int) date('s', $now), 2);
        $this->dosDate = (((int) date('Y', $now) - 1980) << 9) | ((int) date('n', $now) << 5) | (int) date('j', $now);
    }

    private function startStreamEntry(string $name): void
    {
        $this->bootDosTime();
        $deflate = deflate_init(ZLIB_ENCODING_RAW, ['level' => 6]);
        if ($deflate === false) {
            throw new \RuntimeException('Unable to start XLSX compression.');
        }

        $this->openEntry = [
            'name' => $name,
            'offset' => $this->offset,
            'crc' => hash_init('crc32b'),
            'comp' => 0,
            'uncomp' => 0,
            'deflate' => $deflate,
        ];

        $this->emit(pack(
            'VvvvvvVVVvv',
            0x04034b50,
            20,
            0x0008,
            8,
            $this->dosTime,
            $this->dosDate,
            0,
            0,
            0,
            strlen($name),
            0
        ) . $name);
    }

    private function writeStreamData(string $data): void
    {
        if ($data === '' || $this->openEntry === null) {
            return;
        }

        hash_update($this->openEntry['crc'], $data);
        $this->openEntry['uncomp'] += strlen($data);

        $compressed = deflate_add($this->openEntry['deflate'], $data, ZLIB_NO_FLUSH);
        if ($compressed === false) {
            throw new \RuntimeException('Unable to compress XLSX worksheet.');
        }

        if ($compressed !== '') {
            $this->openEntry['comp'] += strlen($compressed);
            $this->emit($compressed);
        }
    }

    private function finishStreamEntry(): void
    {
        if ($this->openEntry === null) {
            return;
        }

        $tail = deflate_add($this->openEntry['deflate'], '', ZLIB_FINISH);
        if ($tail === false) {
            throw new \RuntimeException('Unable to finish XLSX compression.');
        }

        if ($tail !== '') {
            $this->openEntry['comp'] += strlen($tail);
            $this->emit($tail);
        }

        $crc = $this->unsignedCrc(hexdec(hash_final($this->openEntry['crc'])));
        $this->emit(pack('VVVV', 0x08074b50, $crc, $this->openEntry['comp'], $this->openEntry['uncomp']));
        $this->central[] = [
            'name' => $this->openEntry['name'],
            'crc' => $crc,
            'comp' => $this->openEntry['comp'],
            'uncomp' => $this->openEntry['uncomp'],
            'offset' => $this->openEntry['offset'],
            'method' => 8,
            'flag' => 0x0008,
        ];
        $this->openEntry = null;
        $this->flushOutput();
    }

    private function writeCompleteEntry(string $name, string $data): void
    {
        $this->bootDosTime();
        $compressed = gzdeflate($data, 6);
        if ($compressed === false) {
            throw new \RuntimeException('Unable to compress XLSX part: ' . $name);
        }

        $crc = $this->unsignedCrc(crc32($data));
        $offset = $this->offset;
        $this->emit(pack(
            'VvvvvvVVVvv',
            0x04034b50,
            20,
            0,
            8,
            $this->dosTime,
            $this->dosDate,
            $crc,
            strlen($compressed),
            strlen($data),
            strlen($name),
            0
        ) . $name . $compressed);

        $this->central[] = [
            'name' => $name,
            'crc' => $crc,
            'comp' => strlen($compressed),
            'uncomp' => strlen($data),
            'offset' => $offset,
            'method' => 8,
            'flag' => 0,
        ];
    }

    private function writeCentralDirectory(): void
    {
        $this->bootDosTime();
        $cdOffset = $this->offset;
        $cd = '';

        foreach ($this->central as $entry) {
            $name = $entry['name'];
            $cd .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                $entry['flag'],
                $entry['method'],
                $this->dosTime,
                $this->dosDate,
                $entry['crc'],
                $entry['comp'],
                $entry['uncomp'],
                strlen($name),
                0,
                0,
                0,
                0,
                0,
                $entry['offset']
            ) . $name;
        }

        $this->emit($cd);
        $count = count($this->central);
        $this->emit(pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count,
            $count,
            strlen($cd),
            $cdOffset,
            0
        ));
    }

    private function emit(string $bytes): void
    {
        if ($bytes === '' || $this->out === null) {
            return;
        }

        $length = strlen($bytes);
        $written = 0;
        while ($written < $length) {
            $chunk = fwrite($this->out, substr($bytes, $written));
            if ($chunk === false || $chunk === 0) {
                throw new \RuntimeException('Unable to write XLSX stream.');
            }
            $written += $chunk;
        }

        $this->offset += $length;
        $this->pendingFlush += $length;
        if ($this->pendingFlush >= 65536) {
            $this->flushOutput();
        }
    }

    private function flushOutput(): void
    {
        if ($this->out !== null) {
            fflush($this->out);
        }
        flush();
        $this->pendingFlush = 0;
    }

    private function unsignedCrc(int|float $crc): int
    {
        $crc = (int) $crc;

        return $crc < 0 ? $crc + 4294967296 : $crc;
    }

    private function sanitizeSheetName(string $name): string
    {
        $name = preg_replace('/[\\\\\\/*?:\\[\\]]/', ' ', $name) ?? $name;
        $name = trim($name);

        return mb_substr($name !== '' ? $name : 'Sheet', 0, 31);
    }

    private function workbookXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView activeTab="0"/></bookViews>'
            . '<sheets>';

        foreach ($this->sheets as $index => $sheet) {
            $xml .= '<sheet name="' . StreamingXlsxXml::escapeAttribute($sheet['name']) . '" sheetId="' . ($index + 1) . '" r:id="rId' . ($index + 1) . '"/>';
        }

        return $xml . '</sheets></workbook>';
    }

    private function workbookRelsXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        foreach ($this->sheets as $index => $sheet) {
            unset($sheet);
            $xml .= '<Relationship Id="rId' . ($index + 1) . '" '
                . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" '
                . 'Target="worksheets/sheet' . ($index + 1) . '.xml"/>';
        }

        $stylesId = count($this->sheets) + 1;
        $xml .= '<Relationship Id="rId' . $stylesId . '" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" '
            . 'Target="styles.xml"/>';

        return $xml . '</Relationships>';
    }

    private function addWorksheetEntry(\ZipArchive $zip, string $path, string $entryName): void
    {
        if (! is_file($path)) {
            throw new \RuntimeException('Temporary worksheet file is missing for XLSX export.');
        }

        $realPath = realpath($path);
        if ($realPath === false) {
            throw new \RuntimeException('Temporary worksheet file is missing for XLSX export.');
        }

        $size = filesize($realPath);
        if ($size === false || $size === 0) {
            throw new \RuntimeException('Temporary worksheet file is empty for XLSX export.');
        }

        // addFile keeps memory flat for large sheets; file must exist until $zip->close().
        if (! $zip->addFile($realPath, $entryName)) {
            throw new \RuntimeException('Unable to add worksheet to XLSX archive: ' . $entryName);
        }

        if (method_exists($zip, 'setCompressionName')) {
            $zip->setCompressionName($entryName, \ZipArchive::CM_DEFLATE);
        }
    }

    private function assertWorksheetPartsInArchive(string $destinationPath, int $expectedCount): void
    {
        // Full ZIP/OOXML integrity (including </worksheet> tails) lives in StreamingXlsxXml.
        StreamingXlsxXml::assertValidXlsxFile($destinationPath);

        $zip = new \ZipArchive();
        if ($zip->open($destinationPath) !== true) {
            throw new \RuntimeException('Unable to verify generated XLSX archive.');
        }

        $worksheetCount = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && str_starts_with($name, 'xl/worksheets/sheet') && str_ends_with($name, '.xml')) {
                $worksheetCount++;
            }
        }

        $zip->close();

        if ($worksheetCount !== $expectedCount) {
            throw new \RuntimeException(
                'Generated XLSX is incomplete: expected ' . $expectedCount . ' worksheets, found ' . $worksheetCount . '.'
            );
        }
    }

    private function cleanup(): void
    {
        foreach ($this->sheets as $sheet) {
            if (is_file($sheet['path'])) {
                @unlink($sheet['path']);
            }
        }
        if ($this->tempDir !== '' && is_dir($this->tempDir)) {
            @rmdir($this->tempDir);
        }
    }
}
