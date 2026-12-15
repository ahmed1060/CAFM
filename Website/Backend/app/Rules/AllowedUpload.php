<?php

namespace App\Rules;

use App\Support\Uploads\UploadKind;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Accepts an uploaded file only when its content matches one of the kind's allowed types (SEC-04).
 */
class AllowedUpload implements ValidationRule
{
    public function __construct(private string $kind)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || UploadKind::allowedUploadExtension($value, $this->kind) === null) {
            $fail('validation.mimes')->translate([
                'values' => implode(', ', UploadKind::extensions($this->kind)),
            ]);
        }
    }
}
