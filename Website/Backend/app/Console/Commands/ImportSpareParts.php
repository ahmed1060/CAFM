<?php

namespace App\Console\Commands;

use App\Imports\SparePartTemplateImport;
use App\Models\AssetSparePart;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SparePartStock;
use App\Models\Supplier;
use Illuminate\Console\Command;

/**
 * V7 parts file straight into the database, without the queue (for a test database on a laptop).
 * Same rules as the web import. Prints counts only, never the file's contents.
 */
class ImportSpareParts extends Command
{
    protected $signature = 'spare-parts:import {file : Path to the .xlsx file} {--site= : The site the machines are at} {--critical : Mark every row of the sheet read critical} {--sheet= : The sheet to read (default: "Spare Parts", else the first sheet of parts)} {--chunk=500}';

    protected $description = 'V7: load a spare parts file for one site (Industrial machines only).';

    public function handle(SparePartTemplateImport $import): int
    {
        $path = (string) $this->argument('file');
        $siteId = (int) $this->option('site');
        if (! is_file($path)) {
            $this->error('File not found.');

            return self::FAILURE;
        }
        if (! Site::query()->whereKey($siteId)->exists()) {
            $this->error('Give --site with the id of an existing site.');

            return self::FAILURE;
        }

        $critical = (bool) $this->option('critical');
        $wanted = SparePartTemplateImport::wantedSheet(['sheet' => $this->option('sheet')]);
        $problem = SparePartTemplateImport::sheetProblem($path, $wanted, $critical);
        if ($problem !== null) {
            $this->error($problem . ($wanted === null ? ' Give it with --sheet="…".' : ''));

            return self::FAILURE;
        }

        $sheet = SparePartTemplateImport::sheetFor($path, $wanted);
        $lastRow = $sheet['totalRows'];
        $chunk = max(50, (int) $this->option('chunk'));

        $before = $this->counts();
        $saved = 0;
        $merged = 0;
        $errors = [];
        for ($start = 2; $start <= $lastRow; $start += $chunk) {
            $result = $import->import($path, ['site_id' => $siteId, 'critical' => $critical, 'sheet' => $wanted], $start, min($start + $chunk - 1, $lastRow));
            $saved += count($result['created']);
            foreach ($result['errors'] as $error) {
                if (($error['kind'] ?? null) === 'merged') {
                    $merged += (int) $error['count'];
                } else {
                    $errors[] = $error;
                }
            }
            $this->output->write('.');
        }
        $this->newLine();
        $after = $this->counts();

        $this->table(['', 'Count'], [
            ['Sheet read', $sheet['name']],
            ['Every row marked critical', $critical ? 'yes' : 'no'],
            ['Peak memory of PHP (MB)', round(memory_get_peak_usage(true) / 1048576)],
            ['Rows in the sheet (with the header)', $lastRow],
            ['Rows saved', $saved],
            ['Rows that updated a place already on the machine (same part, assembly, group, position)', $merged],
            ['Messages (refused rows and warnings)', count($errors)],
            ['New catalog parts', $after['parts'] - $before['parts']],
            ['New places on machines', $after['places'] - $before['places']],
            ['New stock rows', $after['stocks'] - $before['stocks']],
            ['New suppliers', $after['suppliers'] - $before['suppliers']],
        ]);

        // Group messages by kind, without the cell values, so the counts can be shared.
        $this->line('Each saved row adds a place or updates one; a row that updates one replaced that place\'s quantity.');
        $kinds = collect($errors)->countBy(fn ($e) => preg_replace('/"[^"]*"/', '"…"', $e['message']));
        foreach ($kinds->sortDesc()->take(15) as $message => $count) {
            $this->line(sprintf('%6d  %s', $count, $message));
        }

        return self::SUCCESS;
    }

    /**
     * @return array{parts: int, places: int, stocks: int, suppliers: int}
     */
    private function counts(): array
    {
        return [
            'parts' => SparePart::query()->count(),
            'places' => AssetSparePart::query()->count(),
            'stocks' => SparePartStock::query()->count(),
            'suppliers' => Supplier::query()->count(),
        ];
    }
}
