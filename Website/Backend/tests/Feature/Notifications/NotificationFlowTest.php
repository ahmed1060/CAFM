<?php

namespace Tests\Feature\Notifications;

use App\Events\NotificationEvent;
use App\Models\User;
use App\Support\NotificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_event_creates_database_notification(): void
    {
        $receiver = User::factory()->create();
        $sender = User::factory()->create();

        event(new NotificationEvent(
            receiver: $receiver,
            sender: $sender,
            title: 'Test title',
            content: 'Test content'
        ));

        // The title is stored per language; a plain string is saved in both.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $receiver->id,
            'title->en' => 'Test title',
            'title->ar' => 'Test title',
        ]);
    }

    public function test_notification_respects_site_notification_settings_for_email_and_push(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();

        // Create a fake site/company context for the receiver.
        $company = \App\Models\Company::query()->create([
            'name' => 'A',
            'type' => 1,
            'notification_settings' => [
                'email' => false,
                'push' => false,
                'sla_breach_alerts' => true,
                'daily_summary' => true,
                'weekly_report' => true,
            ],
        ]);

        $site = \App\Models\Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => 1,
            'notification_settings' => $company->notification_settings,
        ]);

        $receiver->update(['current_site_id' => $site->id]);

        event(new NotificationEvent(
            receiver: $receiver,
            sender: $sender,
            title: 'Test title',
            content: 'Test content',
            reference: $site,
            sendEmail: true,
            kind: NotificationSettings::KIND_DAILY_SUMMARY,
        ));

        // Database notification is always created.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $receiver->id,
        ]);

        // Delivery statuses should show email/push blocked.
        $row = \App\Models\Notification::query()->where('user_id', $receiver->id)->latest('id')->first();
        $this->assertNotNull($row);
        $this->assertIsArray($row->delivery_statuses);
        $this->assertSame(false, $row->delivery_statuses[(string) \App\Enums\NotificationChannelsEnum::EMAIL] ?? null);
        $this->assertSame(false, $row->delivery_statuses[(string) \App\Enums\NotificationChannelsEnum::APP] ?? null);
    }
}
