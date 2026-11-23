<?php

namespace App\Repositories;

use App\Models\Notification;

class NotificationRepository extends BaseRepository
{
    public function model(): string
    {
        return Notification::class;
    }
}
