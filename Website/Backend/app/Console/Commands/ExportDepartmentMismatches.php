<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * P1-31 (plan 1.C step 9h): the one-off report of corrective requests whose old service type
 * does not match their department. The migration that moved service types into departments
 * fills work_order_department_mismatches; this writes it to a CSV file for the owner. Nothing on
 * the requests is changed.
 */
class ExportDepartmentMismatches extends Command
{
    protected $signature = 'work-orders:department-mismatches {--path= : File path on the local disk (default: reports/department-mismatches-<date>.csv)}';

    protected $description = 'Write the corrective requests whose old service type does not match their department to a CSV file';

    public function handle(): int
    {
        $rows = DB::table('work_order_department_mismatches')->orderBy('id')->get();

        $path = $this->option('path') ?: 'reports/department-mismatches-'.now()->format('Y-m-d-His').'.csv';

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Work order ID', 'WO number', 'Company ID', 'Old service type', 'Department ID', 'Department']);
        foreach ($rows as $row) {
            fputcsv($handle, [
                $row->work_order_id,
                $row->wo_number,
                $row->company_id,
                $row->service_type_name,
                $row->department_id,
                $row->department_name,
            ]);
        }
        rewind($handle);
        Storage::disk('local')->put($path, stream_get_contents($handle));
        fclose($handle);

        $this->info(sprintf('%d corrective request(s) with a different department than their old service type.', $rows->count()));
        $this->info('Written to '.Storage::disk('local')->path($path));

        return self::SUCCESS;
    }
}
