<?php

namespace App\Http\Requests\Dashboard\SpareParts;

use App\Imports\SparePartTemplateImport;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ImportSparePartsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
            'site_id' => ['required', 'integer', ActiveExists::live('sites')],
            'critical' => ['sometimes', 'boolean'],
            'sheet' => ['sometimes', 'nullable', 'string', 'max:31'],
        ];
    }

    /**
     * A named sheet must be in the file, and "critical" on a workbook with more than one parts
     * sheet must name one, so the whole parts list isn't marked critical.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                $path = $this->file('file')?->getRealPath();
                if (! $path) {
                    return;
                }

                try {
                    $problem = SparePartTemplateImport::sheetProblem(
                        $path,
                        SparePartTemplateImport::wantedSheet($this->only('sheet')),
                        $this->boolean('critical'),
                    );
                } catch (\Throwable) {
                    $problem = 'The file cannot be read as a workbook.';
                }
                if ($problem !== null) {
                    $validator->errors()->add('sheet', $problem);
                }
            },
        ];
    }
}
