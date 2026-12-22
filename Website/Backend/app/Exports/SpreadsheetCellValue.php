<?php

namespace App\Exports;

use DateTimeInterface;

/**
 * Normalizes values for PhpSpreadsheet so .xlsx shared strings stay valid XML (Excel repair dialog otherwise),
 * and keeps user text from being read as a formula (SEC-13).
 */
final class SpreadsheetCellValue
{
    /**
     * @return string|int|float
     */
    public static function forExport(mixed $value): string|int|float
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            if (is_nan($value) || is_infinite($value)) {
                return '';
            }

            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return self::sanitizeString($value->format('Y-m-d H:i:s'));
        }

        if (is_string($value)) {
            return self::sanitizeString($value);
        }

        if (is_object($value) && method_exists($value, '__toString')) {
            return self::sanitizeString((string) $value);
        }

        return self::sanitizeString((string) $value);
    }

    private static function sanitizeString(string $s): string
    {
        if ($s === '') {
            return '';
        }

        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s) ?? $s;

        // Remove C0 controls except TAB, LF, CR (invalid in XML 1.0 / break Excel OOXML).
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';

        if (function_exists('mb_scrub')) {
            $s = mb_scrub($s, 'UTF-8');
        } elseif (! mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
        }

        // Remove noncharacters / lone surrogates that some Excel builds reject.
        $s = preg_replace('/[\x{FFFE}\x{FFFF}\x{FDD0}-\x{FDEF}]/u', '', $s) ?? '';

        return self::neutralizeFormula($s);
    }

    /**
     * SEC-13: text a user typed must never run as a formula when the file is opened.
     * Text that starts with = + - @ (or a tab or carriage return) gets a leading '.
     * Plain numbers such as "-12.50" stay as they are.
     */
    private static function neutralizeFormula(string $s): string
    {
        if ($s === '' || is_numeric($s) || ! in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return $s;
        }

        return "'".$s;
    }
}
