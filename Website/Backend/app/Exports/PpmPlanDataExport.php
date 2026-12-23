<?php

namespace App\Exports;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Models\PpmPlan;
use Illuminate\Database\Eloquent\Builder;

class PpmPlanDataExport
{
    /**
     * Stream PPM plans into an XLSX file with constant memory (chunked DB + streaming writer).
     *
     * @param  Builder<\App\Models\PpmPlan>  $query
     * @return array{path: string, rows: int}
     */
    public function buildFromQuery(Builder $query, int $chunkSize = 200): array
    {
        $writer = new StreamingXlsxWriter('PPM Plans');

        $headers = [
            'ID',
            'Plan Number',
            'Plan Name EN',
            'Plan Name AR',
            'Site ID',
            'Site Name EN',
            'Site Name AR',
            'Department',
            'Frequency (ID)',
            'Frequency',
            'Status (ID)',
            'Status',
            'Service Class (ID)',
            'Service Class',
            'Next Due',
            'Last Completed',
            'Assign Due Days',
            'Assets Count',
            'Checklists Count',
            'Estimated Duration',
            'Description EN',
            'Description AR',
            'Created At',
            'Updated At',
        ];
        $writer->addRow($headers);

        $frequencyLabels = FrequencyEnum::labels();
        $statusLabels = PpmPlanStatusEnum::labels();
        $serviceClassLabels = ServiceClassEnum::labels();
        $rows = 0;

        $exportQuery = (clone $query)->select([
            'id',
            'plan_number',
            'name',
            'site_id',
            'department_id',
            'frequency',
            'status',
            'service_class',
            'next_due',
            'last_completed',
            'assign_due_days',
            'estimated_duration',
            'description',
            'created_at',
            'updated_at',
        ]);

        $exportQuery
            ->with(['site:id,name,site_code', 'department' => fn ($q) => $q->select('departments.id', 'departments.name')])
            ->withCount(['assets', 'checklists'])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($plans) use (
                $writer,
                &$rows,
                $frequencyLabels,
                $statusLabels,
                $serviceClassLabels
            ) {
                foreach ($plans as $plan) {
                    /** @var PpmPlan $plan */
                    $writer->addRow($this->row(
                        $plan,
                        $frequencyLabels,
                        $statusLabels,
                        $serviceClassLabels
                    ));
                    $rows++;
                }

                unset($plans);
                if (function_exists('gc_collect_cycles')) {
                    gc_collect_cycles();
                }
            }, 'id');

        $dir = storage_path('app/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'ppm_plans_' . uniqid('', true) . '.xlsx';
        $writer->closeAndSave($path);

        return ['path' => $path, 'rows' => $rows];
    }

    /**
     * @param  array<int, string>  $frequencyLabels
     * @param  array<int, string>  $statusLabels
     * @param  array<int, string>  $serviceClassLabels
     * @return array<int, mixed>
     */
    private function row(
        PpmPlan $plan,
        array $frequencyLabels,
        array $statusLabels,
        array $serviceClassLabels
    ): array {
        $name = $this->translations($plan->getTranslations('name'));
        $description = $this->translations($plan->getTranslations('description'));
        $siteName = $plan->relationLoaded('site') && $plan->site
            ? $this->translations($plan->site->getTranslations('name'))
            : ['en' => '', 'ar' => ''];

        $frequency = (int) ($plan->frequency ?? 0);
        $status = (int) ($plan->status ?? 0);
        $serviceClass = (int) ($plan->service_class ?? 0);

        return [
            $plan->id,
            (string) $plan->plan_number,
            $name['en'],
            $name['ar'],
            $plan->site_id,
            $siteName['en'],
            $siteName['ar'],
            $plan->department?->getTranslation('name', 'en') ?? '',
            $frequency ?: null,
            $frequencyLabels[$frequency] ?? '',
            $status ?: null,
            $statusLabels[$status] ?? '',
            $serviceClass ?: null,
            $serviceClassLabels[$serviceClass] ?? '',
            $plan->next_due?->toDateString(),
            $plan->last_completed?->toDateString(),
            $plan->assign_due_days !== null ? (int) $plan->assign_due_days : '',
            (int) ($plan->assets_count ?? 0),
            (int) ($plan->checklists_count ?? 0),
            $plan->estimated_duration !== null ? (string) $plan->estimated_duration : '',
            $description['en'],
            $description['ar'],
            $plan->created_at?->format('Y-m-d H:i:s'),
            $plan->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param  array<string, mixed>  $translations
     * @return array{en:string, ar:string}
     */
    private function translations(array $translations): array
    {
        return [
            'en' => isset($translations['en']) ? (string) $translations['en'] : '',
            'ar' => isset($translations['ar']) ? (string) $translations['ar'] : '',
        ];
    }
}
