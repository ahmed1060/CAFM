<?php

namespace Tests\Feature\ReferenceData;

use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Models\User;
use App\Support\EnumCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * CLS-12 (IC-15): the web and the app read the fixed lists from one endpoint, each value by its id.
 */
class EnumCatalogTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, class-string}> */
    public static function catalogGroups(): array
    {
        $groups = [];

        foreach (EnumCatalog::groups() as $group => $enum) {
            $groups[$group] = [$group, $enum];
        }

        return $groups;
    }

    #[DataProvider('catalogGroups')]
    public function test_a_group_lists_every_value_of_its_enum_with_a_label(string $group, string $enum): void
    {
        $values = EnumCatalog::all()[$group];

        $this->assertSame($enum::all(), array_column($values, 'id'));
        // A value added to the enum without a label would show as a bare number in the apps.
        $this->assertEqualsCanonicalizing($enum::all(), array_keys($enum::labels()));

        foreach ($values as $value) {
            $this->assertNotSame('', $value['name']['en']);
            // CC-40: the installed app shows this name for a value it doesn't know.
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $value['name']['ar'], "{$group} {$value['id']} needs a name in lang/ar/enums.php");
        }
    }

    public function test_a_signed_in_user_without_a_site_reads_the_lists(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/v1/meta/enums')->assertOk();

        $response->assertJsonPath('data.work_order_status.0', [
            'id' => WorkOrderStatusEnum::SUBMITTED,
            'name' => ['en' => 'Submitted', 'ar' => trans('enums.work_order_status.1', [], 'ar')],
        ]);
        $response->assertJsonPath('data.ppm_hold_reason.0.id', 'spare_part');
        $this->assertSame(array_keys(EnumCatalog::groups()), array_keys($response->json('data')));
        $this->assertNotNull($response->headers->get('ETag'));
    }

    public function test_a_visitor_cannot_read_the_lists(): void
    {
        $this->getJson('/api/v1/meta/enums')->assertUnauthorized();
    }

    public function test_the_older_lists_still_answer_for_installed_apps(): void
    {
        $this->assertSame(
            array_column(EnumCatalog::all()['service_type'], 'id'),
            array_column(ServiceTypeEnum::listForApi(), 'id'),
        );
    }
}
