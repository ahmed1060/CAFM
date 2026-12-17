<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DashboardDateRange
{
    public const MAX_MONTHS = 24;

    /**
     * Resolve date range only when the client explicitly sends date filters.
     * Returns null when no date_preset, start_date, or end_date is provided.
     *
     * @return array{
     *   start: Carbon,
     *   end: Carbon,
     *   preset: string,
     *   custom_override: bool
     * }|null
     *
     * @throws ValidationException
     */
    public static function resolveOptional(Request $request, string $defaultPreset = 'month'): ?array
    {
        if (! $request->filled('date_preset')
            && ! $request->filled('start_date')
            && ! $request->filled('end_date')) {
            return null;
        }

        return self::resolve($request, $defaultPreset);
    }

    /**
     * Resolve dashboard date range from query params.
     *
     * Rules:
     * - Supports presets: today|week|month|quarter|year
     * - start_date + end_date override preset when both provided
     * - If one custom date is provided without the other => 422
     *
     * @return array{
     *   start: Carbon,
     *   end: Carbon,
     *   preset: string,
     *   custom_override: bool
     * }
     *
     * @throws ValidationException
     */
    public static function resolve(Request $request, string $defaultPreset = 'month'): array
    {
        $validator = Validator::make($request->query(), [
            'date_preset' => ['nullable', 'string', Rule::in(['today', 'week', 'month', 'quarter', 'year'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        $hasStart = $request->filled('start_date');
        $hasEnd = $request->filled('end_date');

        if ($hasStart xor $hasEnd) {
            throw ValidationException::withMessages([
                'date_range' => ['Provide both start_date and end_date, or neither.'],
            ]);
        }

        if ($hasStart && $hasEnd) {
            $start = Carbon::parse((string) $request->query('start_date'))->startOfDay();
            $end = Carbon::parse((string) $request->query('end_date'))->endOfDay();

            if ($start->gt($end)) {
                throw ValidationException::withMessages([
                    'date_range' => ['start_date must be before or equal to end_date.'],
                ]);
            }

            // P1-39 (PERF-06): a custom range covers at most MAX_MONTHS months, so a chart
            // never runs hundreds of queries or loads years of rows.
            if ($start->copy()->addMonthsNoOverflow(self::MAX_MONTHS)->lt($end->copy()->startOfDay())) {
                throw ValidationException::withMessages([
                    'date_range' => ['The date range can cover at most '.self::MAX_MONTHS.' months.'],
                ]);
            }

            return [
                'start' => $start,
                'end' => $end,
                'preset' => (string) ($request->query('date_preset') ?: $defaultPreset),
                'custom_override' => true,
            ];
        }

        $preset = (string) ($request->query('date_preset') ?: $defaultPreset);

        return match ($preset) {
            'today' => [
                'start' => now()->copy()->startOfDay(),
                'end' => now()->copy()->endOfDay(),
                'preset' => $preset,
                'custom_override' => false,
            ],
            'week' => [
                'start' => now()->copy()->startOfWeek()->startOfDay(),
                'end' => now()->copy()->endOfWeek()->endOfDay(),
                'preset' => $preset,
                'custom_override' => false,
            ],
            'quarter' => [
                'start' => now()->copy()->startOfQuarter()->startOfDay(),
                'end' => now()->copy()->endOfQuarter()->endOfDay(),
                'preset' => $preset,
                'custom_override' => false,
            ],
            'year' => [
                'start' => now()->copy()->startOfYear()->startOfDay(),
                'end' => now()->copy()->endOfYear()->endOfDay(),
                'preset' => $preset,
                'custom_override' => false,
            ],
            default => [
                'start' => now()->copy()->startOfMonth()->startOfDay(),
                'end' => now()->copy()->endOfMonth()->endOfDay(),
                'preset' => 'month',
                'custom_override' => false,
            ],
        };
    }
}
