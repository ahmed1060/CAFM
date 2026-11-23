<?php

namespace Tests\Unit\Services;

use App\Enums\FrequencyEnum;
use App\Repositories\PpmPlanRepository;
use App\Services\PpmPlanService;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PpmPlanNextDueFromStartDateTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function service(): PpmPlanService
    {
        return new PpmPlanService($this->createMock(PpmPlanRepository::class));
    }

    #[DataProvider('firstDueCases')]
    public function test_first_next_due_opens_on_start_date_when_today_or_future(
        string $today,
        string $startDate,
        int $frequency,
        string $expectedNextDue
    ): void {
        Carbon::setTestNow(Carbon::parse($today)->startOfDay());

        $nextDue = $this->service()->calculateNextDueFromStartDate($startDate, $frequency);

        $this->assertSame($expectedNextDue, $nextDue);
    }

    public static function firstDueCases(): array
    {
        return [
            'daily start today => open today' => [
                '2026-09-29',
                '2026-09-29',
                FrequencyEnum::DAILY,
                '2026-09-29',
            ],
            'daily start tomorrow => open tomorrow' => [
                '2026-09-29',
                '2026-09-30',
                FrequencyEnum::DAILY,
                '2026-09-30',
            ],
            'daily start yesterday => open today' => [
                '2026-09-29',
                '2026-09-28',
                FrequencyEnum::DAILY,
                '2026-09-29',
            ],
            'monthly start today => open today' => [
                '2026-09-29',
                '2026-09-29',
                FrequencyEnum::MONTHLY,
                '2026-09-29',
            ],
            'monthly start in past => next occurrence on/after today' => [
                '2026-09-29',
                '2026-07-15',
                FrequencyEnum::MONTHLY,
                '2026-10-15',
            ],
            'quarterly start in future => keep start date' => [
                '2026-09-29',
                '2026-10-01',
                FrequencyEnum::QUARTERLY,
                '2026-10-01',
            ],
        ];
    }

    public function test_normalize_schedule_dates_derives_next_due_from_start_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-29')->startOfDay());

        $normalized = $this->service()->normalizeScheduleDates([
            'start_date' => '2026-09-29',
            'frequency' => FrequencyEnum::DAILY,
        ]);

        $this->assertSame('2026-09-29', $normalized['start_date']);
        $this->assertSame('2026-09-29', $normalized['next_due']);
    }

    public function test_normalize_schedule_dates_keeps_explicit_next_due(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-29')->startOfDay());

        $normalized = $this->service()->normalizeScheduleDates([
            'start_date' => '2026-09-29',
            'next_due' => '2026-10-05',
            'frequency' => FrequencyEnum::DAILY,
        ]);

        $this->assertSame('2026-09-29', $normalized['start_date']);
        $this->assertSame('2026-10-05', $normalized['next_due']);
    }
}
