<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    if (! $user instanceof User) {
        return false;
    }

    $channelUserId = (int) $id;

    if ((int) $user->id === $channelUserId) {
        return true;
    }

    if ($user->isSuperAdmin()) {
        return true;
    }

    return false;
});

Broadcast::channel('import-batches.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
