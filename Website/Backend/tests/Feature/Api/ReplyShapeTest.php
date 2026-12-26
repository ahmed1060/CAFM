<?php

namespace Tests\Feature\Api;

use App\Enums\UserRoleEnum;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The API standards (docs/v2/API-STANDARDS.md, decision D22), held for every read address of
 * /api/v1, new ones included: {data}, one shape for the pages of a list, and times with their
 * offset for the web. A client that doesn't say it is the web keeps the old times and fields.
 */
class ReplyShapeTest extends TestCase
{
    use RefreshDatabase;

    /** Files, not JSON. */
    private const FILES = '#download|export|template|qr-code#';

    /** Which table the {id} in an address comes from, where it isn't the name of the part before it. */
    private const TABLES = [
        'open-ppms' => 'work_orders', 'corrective-work-orders' => 'work_orders',
        'checklists' => 'ppm_checklists', 'task-details' => 'work_orders',
    ];

    public function test_every_read_address_answers_in_the_standard_shape(): void
    {
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs($this->superAdmin(), ['*']);

        $wrong = [];
        $answered = 0;
        foreach ($this->addresses() as $address) {
            $response = $this->getJson('/'.$address, ['X-Client' => 'web']);
            if ($response->status() >= 500) {
                $wrong[] = "$address: {$response->status()}";
            }
            if ($response->status() !== 200) {
                continue;
            }
            $answered++;
            $body = $response->json();
            if (! is_array($body) || ! array_key_exists('data', $body)) {
                $wrong[] = "$address: no data";

                continue;
            }
            array_push($wrong, ...$this->pagesOf($body, $address), ...$this->timesOf($body, $address));
        }

        $this->assertSame([], array_values(array_unique($wrong)));
        // The demo data must keep answering most addresses, or this test checks nothing.
        $this->assertGreaterThan(75, $answered);
    }

    public function test_a_client_that_is_not_the_web_keeps_the_old_times_and_fields(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->superAdmin();
        Sanctum::actingAs($admin, ['*']);
        $old = $admin->created_at->toDateTimeString();
        $address = '/api/v1/users/'.$admin->id;

        $this->getJson($address)->assertOk()->assertJsonPath('data.created_at', $old);
        $this->getJson($address, ['X-Client' => 'mobile'])->assertOk()->assertJsonPath('data.created_at', $old);
        $this->getJson($address, ['X-Client' => 'web'])->assertOk()
            ->assertJsonPath('data.created_at', $admin->created_at->toIso8601String());

        $stats = $this->getJson('/api/v1/corrective-work-orders/stats', ['X-Client' => 'mobile'])->assertOk()->json();
        $this->assertSame($stats['total'], $stats['data']['total']);

        $list = $this->getJson('/api/v1/corrective-work-orders/technicians', ['X-Client' => 'mobile'])->assertOk()->json();
        $this->assertSame($list['technicians'], $list['data']);
        $this->assertArrayHasKey('last_page', $list['meta']);
    }

    /** It answered 500 whenever it had something to return. */
    public function test_the_assets_for_a_checklist_filter_are_listed(): void
    {
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs($this->superAdmin(), ['*']);

        $this->getJson('/api/v1/checklists/filter-assets')->assertOk()
            ->assertJsonStructure(['data' => [['id', 'serial_number', 'name', 'label']]]);
    }

    private function superAdmin(): User
    {
        return User::query()->where('is_system', false)->role(UserRoleEnum::SUPER_ADMIN)->firstOrFail();
    }

    /** @return list<string> */
    private function addresses(): array
    {
        $addresses = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! in_array('GET', $route->methods(), true) || ! str_starts_with($uri, 'api/v1/') || preg_match(self::FILES, $uri)) {
                continue;
            }
            $parts = explode('/', $uri);
            foreach ($parts as $i => $part) {
                if (str_starts_with($part, '{')) {
                    $parts[$i] = $this->idFor($parts[$i - 1]);
                }
            }
            $addresses[] = implode('/', $parts);
        }

        return array_values(array_unique($addresses));
    }

    private function idFor(string $name): string
    {
        $table = self::TABLES[$name] ?? str_replace('-', '_', $name);
        if (! Schema::hasTable($table)) {
            return '1';
        }
        $query = DB::table($table);
        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull('deleted_at');
        }
        if ($table === 'work_orders') {
            $query->where('work_order_type', $name === 'open-ppms' ? 1 : 2);
        }

        return (string) ($query->min('id') ?? 1);
    }

    /** @return list<string> */
    private function pagesOf(array $body, string $address): array
    {
        $wrong = [];
        foreach (['meta', 'pagination'] as $key) {
            if (! isset($body[$key]['per_page'])) {
                continue;
            }
            // "pagination" is the old name: allowed only beside the same page in "meta".
            foreach (['current_page', 'last_page', 'per_page', 'total'] as $field) {
                if (! isset($body['meta'][$field])) {
                    $wrong[] = "$address: meta has no $field";
                }
            }
        }

        return $wrong;
    }

    /** @return list<string> */
    private function timesOf(array $body, string $address): array
    {
        $wrong = [];
        array_walk_recursive($body, function ($value, $key) use (&$wrong, $address) {
            if (is_string($value) && preg_match('/^(\d{4}-\d\d-\d\d \d\d:\d\d(:\d\d)?|\d{4}-\d\d-\d\dT[\d:.]+Z?|\d+ \w+ (ago|from now)|[A-Z][a-z]+ \d{1,2}, \d{4})$/', $value)) {
                $wrong[] = "$address: $key is \"$value\"";
            }
        });

        return $wrong;
    }
}
