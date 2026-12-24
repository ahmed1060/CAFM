<?php

namespace App\Rules;

use App\Models\PpmPlan;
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

    /** @param  PpmPlan|null  $saved  the plan being edited, for whatever part of its schedule the request leaves out */
    public function __construct(private ?PpmPlan $saved = null)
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
        $frequency = $this->part('frequency');
        if (! is_numeric($value) || $frequency === null) {
            return;
        }

        $max = PpmDueWindow::maxDays($frequency, $this->part('hours_interval'), $this->part('calendar_every'));
        if ((int) $value > $max) {
            $fail('validation.custom.assign_due_days.cycle')->translate(['max' => $max]);
        }
    }

    private function part(string $key): ?int
    {
        $value = array_key_exists($key, $this->data) ? $this->data[$key] : $this->saved?->getAttribute($key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
