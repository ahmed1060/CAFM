<?php

namespace App\Repositories;

use App\Models\DeviceToken;

class DeviceTokenRepository extends BaseRepository
{
    public function model(): string
    {
        return DeviceToken::class;
    }
}
