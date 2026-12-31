<?php

namespace Tests\Feature\SystemLogs;

use App\Enums\UserRoleEnum;
use App\Models;
use App\Models\Concerns\Audited;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** Step 5.3: nothing is changed without a line in the audit log. ChecksAuditLog watches each request below. */
class AuditCoverageTest extends TestCase
{
    use RefreshDatabase;

    /** Models without the Audited trait, each with its reason. */
    private const WITHOUT = [
        Models\SystemLog::class => 'the log itself',
        Models\Asset::class => 'AssetService writes its lines',
        Models\WorkOrder::class => 'the work order services write its lines',
        Models\WorkOrderAssignment::class => 'work order line',
        Models\WorkOrderMaintenanceTask::class => 'work order line',
        Models\WorkOrderMedia::class => 'work order line',
        Models\WorkOrderPart::class => 'work order line',
        Models\WorkOrderSparePart::class => 'the old table, no longer written',
        Models\WorkOrderSparePartsRequest::class => 'the old table, no longer written',
        Models\WorkOrderStatusHistory::class => 'work order line',
        Models\PpmHold::class => 'work order line',
        Models\DeviceToken::class => 'which phone gets notifications',
        Models\FcmToken::class => 'which phone gets notifications',
        Models\Notification::class => 'a message about a change that has its own line',
        Models\ExportBatch::class => 'the export has its own line',
        Models\ImportRow::class => 'the records a file made have their own lines',
    ];

    public function test_every_model_is_in_the_log_or_says_why_not(): void
    {
        $missing = [];
        foreach (Finder::create()->files()->in(app_path('Models'))->depth(0)->name('*.php') as $file) {
            $class = 'App\\Models\\'.$file->getBasename('.php');
            if (! is_subclass_of($class, Model::class)) {
                continue;
            }
            $audited = in_array(Audited::class, class_uses_recursive($class), true);
            if ($audited === isset(self::WITHOUT[$class])) {
                $missing[] = $class;
            }
        }

        $this->assertSame([], $missing, 'Give the model the Audited trait, or a reason here.');
    }

    public function test_changes_no_other_test_makes_leave_their_lines(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->app['session']->flush();
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs(Models\User::query()->where('is_system', false)->role(UserRoleEnum::SUPER_ADMIN)->firstOrFail());
        $name = ['name' => ['en' => 'Audit', 'ar' => 'سجل']];
        $other = ['name' => ['en' => 'Audit 2', 'ar' => 'سجل 2']];
        $building = Models\Building::query()->firstOrFail();

        $places = [
            'asset-categories' => ['level' => 1],
            'floors' => ['building_id' => $building->id],
            'zones' => ['building_id' => $building->id, 'site_id' => $building->site_id],
            'maintenance-tasks' => ['checklist_id' => Models\Checklist::query()->value('id')],
            'work-permit-tasks' => ['work_permit_id' => Models\WorkPermit::query()->value('id')],
        ];
        foreach ($places as $address => $body) {
            $id = $this->change('POST', $address, $body + $name)->json('data.id');
            $this->assertNotNull($id, $address);
            $this->change('PUT', "$address/$id", $body + $other);
            $this->change('DELETE', "$address/$id");
        }

        $permit = Models\WorkPermit::query()->firstOrFail();
        $assets = Models\Asset::query()->where('site_id', $permit->site_id)->limit(2)->pluck('id')->all();
        $this->change('POST', "work-permits/{$permit->id}/sync-assets", ['asset_ids' => $assets]);
        if ($assets !== []) {
            $this->change('DELETE', "work-permits/{$permit->id}/assets/{$assets[0]}");
        }

        $user = Models\User::query()->where('is_system', false)->role(UserRoleEnum::TECHNICIAN)->whereHas('assignedSites')->firstOrFail();
        $this->change('DELETE', "users/{$user->id}/sites/".$user->assignedSites()->value('sites.id'));
        $this->change('DELETE', 'users/'.$user->id);
        $this->change('PUT', 'auth/profile', ['name' => 'Audited Person']);
        $this->change('PATCH', 'sites/'.Models\Site::query()->value('id').'/deactivate');
    }

    /** ChecksAuditLog fails the test if the change is saved without a line. */
    private function change(string $method, string $address, array $body = [])
    {
        $lines = Models\SystemLog::query()->count();
        $answer = $this->json($method, '/api/v1/'.$address, $body);
        $this->assertTrue($answer->isSuccessful(), "$method $address: {$answer->status()} ".mb_substr($answer->getContent(), 0, 300));
        $this->assertGreaterThan($lines, Models\SystemLog::query()->count(), "$method $address left no line");

        return $answer;
    }
}
