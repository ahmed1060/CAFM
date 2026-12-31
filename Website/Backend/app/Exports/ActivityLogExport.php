<?php

namespace App\Exports;

use App\Models\SystemLog;
use App\Support\Audit\AuditReader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;

class ActivityLogExport
{
    public function __construct(private AuditReader $reader)
    {
    }

    /** Caller deletes the temp path after send. */
    public function build(Builder $query): string
    {
        $writer = new StreamingXlsxWriter('Activity log');
        $writer->addRow(array_map(fn (string $column) => __("audit.export.$column"), [
            'date', 'person', 'email', 'action', 'record_type', 'record', 'changes', 'site', 'client', 'ip_address',
        ]));

        $query->with(['actor', 'site', 'company'])->chunkByIdDesc(500, function ($logs) use ($writer): void {
            $this->reader->prepare($logs);
            foreach ($logs as $log) {
                $writer->addRow(array_map([SpreadsheetCellValue::class, 'forExport'], $this->row($log)));
            }
        });

        return $writer->closeAndSave(storage_path('app/temp/activity_log_'.uniqid('', true).'.xlsx'));
    }

    /** @return list<string|null> */
    private function row(SystemLog $log): array
    {
        $subject = $this->reader->subject($log);
        $changes = array_map(
            fn (array $change) => $change['label'].': '.$this->plain($change['from']).(App::isLocale('ar') ? ' ← ' : ' → ').$this->plain($change['to']),
            $this->reader->changes($log),
        );

        return [
            $log->created_at?->format('Y-m-d H:i:s'),
            $log->actor?->full_name ?? __('audit.system').(isset($log->metadata['source']) ? ' ('.$log->metadata['source'].')' : ''),
            $log->actor?->email,
            __('system_logs.actions.'.$log->action),
            $subject['type_label'],
            is_array($subject['name']) ? implode(', ', $subject['name']) : $subject['name'],
            // A cell of Excel holds 32,767 characters.
            mb_substr(implode("\n", $changes), 0, 30000),
            $log->site?->name,
            $log->company?->name,
            $log->ip_address,
        ];
    }

    private function plain(string|array|null $value): string
    {
        if (is_string($value) && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d/', $value)) {
            return Carbon::parse($value)->setTimezone(config('app.timezone'))->format('Y-m-d H:i');
        }

        return $value === null ? '-' : (is_array($value) ? implode(', ', $value) : $value);
    }
}
