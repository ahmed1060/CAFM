<?php

namespace Tests\Feature\SystemLogs;

use App\Enums\PermissionEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Events\NotificationEvent;
use App\Models\SystemLog;
use App\Models\User;
use App\Services\SystemLogService;
use App\Services\UserService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Step 5.3, decisions A3 and A4: what the super admins hear about, and where old lines go. */
class AuditAlertsAndArchiveTest extends TestCase
{
    use RefreshDatabase;

    private User $first;

    private User $second;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->first = $this->person(UserRoleEnum::SUPER_ADMIN);
        $this->second = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $this->second->assignRole(UserRoleEnum::SUPER_ADMIN);
        Context::flush();
        $this->app['session']->flush();
        $this->app['auth']->forgetGuards();

        $this->folder = storage_path('framework/testing/audit-archive-'.getmypid());
        config(['audit.archive_path' => $this->folder, 'audit.keep_months' => 12]);
    }

    protected function tearDown(): void
    {
        foreach (File::isDirectory($this->folder) ? File::files($this->folder) : [] as $file) {
            File::chmod($file->getPathname(), 0640);
        }
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_the_other_super_admins_hear_of_the_three_things_and_no_more(): void
    {
        Event::fake([NotificationEvent::class]);
        Sanctum::actingAs($this->first);

        $role = Role::query()->where('name', UserRoleEnum::SUPERVISOR)->firstOrFail();
        $names = $role->permissions->pluck('name')->diff(PermissionEnum::notOnRolesScreen())->values();
        $this->putJson("/api/v1/roles/{$role->id}/permissions", ['permission_names' => $names->slice(2)->values()->all()])->assertOk();
        $this->heard($this->second, 'Permissions of a role changed', 'The role Supervisor: 0 added, 2 removed. The activity log shows which.');

        $technician = $this->person(UserRoleEnum::TECHNICIAN);
        $technician->syncRoles([UserRoleEnum::ADMIN]);
        $this->heard($this->second, 'Someone was given a high role', "{$technician->full_name} is now Admin.");

        // Someone new comes with the role at once.
        app(UserService::class)->createUser([
            'first_name' => 'Nada', 'last_name' => 'Samir', 'email' => 'nada@example.test', 'password' => 'Audit-Check-2026',
            'status' => UserStatusEnum::ACTIVE,
        ], UserRoleEnum::SUPER_ADMIN);
        $this->heard($this->second, 'Someone was given a high role', 'Nada Samir is now Super Admin.');
        Event::assertNotDispatched(NotificationEvent::class, fn (NotificationEvent $event) => $event->receiver->is($this->first));
        $count = $this->alerts();

        $technician->syncRoles([UserRoleEnum::SUPERVISOR]);
        $technician->update(['phone' => '01000000009']);
        $this->assertSame($count, $this->alerts());
    }

    public function test_a_locked_account_reaches_every_super_admin_and_an_unknown_email_nobody(): void
    {
        Event::fake([NotificationEvent::class]);
        $technician = $this->person(UserRoleEnum::TECHNICIAN);
        for ($try = 0; $try < 8; $try++) {
            $this->postJson('/api/v1/auth/login', ['email' => $technician->email, 'password' => 'wrong-password']);
        }
        $this->assertSame(1, SystemLog::query()->where('action', SystemLogAction::SIGN_IN_LOCKED)->count());
        foreach ([$this->first, $this->second] as $admin) {
            $this->heard($admin, 'An account was locked', "Sign-in for {$technician->full_name} is locked after wrong passwords or codes.");
        }
        Event::assertDispatchedTimes(NotificationEvent::class, 2);

        app(SystemLogService::class)->record(SystemLogAction::SIGN_IN_LOCKED, metadata: ['email' => 'nobody@example.test']);
        Event::assertDispatchedTimes(NotificationEvent::class, 2);
    }

    public function test_old_lines_move_to_a_file_that_holds_them_exactly(): void
    {
        SystemLog::query()->toBase()->delete();
        $logs = app(SystemLogService::class);
        foreach ([14, 13, 11] as $months) {
            $logs->record(SystemLogAction::RECORD_UPDATED, newValues: ['name' => "قديم $months"]);
            DB::table('system_logs')->where('id', DB::table('system_logs')->max('id'))->update(['created_at' => now()->subMonths($months)]);
        }
        $old = DB::table('system_logs')->orderBy('id')->limit(2)->get()->map(fn ($row) => (array) $row)->all();

        $this->artisan('system-logs:archive')->assertSuccessful();

        $files = File::files($this->folder);
        $this->assertCount(1, $files);
        $lines = explode("\n", trim(gzdecode(File::get($files[0]->getPathname()))));
        $this->assertSame($old, array_map(fn (string $line) => json_decode($line, true), $lines));

        $this->assertSame([SystemLogAction::RECORD_UPDATED, SystemLogAction::LINES_ARCHIVED], SystemLog::query()->orderBy('id')->pluck('action')->all());
        $line = SystemLog::query()->latest('id')->first();
        $this->assertSame([$files[0]->getFilename(), 2], [$line->metadata['name'], $line->metadata['lines']]);

        $this->artisan('system-logs:archive')->assertSuccessful();
        $this->assertCount(1, File::files($this->folder), 'Nothing left to move.');
    }

    public function test_no_line_leaves_when_the_file_cannot_be_written(): void
    {
        DB::table('system_logs')->update(['created_at' => now()->subMonths(20)]);
        $count = DB::table('system_logs')->count();
        $this->assertGreaterThan(0, $count);
        File::ensureDirectoryExists(dirname($this->folder));
        File::put($this->folder, 'a file where the folder should be');

        try {
            $this->artisan('system-logs:archive')->run();
            $this->fail('It went on without a file.');
        } catch (\Throwable $error) {
            $this->assertNotInstanceOf(\PHPUnit\Framework\AssertionFailedError::class, $error);
        } finally {
            File::delete($this->folder);
        }
        $this->assertSame($count, DB::table('system_logs')->count());

        $this->artisan('system-logs:archive --months=0')->assertFailed();
        $this->assertSame($count, DB::table('system_logs')->count());
    }

    private function alerts(): int
    {
        return Event::dispatched(NotificationEvent::class)->count();
    }

    private function heard(User $admin, string $title, string $content): void
    {
        Event::assertDispatched(
            NotificationEvent::class,
            fn (NotificationEvent $event) => $event->receiver->is($admin) && $event->title['en'] === $title && $event->content['en'] === $content
                && preg_match('/\p{Arabic}/u', $event->content['ar']) === 1,
        );
    }

    private function person(string $role): User
    {
        return User::query()->where('is_system', false)->role($role)->firstOrFail();
    }
}
