<?php

namespace App\Support;

use App\Models\Site;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * A8: an import file is for one site. Its template carries the site in the name of its last sheet
 * ("Site 12"), which Excel and the others keep, and which is read without opening the rows.
 */
final class TemplateSite
{
    public static function mark(Spreadsheet $spreadsheet, ?int $siteId): void
    {
        if ($siteId === null) {
            return;
        }

        $name = Site::query()->findOrFail($siteId)->getTranslations('name');
        $sheet = $spreadsheet->addSheet(new Worksheet($spreadsheet, "Site {$siteId}"));
        $sheet->setCellValue('A1', implode(' | ', array_filter([$name['en'] ?? '', $name['ar'] ?? ''])));
        $sheet->setCellValue('A2', 'This file is for this site only. Please keep this sheet as it is.');
        $sheet->setCellValue('A3', 'هذا الملف خاص بهذا الموقع فقط. يرجى ترك هذه الصفحة كما هي.');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(70);
    }

    /** Refuses a file whose template was made for another site. A file with no such sheet passes: its rows are checked against the site. */
    public static function assertFor(UploadedFile $file, int $siteId, User $user): void
    {
        $madeFor = self::read($file->getRealPath());
        if ($madeFor === null || $madeFor === $siteId) {
            return;
        }

        $other = $user->can('access-site', $madeFor) ? Site::query()->find($madeFor) : null;

        throw ValidationException::withMessages(['file' => __($other ? 'messages.import.made_for_site' : 'messages.import.made_for_another_site', [
            'file_site' => $other?->name,
            'site' => Site::query()->findOrFail($siteId)->name,
        ])]);
    }

    private static function read(string $path): ?int
    {
        try {
            $names = IOFactory::createReaderForFile($path)->listWorksheetNames($path);
        } catch (\Throwable) {
            return null; // The import itself says what is wrong with the file.
        }
        foreach ($names as $name) {
            if (preg_match('/^Site (\d+)$/', $name, $match)) {
                return (int) $match[1];
            }
        }

        return null;
    }
}
