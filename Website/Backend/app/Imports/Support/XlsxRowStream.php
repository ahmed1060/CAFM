<?php

namespace App\Imports\Support;

use PhpOffice\PhpSpreadsheet\Shared\StringHelper;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Reads the rows of one sheet of an .xlsx file one at a time, without building the workbook.
 *
 * PhpSpreadsheet parses a whole sheet's XML at once, so a 47 MB sheet takes about 2 GB, most of it
 * outside PHP's own memory count. This reads the sheet with XMLReader instead and keeps only the
 * shared strings table and the current row. Cell values come out as PhpSpreadsheet gives them with
 * setReadDataOnly(true): text as text, numbers as int or float, true/false as booleans, rich text
 * as its plain text. A formula cell gives its last saved value, not the formula.
 */
class XlsxRowStream
{
    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /** @var array<string, string> sheet name => path of its XML in the zip */
    private array $sheets = [];

    private ?string $sharedStringsPath = null;

    /** @var list<string>|null */
    private ?array $sharedStrings = null;

    public function __construct(private string $filePath)
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Not an .xlsx file.');
        }

        try {
            $workbookPath = $this->officeDocumentPath($zip);
            $base = dirname($workbookPath) === '.' ? '' : dirname($workbookPath) . '/';
            $rels = $this->relationships($zip, $base . '_rels/' . basename($workbookPath) . '.rels', $base);

            foreach ($rels as $rel) {
                if (str_ends_with($rel['type'], '/sharedStrings')) {
                    $this->sharedStringsPath = $rel['target'];
                }
            }

            $workbook = $zip->getFromName($workbookPath);
            if ($workbook === false) {
                throw new RuntimeException('The workbook has no sheet list.');
            }
            $xml = simplexml_load_string($workbook);
            if ($xml === false) {
                throw new RuntimeException('The sheet list cannot be read.');
            }
            $xml->registerXPathNamespace('m', self::MAIN_NS);
            foreach ($xml->xpath('//m:sheets/m:sheet') ?: [] as $sheet) {
                $id = (string) ($sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'] ?? '');
                if (isset($rels[$id])) {
                    $this->sheets[(string) $sheet['name']] = $rels[$id]['target'];
                }
            }
        } finally {
            $zip->close();
        }

        if ($this->sheets === []) {
            throw new RuntimeException('The workbook has no sheets.');
        }
    }

    /** @return list<string> */
    public function sheetNames(): array
    {
        return array_keys($this->sheets);
    }

    /**
     * The sheet's rows from the first one up to $lastRow, each as column letter => value. Cells
     * with no value are left out, and so are rows with none. $columns, when given, keeps only those
     * column letters.
     *
     * @param  array<string, mixed>|null  $columns  column letter => anything
     * @return \Generator<int, array<string, string|int|float|bool>>
     */
    public function rows(string $sheetName, ?int $lastRow = null, ?array $columns = null): \Generator
    {
        if (! isset($this->sheets[$sheetName])) {
            throw new RuntimeException('No sheet named "' . $sheetName . '".');
        }
        $strings = $this->sharedStrings();

        $reader = new XMLReader();
        if (! $reader->open('zip://' . $this->filePath . '#' . $this->sheets[$sheetName], null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('The sheet cannot be opened.');
        }

        try {
            $rowNumber = 0;
            while ($reader->read()) {
                if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                    continue;
                }
                $rowNumber = (int) ($reader->getAttribute('r') ?? 0) ?: $rowNumber + 1;
                if ($lastRow !== null && $rowNumber > $lastRow) {
                    break;
                }
                if ($reader->isEmptyElement) {
                    continue;
                }

                $cells = [];
                $columnNumber = 0;
                $rowDepth = $reader->depth;
                while ($reader->read() && ! ($reader->nodeType === XMLReader::END_ELEMENT && $reader->depth === $rowDepth)) {
                    if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'c') {
                        continue;
                    }
                    $ref = (string) $reader->getAttribute('r');
                    $letters = $ref !== '' ? rtrim($ref, '0123456789') : '';
                    $columnNumber = $letters !== '' ? self::columnNumber($letters) : $columnNumber + 1;
                    $letters = $letters !== '' ? $letters : self::columnLetters($columnNumber);
                    $value = $this->cell($reader, $strings);
                    if ($value === null || $value === '' || ($columns !== null && ! isset($columns[$letters]))) {
                        continue;
                    }
                    $cells[$letters] = $value;
                }
                if ($cells !== []) {
                    yield $rowNumber => $cells;
                }
            }
        } finally {
            $reader->close();
        }
    }

    /**
     * One <c> element's value; the reader is left on the cell's end.
     *
     * @param  list<string>  $strings
     */
    private function cell(XMLReader $reader, array $strings): string|int|float|bool|null
    {
        $type = (string) $reader->getAttribute('t');
        if ($reader->isEmptyElement) {
            return null;
        }

        $v = null;
        $inline = null;
        $depth = $reader->depth;
        while ($reader->read() && ! ($reader->nodeType === XMLReader::END_ELEMENT && $reader->depth === $depth)) {
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }
            if ($reader->localName === 'v') {
                $v = $reader->readString();
            } elseif ($reader->localName === 'is') {
                $inline = $this->stringItem($reader);
            }
        }

        return match ($type) {
            's' => $v === null || $v === '' ? '' : ($strings[(int) $v] ?? ''),
            'inlineStr' => $inline ?? ($v === null ? null : StringHelper::controlCharacterOOXML2PHP($v)),
            'b' => $v === null ? null : ($v === '0' ? false : ($v === '1' ? true : (bool) $v)),
            'str', 'e' => $v,
            default => $v !== null && is_numeric($v) ? $v + 0 : $v,
        };
    }

    /**
     * The plain text of an <si> or <is> element: its own <t>, else its runs' <t> in order.
     * Phonetic runs (<rPh>) are left out, as PhpSpreadsheet does. The reader is left on its end.
     */
    private function stringItem(XMLReader $reader): string
    {
        if ($reader->isEmptyElement) {
            return '';
        }
        $depth = $reader->depth;
        $own = null;
        $runs = '';
        $phonetic = null;
        while ($reader->read() && ! ($reader->nodeType === XMLReader::END_ELEMENT && $reader->depth === $depth)) {
            if ($phonetic !== null) {
                if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->depth === $phonetic) {
                    $phonetic = null;
                }

                continue;
            }
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }
            if ($reader->localName === 'rPh' || $reader->localName === 'phoneticPr') {
                $phonetic = $reader->isEmptyElement ? null : $reader->depth;

                continue;
            }
            if ($reader->localName === 't') {
                $text = $reader->readString();
                if ($reader->depth === $depth + 1) {
                    $own = ($own ?? '') . $text;
                } else {
                    $runs .= $text;
                }
            }
        }

        return StringHelper::controlCharacterOOXML2PHP($own ?? $runs);
    }

    /** @return list<string> */
    private function sharedStrings(): array
    {
        if ($this->sharedStrings !== null) {
            return $this->sharedStrings;
        }
        $this->sharedStrings = [];
        if ($this->sharedStringsPath === null) {
            return $this->sharedStrings;
        }

        $reader = new XMLReader();
        if (! $reader->open('zip://' . $this->filePath . '#' . $this->sharedStringsPath, null, LIBXML_NONET | LIBXML_COMPACT)) {
            return $this->sharedStrings;
        }

        try {
            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                    $this->sharedStrings[] = $this->stringItem($reader);
                }
            }
        } finally {
            $reader->close();
        }

        return $this->sharedStrings;
    }

    private function officeDocumentPath(ZipArchive $zip): string
    {
        foreach ($this->relationships($zip, '_rels/.rels', '') as $rel) {
            if (str_ends_with($rel['type'], '/officeDocument')) {
                return $rel['target'];
            }
        }

        return 'xl/workbook.xml';
    }

    /**
     * @return array<string, array{type: string, target: string}> relationship id => type and full path
     */
    private function relationships(ZipArchive $zip, string $path, string $base): array
    {
        $content = $zip->getFromName($path);
        if ($content === false) {
            return [];
        }
        $xml = simplexml_load_string($content);
        if ($xml === false) {
            return [];
        }

        $rels = [];
        foreach ($xml->children() as $rel) {
            $target = (string) $rel['Target'];
            $target = str_starts_with($target, '/') ? ltrim($target, '/') : self::normalise($base . $target);
            $rels[(string) $rel['Id']] = ['type' => (string) $rel['Type'], 'target' => $target];
        }

        return $rels;
    }

    private static function normalise(string $path): string
    {
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '.' && $part !== '') {
                $parts[] = $part;
            }
        }

        return implode('/', $parts);
    }

    public static function columnNumber(string $letters): int
    {
        $number = 0;
        foreach (str_split(strtoupper($letters)) as $char) {
            $number = $number * 26 + (ord($char) - 64);
        }

        return $number;
    }

    public static function columnLetters(int $number): string
    {
        $letters = '';
        while ($number > 0) {
            $mod = ($number - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $number = intdiv($number - 1, 26);
        }

        return $letters;
    }
}
