<?php

namespace App\Rules;

use App\Support\PpmDueWindow;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The days a PPM may take can't be longer than the plan's own cycle: the next PPM would open
 * before this one is late (docs/CONCEPT-CHANGES.md, CC-1).
 */
class FitsPpmCycle implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @param  int|null  $currentFrequency  the saved plan's, when the request doesn't send one */
    public function __construct(private ?int $currentFrequency = null)
    {
    }

    /** @param  array<string, mixed>  $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $frequency = $this->data['frequency'] ?? $this->currentFrequency;
        if (! is_numeric($value) || ! is_numeric($frequency)) {
            return;
        }

        $max = PpmDueWindow::maxDays((int) $frequency);
        if ((int) $value > $max) {
            $fail('validation.custom.assign_due_days.cycle')->translate(['max' => $max]);
        }
    }
}
