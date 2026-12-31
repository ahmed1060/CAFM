<?php

namespace App\Console\Commands;

use App\Enums\SystemLogAction;
use App\Services\SystemLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Moves the lines of the audit log that are older than the period kept in the system to a file that
 * is kept for good (decision A3). A line leaves the table only after its file was written, read back
 * and compared, and the move leaves a line of its own.
 */
class ArchiveSystemLogs extends Command
{
    protected $signature = 'system-logs:archive {--months= : Keep this many months in the system}';

    protected $description = 'Move old lines of the audit log to a file that is kept for good';

    private const LINES_A_FILE = 20000;

    public function handle(SystemLogService $logs): int
    {
        $months = (int) ($this->option('months') ?? config('audit.keep_months'));
        if ($months < 1) {
            $this->error('Keep at least one month in the system.');

            return self::FAILURE;
        }
        $before = now()->subMonths($months)->startOfDay();
        $folder = config('audit.archive_path');
        File::ensureDirectoryExists($folder, 0750);

        $moved = 0;
        while (($rows = DB::table('system_logs')->where('created_at', '<', $before)->orderBy('id')->limit(self::LINES_A_FILE)->get())->isNotEmpty()) {
            $first = $rows->first();
            $last = $rows->last();
            $text = $rows->map(fn (object $row) => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR))->implode("\n")."\n";
            $file = $folder.DIRECTORY_SEPARATOR.sprintf('activity-log_%s_%s_%d-%d.jsonl.gz', substr($first->created_at, 0, 10), substr($last->created_at, 0, 10), $first->id, $last->id);
            $this->writeAndReadBack($file, $text);

            DB::transaction(function () use ($rows, $logs, $file, $text, $first, $last): void {
                $gone = 0;
                foreach ($rows->pluck('id')->chunk(1000) as $ids) {
                    $gone += DB::table('system_logs')->whereIn('id', $ids)->delete();
                }
                if ($gone !== $rows->count()) {
                    throw new RuntimeException("Expected to move {$rows->count()} lines, moved $gone.");
                }
                $logs->record(SystemLogAction::LINES_ARCHIVED, metadata: [
                    'name' => basename($file),
                    'lines' => $gone,
                    'from' => $first->created_at,
                    'to' => $last->created_at,
                    'sha256' => hash('sha256', $text),
                ]);
            });
            $moved += $rows->count();
            $this->info(basename($file).": {$rows->count()} lines");
        }

        $this->info("Moved $moved lines from before {$before->toDateString()}.");

        return self::SUCCESS;
    }

    private function writeAndReadBack(string $file, string $text): void
    {
        $unfinished = $file.'.part';
        if (File::put($unfinished, gzencode($text, 9)) === false) {
            throw new RuntimeException("Could not write $unfinished.");
        }
        if (@gzdecode((string) File::get($unfinished)) !== $text) {
            throw new RuntimeException("$unfinished does not hold what was written. No line was moved.");
        }
        // A file left by a run that stopped before its lines were removed holds the same lines.
        if (! File::move($unfinished, $file)) {
            throw new RuntimeException("Could not name $file. No line was moved.");
        }
        File::chmod($file, 0440);
    }
}
