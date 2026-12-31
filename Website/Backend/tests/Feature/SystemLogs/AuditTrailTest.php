<?php

namespace Tests\Feature\SystemLogs;

use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\SystemLog;
use App\Models\User;
use App\Support\Audit\AuditSource;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Step 5.3: who did what, when, and what it was before. */
class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = $this->person(UserRoleEnum::SUPER_ADMIN);
        Context::flush();
        // WorkOrderSeeder signs in.
        $this->app['session']->flush();
        $this->app['auth']->forgetGuards();
    }

    public function test_a_change_leaves_who_did_it_and_the_values_before_and_after(): void
    {
        Sanctum::actingAs($this->admin);
        $department = Department::query()->create(['company_id' => Company::query()->value('id'), 'name' => ['en' => 'Lifts', 'ar' => 'المصاعد']]);
        $department->update(['name' => ['en' => 'Elevators', 'ar' => 'المصاعد']]);

        $line = $this->last(SystemLogAction::RECORD_UPDATED);
        $this->assertSame($this->admin->id, $line->actor_id);
        $this->assertSame(Department::class, $line->subject_type);
        $this->assertSame($department->company_id, $line->company_id);
        $this->assertEquals(['name' => ['en' => 'Lifts', 'ar' => 'المصاعد']], $line->old_values);
        $this->assertEquals(['name' => ['en' => 'Elevators', 'ar' => 'المصاعد']], $line->new_values);

        $count = SystemLog::query()->count();
        $department->update(['name' => ['en' => 'Elevators', 'ar' => 'المصاعد']]);
        $this->assertSame($count, SystemLog::query()->count(), 'Saving without a change leaves no line.');

        $department->delete();
        $this->assertSame('Elevators', $this->last(SystemLogAction::RECORD_DELETED)->old_values['name']['en']);
    }

    public function test_a_change_and_its_line_are_saved_together_or_not_at_all(): void
    {
        $company = Company::query()->firstOrFail();
        $name = $company->name;
        SystemLog::creating(fn () => throw new \RuntimeException('no room'));

        try {
            DB::transaction(fn () => $company->update(['name' => 'Another name']));
            $this->fail('The change was kept without its line.');
        } catch (\RuntimeException) {
            $this->assertSame($name, Company::query()->find($company->id)->name);
        } finally {
            SystemLog::flushEventListeners();
        }
    }

    public function test_a_line_can_be_neither_changed_nor_deleted(): void
    {
        $line = SystemLog::query()->firstOrFail();
        foreach ([fn () => $line->update(['action' => 'x']), fn () => $line->delete()] as $change) {
            try {
                $change();
                $this->fail('A line of the log was changed.');
            } catch (LogicException) {
                $this->assertDatabaseHas('system_logs', ['id' => $line->id, 'action' => $line->getOriginal('action')]);
            }
        }
    }

    public function test_passwords_codes_and_tokens_never_reach_the_log(): void
    {
        Sanctum::actingAs($this->admin);
        $user = $this->person(UserRoleEnum::SUPERVISOR);
        SystemLog::query()->toBase()->delete();
        $user->forceFill(['password' => 'a-new-secret-1', 'fcm_token' => 'phone-1', 'two_factor_otp_code' => '123456', 'phone' => '01000000009'])->save();
        $user->forceFill(['fcm_token' => 'phone-2'])->save();

        $this->assertSame([SystemLogAction::PASSWORD_CHANGED, SystemLogAction::RECORD_UPDATED], SystemLog::query()->orderBy('id')->pluck('action')->all());
        $this->assertSame(['phone' => '01000000009'], $this->last(SystemLogAction::RECORD_UPDATED)->new_values);
        $everything = json_encode(SystemLog::query()->get()->toArray());
        foreach (['a-new-secret-1', $user->password, 'phone-1', '123456'] as $secret) {
            $this->assertStringNotContainsString((string) $secret, $everything);
        }
    }

    public function test_signing_in_out_and_failing_leave_lines(): void
    {
        $user = $this->person(UserRoleEnum::TECHNICIAN);
        $user->forceFill(['password' => 'right-password'])->save();
        $login = fn (string $password) => $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => $password], ['X-Client' => 'mobile']);

        $token = $login('right-password')->assertOk()->json('token') ?? $login('right-password')->json('data.token');
        $line = $this->last(SystemLogAction::SIGNED_IN);
        $this->assertSame([$user->id, $user->id], [$line->actor_id, $line->subject_id]);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertSame($user->id, $this->last(SystemLogAction::SIGNED_OUT)->actor_id);
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        for ($i = 0; $i < 5; $i++) {
            $login('wrong')->assertStatus(422);
        }
        $login('wrong')->assertStatus(429);
        $this->assertSame(5, SystemLog::query()->where('action', SystemLogAction::SIGN_IN_FAILED)->where('subject_id', $user->id)->count());
        $locked = SystemLog::query()->where('action', SystemLogAction::SIGN_IN_LOCKED)->get();
        $this->assertCount(1, $locked);
        $this->assertNull($locked[0]->actor_id, 'Whoever typed it is not known.');
    }

    public function test_a_role_a_users_role_and_their_sites_say_what_was_added_and_taken(): void
    {
        Sanctum::actingAs($this->admin);
        $role = Role::findByName(UserRoleEnum::SUPERVISOR, 'web');
        $names = $role->permissions()->pluck('name')->diff(['assets.view_list'])->push('users.delete')->values()->all();
        $this->putJson("/api/v1/roles/{$role->id}/permissions", ['permission_names' => $names])->assertOk();
        $line = $this->last(SystemLogAction::ROLE_PERMISSIONS_CHANGED);
        $this->assertSame([['permissions' => ['assets.view_list']], ['permissions' => ['users.delete']]], [$line->old_values, $line->new_values]);

        $user = $this->person(UserRoleEnum::SUPERVISOR);
        $site = Site::query()->whereNotIn('id', $user->assignedSites()->pluck('sites.id'))->first() ?? Site::factory()->create();
        $user->assignedSites()->attach($site->id);
        $line = $this->last(SystemLogAction::LINKS_CHANGED);
        $this->assertSame([null, ['assignedSites' => [$site->id]]], [$line->old_values, $line->new_values]);

        $user->syncRoles([UserRoleEnum::TECHNICIAN]);
        $line = $this->last(SystemLogAction::LINKS_CHANGED);
        $this->assertSame([$user->id, ['roles' => [UserRoleEnum::TECHNICIAN]]], [$line->subject_id, $line->new_values]);
    }

    public function test_a_job_acts_for_whoever_asked_and_otherwise_is_the_system_by_name(): void
    {
        $company = Company::query()->firstOrFail();
        AuditSource::running('App\\Jobs\\NightlyJob');
        $company->update(['headquarters' => 'Giza']);
        $line = $this->last(SystemLogAction::RECORD_UPDATED);
        $this->assertSame([null, 'NightlyJob'], [$line->actor_id, $line->metadata['source']]);

        Sanctum::actingAs($this->admin);
        $payload = Context::dehydrate();
        $this->app['auth']->forgetGuards();
        request()->setUserResolver(fn () => null);
        Context::hydrate($payload);
        $company->update(['headquarters' => 'Cairo']);
        $this->assertSame($this->admin->id, $this->last(SystemLogAction::RECORD_UPDATED)->actor_id);
    }

    public function test_only_the_super_admin_reads_the_log_whatever_a_role_was_given(): void
    {
        $manager = $this->person(UserRoleEnum::SITE_MANAGER);
        $manager->givePermissionTo('view system logs');
        Sanctum::actingAs($manager);
        $id = SystemLog::query()->value('id');
        foreach (['', "/$id", '/export'] as $address) {
            $this->getJson('/api/v1/system-logs'.$address)->assertForbidden();
        }

        // The card on the home page keeps to the work: no accounts, no sign-ins.
        SystemLog::query()->toBase()->delete();
        $manager->forceFill(['phone' => '01000000001'])->save();
        $this->assertSame(0, SystemLog::query()->forEveryone()->count());
        $this->assertSame(1, SystemLog::query()->count());
    }

    public function test_the_list_reads_in_words_and_filters(): void
    {
        Sanctum::actingAs($this->admin);
        $user = $this->person(UserRoleEnum::SUPERVISOR);
        $user->update(['status' => UserStatusEnum::SUSPENDED]);
        $company = Company::query()->firstOrFail();
        $company->update(['two_factor_required' => ! $company->two_factor_required]);

        $line = fn (string $query, string $language = 'en') => $this->getJson('/api/v1/system-logs?'.$query, ['Accept-Language' => $language, 'X-Client' => 'web'])->assertOk()->json('data.0');
        $status = $line("area=users&record=User&record_id={$user->id}&actor_id={$this->admin->id}");
        $this->assertSame($user->id, $status['subject']['id']);
        $this->assertSame([['field' => 'status', 'label' => 'Status', 'from' => 'Active', 'to' => 'Suspended']], $status['changes']);
        $this->assertSame('الحالة', $line("record=User&record_id={$user->id}", 'ar')['changes'][0]['label']);
        $this->assertSame('Two-step sign-in', $line('area=clients&company_id='.$company->id)['changes'][0]['label']);
        $this->assertSame($user->id, $line('search='.urlencode($status['subject']['name']))['subject']['id']);
        $this->assertNull($line('area=safety&start_date=2020-01-01&end_date=2020-01-02'));
        $this->getJson('/api/v1/system-logs?area=nothing')->assertStatus(422);

        $this->get('/api/v1/system-logs/export?area=users')->assertOk()->assertDownload();
        $export = $this->last(SystemLogAction::DATA_EXPORTED);
        $this->assertSame(['v1/system-logs/export', ['area' => 'users']], [$export->metadata['what'], $export->metadata['filters']]);
    }

    private function last(string $action): SystemLog
    {
        return SystemLog::query()->where('action', $action)->latest('id')->firstOrFail();
    }

    private function person(string $role): User
    {
        return User::query()->where('is_system', false)->role($role)->firstOrFail();
    }
}
