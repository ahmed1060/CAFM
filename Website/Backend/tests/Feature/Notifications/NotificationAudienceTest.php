<?php

namespace Tests\Feature\Notifications;

use App\Enums\CompanyTypeEnum;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportBatchType;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentTypeEnum;
use App\Enums\NotificationReferenceKindEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\CorrectiveWorkOrderCreated;
use App\Events\ImportBatchStatusUpdated;
use App\Events\NotificationEvent;
use App\Imports\IncidentTemplateImport;
use App\Imports\SiteTemplateImport;
use App\Jobs\SendDailySummaryNotifications;
use App\Listeners\NotificationListener;
use App\Listeners\SendCorrectiveWorkOrderCreatedNotifications;
use App\Mail\SparePartsRequestMail;
use App\Models\Company;
use App\Models\Department;
use App\Models\ImportBatch;
use App\Models\Incident;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use App\Services\CorrectiveWorkOrderService;
use App\Services\ImportBatchCompletionService;
use App\Services\IncidentService;
use App\Services\SiteService;
use App\Services\UserService;
use App\Services\WorkOrderService;
use App\Support\ActiveExists;
use App\Support\MaintenanceDepartment;
use App\Support\NotificationSettings;
use App\Support\PpmGenerationDigest;
use App\Support\SiteNotificationRecipients;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * P1-35 (plan 1.G): notifications follow who can act. Each test names the review finding it
 * closes.
 */
class NotificationAudienceTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Site $site;

    private Site $otherSite;

    private Department $maintenance;

    private Department $cleaning;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Event::fake([NotificationEvent::class]);
        Mail::fake();
        Carbon::setTestNow('2026-12-17 09:00:00');

        $this->company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = $this->makeSite('Gardenia');
        $this->otherSite = $this->makeSite('Lotus');
        $this->maintenance = Department::query()->findOrFail(MaintenanceDepartment::id($this->company->id));
        $this->cleaning = Department::query()->create([
            'company_id' => $this->company->id,
            'code' => 'CLN',
            'name' => ['en' => 'Cleaning', 'ar' => 'نظافة'],
            'active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- FRM-06: the site manager is a member of the site ----

    public function test_the_site_manager_of_a_new_site_becomes_its_member(): void
    {
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, sites: [], attributes: ['company_id' => $this->company->id, 'current_site_id' => null]);

        $site = Site::query()->create([
            'company_id' => $this->company->id,
            'name' => ['en' => 'Palm', 'ar' => 'Palm'],
            'status' => SiteStatusEnum::ACTIVE,
            'site_manager_id' => $manager->id,
        ]);

        $this->assertTrue($manager->fresh()->hasAccessToSite($site->id));
        $this->assertContains($manager->id, $this->recipientIds($site->id));
    }

    public function test_assigning_a_site_manager_adds_them_to_the_site(): void
    {
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, sites: [$this->otherSite->id], attributes: ['current_site_id' => $this->otherSite->id]);

        app(SiteService::class)->assignSiteManager($this->site, $manager->id);

        $this->assertTrue($manager->fresh()->hasAccessToSite($this->site->id));
    }

    public function test_only_a_site_manager_of_the_company_can_be_chosen(): void
    {
        $otherCompany = Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION]);
        $newManager = $this->makeUser(UserRoleEnum::SITE_MANAGER, sites: [], attributes: ['company_id' => $this->company->id, 'current_site_id' => null]);
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $outsider = $this->makeUser(UserRoleEnum::SITE_MANAGER, sites: [], attributes: ['company_id' => $otherCompany->id, 'current_site_id' => null]);

        $passes = fn (User $user) => Validator::make(
            ['site_manager_id' => $user->id],
            ['site_manager_id' => [ActiveExists::siteManager($this->company->id)]],
        )->passes();

        $this->assertTrue($passes($newManager), 'A site manager of a company with no sites yet can be chosen.');
        $this->assertFalse($passes($technician));
        $this->assertFalse($passes($outsider));
    }

    public function test_the_site_import_takes_only_a_site_manager_and_adds_them_to_the_site(): void
    {
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, sites: [], attributes: ['company_id' => $this->company->id, 'current_site_id' => null]);
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);

        $path = $this->spreadsheet('Sites', [
            ['S-OK', 'Imported OK', 'Imported OK', '', '', '', '', '', '', '', '', '', '', $manager->id],
            ['S-BAD', 'Imported Bad', 'Imported Bad', '', '', '', '', '', '', '', '', '', '', $technician->id],
        ]);

        try {
            $result = app(SiteTemplateImport::class)->import($path, ['company_id' => $this->company->id]);
        } finally {
            @unlink($path);
        }

        $this->assertCount(1, $result['created']);
        $this->assertCount(1, $result['errors']);
        $site = Site::query()->findOrFail($result['created'][0]['id']);
        $this->assertTrue($manager->fresh()->hasAccessToSite($site->id));
    }

    // ---- FRM-15: summaries reach only people who can open the site, with their departments ----

    public function test_a_company_admin_without_the_site_does_not_hear_about_it(): void
    {
        $here = $this->makeUser(UserRoleEnum::ADMIN);
        $elsewhere = $this->makeUser(UserRoleEnum::ADMIN, sites: [$this->otherSite->id], attributes: ['current_site_id' => $this->otherSite->id]);
        $supervisorByCurrentSite = $this->makeUser(UserRoleEnum::SUPERVISOR, sites: []);

        $ids = $this->recipientIds($this->site->id);

        $this->assertContains($here->id, $ids);
        $this->assertNotContains($elsewhere->id, $ids);
        $this->assertContains($supervisorByCurrentSite->id, $ids);
    }

    public function test_a_retried_summary_does_not_send_a_site_twice(): void
    {
        $this->site->update(['notification_settings' => ['daily_summary' => true]]);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $this->makeOrder(['created_at' => now()->subDay()]);

        // P1-37 (BE-13): a second run for the same day (a retry) skips the site already sent.
        (new SendDailySummaryNotifications())->handle();
        (new SendDailySummaryNotifications())->handle();

        $this->assertSame(1, $this->events()->filter(fn ($e) => $e->receiver->id === $supervisor->id)->count());
        $this->assertDatabaseHas('scheduled_summary_sends', [
            'kind' => \App\Support\NotificationSettings::KIND_DAILY_SUMMARY,
            'site_id' => $this->site->id,
            'period_start' => now()->subDay()->toDateString(),
        ]);
    }

    public function test_summaries_give_admins_and_supervisors_their_departments_and_site_managers_the_site(): void
    {
        $this->site->update(['notification_settings' => ['daily_summary' => true]]);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $admin = $this->makeUser(UserRoleEnum::ADMIN);
        $siteManager = $this->makeUser(UserRoleEnum::SITE_MANAGER, departments: []);
        $noDepartment = $this->makeUser(UserRoleEnum::SUPERVISOR, departments: []);

        $yesterday = ['created_at' => Carbon::parse('2026-12-16 10:00:00')];
        $this->makeOrder($yesterday);
        $this->makeOrder($yesterday);
        $this->makeOrder($yesterday + ['department_id' => $this->cleaning->id]);

        (new SendDailySummaryNotifications())->handle();

        $events = $this->events();
        $content = fn (User $user) => $events->first(fn ($e) => $e->receiver->id === $user->id)?->content['en'];

        $this->assertStringContainsString('Total requests</strong>: 2', (string) $content($supervisor));
        $this->assertStringContainsString('Total requests</strong>: 2', (string) $content($admin));
        $this->assertStringContainsString('Total requests</strong>: 3', (string) $content($siteManager));
        $this->assertNull($content($noDepartment), 'Someone with no department sees no figures.');
        $this->assertTrue($events->every(fn ($e) => $e->sender->id === User::systemAccountId()));
    }

    // ---- FRM-17: each work-order step tells the people who act next ----

    public function test_finished_work_tells_the_departments_supervisors(): void
    {
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $cleaningSupervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, departments: [$this->cleaning->id]);
        $order = $this->makeOrder(['status' => WorkOrderStatusEnum::IN_PROGRESS, 'assigned_to' => $technician->id]);
        WorkOrderMedia::query()->create(['work_order_id' => $order->id, 'file_url' => 'work-orders/x.png', 'uploaded_by' => $technician->id]);
        $this->actingAs($technician);

        app(CorrectiveWorkOrderService::class)->complete($order);

        $this->assertNotifiedOnly([$supervisor->id], 'Work order waiting for review');
        $this->assertNotContains($cleaningSupervisor->id, $this->receiverIds());
    }

    public function test_a_ppm_order_sent_to_review_tells_the_supervisors_too(): void
    {
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $order = $this->makeOrder(['status' => WorkOrderStatusEnum::IN_PROGRESS, 'assigned_to' => $technician->id]);
        $this->actingAs($technician);

        app(WorkOrderService::class)->complete($order);

        $this->assertNotifiedOnly([$supervisor->id], 'Work order waiting for review');
    }

    public function test_the_technician_taken_off_an_order_is_told(): void
    {
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $old = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $new = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $order = $this->makeOrder(['status' => WorkOrderStatusEnum::ASSIGNED, 'assigned_to' => $old->id]);
        $this->actingAs($supervisor);

        app(CorrectiveWorkOrderService::class)->assign($order, $new->id, $supervisor->id);

        $titles = $this->events()->mapWithKeys(fn ($e) => [$e->receiver->id => $this->titleOf($e)]);
        $this->assertSame('Work order moved to another technician', $titles[$old->id] ?? null);
        $this->assertSame('Corrective work order assigned', $titles[$new->id] ?? null);
    }

    public function test_work_sent_back_tells_the_technician_with_the_remarks(): void
    {
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $order = $this->makeOrder(['status' => WorkOrderStatusEnum::PENDING_REVIEW, 'assigned_to' => $technician->id, 'completed_at' => now()]);
        $this->actingAs($supervisor);

        app(CorrectiveWorkOrderService::class)->reassignSameTechnician($order, 'The leak is still there', $supervisor->id);

        $this->assertNotifiedOnly([$technician->id], 'Work order sent back to you');
        $this->assertStringContainsString('The leak is still there', $this->events()->first()->content['en']);
    }

    public function test_a_hold_and_a_close_tell_the_requester(): void
    {
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER);
        $reporter = $this->makeUser(UserRoleEnum::CLIENT_USER);
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $order = $this->makeOrder([
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'assigned_to' => $technician->id,
            'created_by' => $client->id,
            'reported_by' => $reporter->id,
        ]);
        $this->actingAs($technician);

        app(CorrectiveWorkOrderService::class)->setOnHold($order, 'Waiting for parts', 'Parts ordered');
        // CC-24: the supervisor hears too, because the technician can't resume it.
        $byTitle = $this->events()->groupBy(fn ($e) => $this->titleOf($e))->map(fn ($events) => $events->map(fn ($e) => $e->receiver->id)->sort()->values()->all())->all();
        $this->assertEquals([
            'Your request is on hold' => collect([$client->id, $reporter->id])->sort()->values()->all(),
            'Work is on hold' => [$supervisor->id],
        ], $byTitle);

        Event::fake([NotificationEvent::class]);
        $this->actingAs($supervisor);
        app(CorrectiveWorkOrderService::class)->setOnProgress($order->fresh());
        $this->assertNotifiedOnly([$technician->id], 'Work was resumed');

        Event::fake([NotificationEvent::class]);
        $order->refresh()->update(['status' => WorkOrderStatusEnum::PENDING_REVIEW, 'on_hold_started_at' => null, 'completed_at' => now()]);
        $this->actingAs($supervisor);
        app(CorrectiveWorkOrderService::class)->close($order->fresh());

        $this->assertNotifiedOnly([$client->id, $reporter->id], 'Your request is closed');
    }

    public function test_a_requester_who_closes_their_own_order_is_not_told(): void
    {
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $order = $this->makeOrder(['status' => WorkOrderStatusEnum::PENDING_REVIEW, 'created_by' => $supervisor->id, 'completed_at' => now()]);
        $this->actingAs($supervisor);

        app(CorrectiveWorkOrderService::class)->close($order);

        $this->assertSame([], $this->receiverIds());
    }

    public function test_a_spare_parts_request_tells_procurement_and_the_supervisors(): void
    {
        $this->company->update(['procurement_email' => 'procurement@example.test']);
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $order = $this->makeOrder(['status' => WorkOrderStatusEnum::IN_PROGRESS, 'assigned_to' => $technician->id]);
        $this->actingAs($technician);

        app(CorrectiveWorkOrderService::class)->createSparePartsRequest($order, ['part_name' => 'Valve', 'quantity' => 2, 'reason' => 'Broken']);

        $this->assertNotifiedOnly([$supervisor->id], 'Spare parts requested');
        Mail::assertQueued(SparePartsRequestMail::class, fn ($mail) => $mail->hasTo('procurement@example.test'));
    }

    // ---- FRM-19: SLA breach alerts ----

    public function test_a_missed_response_time_alerts_the_technician_and_supervisors_once(): void
    {
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $order = $this->makeOrder([
            'status' => WorkOrderStatusEnum::ASSIGNED,
            'assigned_to' => $technician->id,
            'target_response_at' => now()->subMinutes(10),
            'target_resolution_at' => now()->addHours(5),
        ]);

        $this->artisan('sla:alert-breaches')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$technician->id, $supervisor->id], $this->receiverIds());
        $this->assertTrue($this->events()->every(fn ($e) => $e->kind === NotificationSettings::KIND_SLA_BREACH && $this->titleOf($e) === 'Response time missed'));
        $this->assertNotNull($order->fresh()->sla_response_breach_notified_at);

        Event::fake([NotificationEvent::class]);
        $this->artisan('sla:alert-breaches')->assertSuccessful();
        $this->assertSame([], $this->receiverIds(), 'The same breach is not alerted twice.');
    }

    public function test_a_moved_deadline_can_be_alerted_again(): void
    {
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $order = $this->makeOrder([
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'assigned_to' => $technician->id,
            'responded_at' => now()->subHours(3),
            'target_resolution_at' => now()->subMinutes(5),
        ]);
        $this->artisan('sla:alert-breaches')->assertSuccessful();
        $this->assertNotNull($order->fresh()->sla_resolution_breach_notified_at);

        $order->fresh()->update(['target_resolution_at' => now()->addHour()]);
        $this->assertNull($order->fresh()->sla_resolution_breach_notified_at);

        Carbon::setTestNow(now()->addHours(2));
        Event::fake([NotificationEvent::class]);
        $this->artisan('sla:alert-breaches')->assertSuccessful();
        $this->assertSame([$technician->id], $this->receiverIds());
    }

    public function test_work_on_hold_or_at_a_site_with_alerts_off_is_not_alerted(): void
    {
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $this->otherSite->update(['notification_settings' => ['sla_breach_alerts' => false]]);
        $onHold = $this->makeOrder([
            'status' => WorkOrderStatusEnum::ON_HOLD,
            'assigned_to' => $technician->id,
            'on_hold_started_at' => now()->subHour(),
            'target_resolution_at' => now()->subMinutes(5),
        ]);
        $alertsOff = $this->makeOrder([
            'site_id' => $this->otherSite->id,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'assigned_to' => $technician->id,
            'target_resolution_at' => now()->subMinutes(5),
        ]);

        $this->artisan('sla:alert-breaches')->assertSuccessful();

        $this->assertSame([], $this->receiverIds());
        $this->assertNull($onHold->fresh()->sla_resolution_breach_notified_at);
        $this->assertNotNull($alertsOff->fresh()->sla_resolution_breach_notified_at, 'Turning alerts on later does not replay old breaches.');
    }

    // ---- FRM-22: incidents ----

    public function test_a_new_incident_tells_admins_too_and_opens_as_an_incident(): void
    {
        $reporter = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $admin = $this->makeUser(UserRoleEnum::ADMIN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);

        $incident = app(IncidentService::class)->create($this->incidentData(['reported_by_id' => $reporter->id]));

        $this->assertEqualsCanonicalizing([$admin->id, $supervisor->id], $this->receiverIds());

        $kind = (new \ReflectionMethod(NotificationListener::class, 'referenceKindFromType'))
            ->invoke(app(NotificationListener::class), Incident::class, $incident);
        $this->assertSame(NotificationReferenceKindEnum::INCIDENT, $kind);
    }

    public function test_an_incident_import_sends_one_summary_per_site(): void
    {
        Event::fake([NotificationEvent::class, ImportBatchStatusUpdated::class]);
        $importer = $this->makeUser(UserRoleEnum::ADMIN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $type = IncidentTypeEnum::all()[0];
        $row = fn (string $title) => [$title, $type, IncidentClassificationEnum::all()[0], IncidentSeverityEnum::all()[0]];
        $path = $this->spreadsheet('Incidents', [$row('Slip one'), $row('Slip two'), $row('Slip three')]);

        try {
            $result = app(IncidentTemplateImport::class)->import($path, ['site_id' => $this->site->id, 'reported_by_id' => $importer->id]);
        } finally {
            @unlink($path);
        }
        $this->assertCount(3, $result['created']);
        $this->assertSame([], $this->receiverIds(), 'No push for each row.');

        $batch = ImportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $importer->id,
            'type' => ImportBatchType::INCIDENTS,
            'status' => ImportBatchStatus::PROCESSING,
            'options' => ['site_id' => $this->site->id, 'reported_by_id' => $importer->id],
        ]);
        app(ImportBatchCompletionService::class)->complete($batch, $result);

        $this->assertSame([$supervisor->id], $this->receiverIds());
        $this->assertStringContainsString('3 incidents were imported', $this->events()->first()->content['en']);
    }

    // ---- helpers ----

    // ---- Every notification is written in English and Arabic ----

    public function test_an_assignment_is_told_in_both_languages(): void
    {
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $other = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $corrective = $this->makeOrder();
        $ppm = $this->makeOrder(['work_order_type' => WorkOrderTypeEnum::PPM]);

        app(CorrectiveWorkOrderService::class)->assign($corrective, $technician->id, $supervisor->id);
        app(CorrectiveWorkOrderService::class)->reassign($corrective->fresh(), $other->id, $supervisor->id);
        app(WorkOrderService::class)->assign($ppm, $technician->id, $supervisor->id);
        app(WorkOrderService::class)->reassign($ppm->fresh(), $other->id, $supervisor->id);

        $this->assertNotEmpty($this->events());
        $this->assertBothLanguages();
    }

    public function test_requests_accounts_incidents_and_ppm_notices_are_told_in_both_languages(): void
    {
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $admin = $this->makeUser(UserRoleEnum::ADMIN);
        $order = $this->makeOrder();

        (new SendCorrectiveWorkOrderCreatedNotifications())->handle(new CorrectiveWorkOrderCreated($order, null));
        app(IncidentService::class)->create($this->incidentData(['reported_by_id' => $supervisor->id]));
        app(IncidentService::class)->notifyImported(Incident::query()->pluck('id')->map(fn ($id) => (int) $id)->all(), null);
        $digest = new PpmGenerationDigest();
        $digest->add($order);
        $digest->send($admin);
        $this->actingAs($admin);
        foreach ([UserStatusEnum::SUSPENDED, UserStatusEnum::ACTIVE, UserStatusEnum::INACTIVE] as $status) {
            app(UserService::class)->updateUser($supervisor->fresh(), ['status' => $status]);
        }

        $titles = $this->events()->map(fn (NotificationEvent $event) => $this->titleOf($event))->unique()->values()->all();
        foreach ([
            'New corrective request created', 'New incident reported', 'Incidents imported', 'New PPM work orders',
            'Your account status was suspended', 'Your account status was activated', 'Your account status was deactivated',
        ] as $title) {
            $this->assertContains($title, $titles);
        }
        $this->assertBothLanguages();
    }

    /** Every event sent so far has its own Arabic title and text. */
    private function assertBothLanguages(): void
    {
        foreach ($this->events() as $event) {
            foreach ([$event->title, $event->content] as $text) {
                $this->assertIsArray($text);
                $this->assertNotSame('', trim($text['en']));
                $this->assertMatchesRegularExpression('/\p{Arabic}/u', $text['ar']);
            }
        }
    }

    /**
     * @param  list<int>  $ids
     */
    private function assertNotifiedOnly(array $ids, string $title): void
    {
        $this->assertEqualsCanonicalizing($ids, $this->receiverIds());
        $this->assertTrue($this->events()->every(fn ($e) => $this->titleOf($e) === $title), 'Every notification is "'.$title.'".');
    }

    /**
     * @return Collection<int, NotificationEvent>
     */
    private function events(): Collection
    {
        return Event::dispatched(NotificationEvent::class)->map(fn ($args) => $args[0])->values();
    }

    /**
     * @return list<int>
     */
    private function receiverIds(): array
    {
        return $this->events()->map(fn ($e) => (int) $e->receiver->id)->values()->all();
    }

    private function titleOf(NotificationEvent $event): string
    {
        return is_array($event->title) ? (string) $event->title['en'] : (string) $event->title;
    }

    /**
     * @return list<int>
     */
    private function recipientIds(int $siteId): array
    {
        return SiteNotificationRecipients::queryForSite($siteId)->pluck('users.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * @param  list<int>|null  $sites
     * @param  list<int>|null  $departments
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(string $role, ?array $sites = null, ?array $departments = null, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'current_site_id' => $this->site->id,
            'status' => UserStatusEnum::ACTIVE,
        ], $attributes));
        $user->assignRole($role);
        foreach ($sites ?? [$this->site->id] as $siteId) {
            $user->assignedSites()->syncWithoutDetaching([$siteId => ['joined_at' => now()]]);
        }
        $user->assignedDepartments()->syncWithoutDetaching($departments ?? [$this->maintenance->id]);

        return $user;
    }

    private function makeSite(string $name): Site
    {
        return Site::query()->create([
            'company_id' => $this->company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOrder(array $overrides = []): WorkOrder
    {
        $createdAt = $overrides['created_at'] ?? null;
        unset($overrides['created_at']);

        $order = WorkOrder::query()->create(array_merge([
            'site_id' => $this->site->id,
            'department_id' => $this->maintenance->id,
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'P1-35 test',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => User::factory()->create(['status' => UserStatusEnum::INACTIVE])->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
        ], $overrides));

        if ($createdAt !== null) {
            $order->forceFill(['created_at' => $createdAt])->saveQuietly();
        }

        return $order;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function incidentData(array $overrides = []): array
    {
        return array_merge([
            'site_id' => $this->site->id,
            'title' => 'Slip in the lobby',
            'type' => IncidentTypeEnum::all()[0],
            'classification' => IncidentClassificationEnum::all()[0],
            'severity' => IncidentSeverityEnum::all()[0],
        ], $overrides);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function spreadsheet(string $sheetName, array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetName);
        $sheet->fromArray(['header'], null, 'A1');
        foreach ($rows as $i => $row) {
            $sheet->fromArray($row, null, 'A'.($i + 2), true);
        }

        $path = tempnam(sys_get_temp_dir(), 'p135').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
