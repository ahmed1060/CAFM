<?php

namespace Tests\Unit;

use App\Enums\SystemLogAction;
use Illuminate\Support\Facades\Lang;
use ReflectionClass;
use Tests\TestCase;

class SystemLogTitlesTest extends TestCase
{
    public function test_every_history_action_has_a_title_in_both_languages(): void
    {
        $actions = array_values((new ReflectionClass(SystemLogAction::class))->getConstants());

        foreach (['en', 'ar'] as $locale) {
            $missing = array_filter($actions, fn (string $action) => ! Lang::hasForLocale("system_logs.actions.{$action}", $locale));
            $this->assertSame([], array_values($missing), "History actions with no {$locale} title");
        }
    }
}
