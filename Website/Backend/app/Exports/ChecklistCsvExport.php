<?php

namespace App\Exports;

use App\Models\Checklist;
use Illuminate\Database\Eloquent\Builder;

class ChecklistCsvExport
{
    /**
     * Stream checklists into an XLSX file with constant memory (chunked DB + streaming writer).
     *
     * @param  Builder<\App\Models\Checklist>  $query
     * @param  array<string, \Closure>  $planRelation  ppmPlans, limited to the plans the user may see
     * @return array{path: string, rows: int}
     */
    public function buildFromQuery(Builder $query, array $planRelation, int $chunkSize = 200): array
    {
        $writer = new StreamingXlsxWriter('PPM Checklists');

        $headers = [
            'ID',
            'Name EN',
            'Name AR',
            'Category ID',
            'Category Name EN',
            'Category Name AR',
            'Asset ID',
            'Asset Serial Number',
            'Frequency (ID)',
            'Frequency',
            'Duration',
            'Safety Notes',
            'Description',
            'Required Tools',
            'Maintenance Tasks Count',
            'PPM Plans Count',
            'Created At',
            'Updated At',
        ];
        $writer->addRow($headers);

        $rows = 0;

        $exportQuery = (clone $query)->select([
            'id',
            'name',
            'category_id',
            'asset_id',
            'duration',
            'safety_notes',
            'description',
            'required_tools',
            'created_at',
            'updated_at',
        ]);

        $exportQuery
            ->with([
                'category:id,name',
                'asset:id,serial_number',
                ...$planRelation,
            ])
            ->withCount(['maintenanceTasks', 'ppmPlans'])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($checklists) use (
                $writer,
                &$rows
            ) {
                foreach ($checklists as $checklist) {
                    /** @var Checklist $checklist */
                    $writer->addRow($this->row($checklist));
                    $rows++;
                }

                unset($checklists);
                if (function_exists('gc_collect_cycles')) {
                    gc_collect_cycles();
                }
            }, 'id');

        $dir = storage_path('app/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'checklists_' . uniqid('', true) . '.xlsx';
        $writer->closeAndSave($path);

        return ['path' => $path, 'rows' => $rows];
    }

    /**
     * @return array<int, mixed>
     */
    private function row(Checklist $checklist): array
    {
        $name = $this->translations($checklist->getTranslations('name'));
        $categoryName = $checklist->relationLoaded('category') && $checklist->category
            ? $this->translations($checklist->category->getTranslations('name'))
            : ['en' => '', 'ar' => ''];

        // CLS-06: how often it runs comes from the PPM plans that use it.
        $frequencies = $checklist->planFrequencies();

        $requiredTools = is_array($checklist->required_tools)
            ? implode(' | ', array_map(fn ($t) => (string) $t, $checklist->required_tools))
            : (string) ($checklist->required_tools ?? '');

        return [
            $checklist->id,
            $name['en'],
            $name['ar'],
            $checklist->category_id,
            $categoryName['en'],
            $categoryName['ar'],
            $checklist->asset_id,
            $checklist->relationLoaded('asset') && $checklist->asset
                ? (string) ($checklist->asset->serial_number ?? '')
                : '',
            count($frequencies) === 1 ? $frequencies[0] : implode(', ', $frequencies),
            $checklist->planFrequencyLabels(),
            $checklist->duration,
            (string) ($checklist->safety_notes ?? ''),
            (string) ($checklist->description ?? ''),
            $requiredTools,
            (int) ($checklist->maintenance_tasks_count ?? 0),
            (int) ($checklist->ppm_plans_count ?? 0),
            $checklist->created_at?->format('Y-m-d H:i:s'),
            $checklist->updated_at?->format('Y-m-d H:i:s'),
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
