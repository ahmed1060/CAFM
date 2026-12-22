<?php

namespace Database\Seeders;

use App\Enums\NotificationStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Str;

class NotificationSeeder extends DemoSeeder
{
    public function run(): void
    {
        $this->ensureNotProduction();

        // Ensure a predictable local dev user exists (so you can login + test Reverb private channels).
        $user = User::query()->where('email', 'superadmin@tameer.com')->first();
        if (! $user) {
            $password = Str::password(24, symbols: false);
            $user = User::query()->create([
                'first_name' => 'Super',
                'middle_name' => null,
                'last_name' => 'Admin',
                'email' => 'superadmin@tameer.com',
                'phone' => '+201000000000',
                'password' => $password,
                'status' => UserStatusEnum::ACTIVE,
            ]);
            $user->assignRole(UserRoleEnum::SUPER_ADMIN);
            $this->command?->line('Temporary password for '.$user->email.': '.$password);
        }

        // Create a few visible notifications.
        Notification::query()->create([
            'user_id' => $user->id,
            'title' => ['en' => 'Welcome', 'ar' => 'Welcome'],
            'content' => ['en' => 'Your local dev notifications are working.', 'ar' => 'Your local dev notifications are working.'],
            'status' => NotificationStatusEnum::VISIBLE,
            'is_global' => false,
            'delivery_statuses' => [
                'database' => true,
            ],
        ]);

        Notification::query()->create([
            'user_id' => $user->id,
            'title' => ['en' => 'Import status', 'ar' => 'Import status'],
            'content' => ['en' => 'When an import starts/finishes, you will receive realtime updates on import-batches.{userId}.', 'ar' => 'When an import starts/finishes, you will receive realtime updates on import-batches.{userId}.'],
            'status' => NotificationStatusEnum::VISIBLE,
            'is_global' => false,
            'delivery_statuses' => [
                'database' => true,
            ],
        ]);

        Notification::query()->create([
            'user_id' => $user->id,
            'title' => ['en' => 'Global notice', 'ar' => 'Global notice'],
            'content' => ['en' => 'This is a global notification (shows for all users).', 'ar' => 'This is a global notification (shows for all users).'],
            'status' => NotificationStatusEnum::VISIBLE,
            'is_global' => true,
            'delivery_statuses' => [
                'database' => true,
            ],
        ]);
    }
}
