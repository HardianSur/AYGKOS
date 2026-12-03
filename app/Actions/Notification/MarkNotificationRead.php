<?php

namespace App\Actions\Notification;

use App\Models\Notification;
use App\Models\User;

class MarkNotificationRead
{
    public function handle(User $user, string $id): Notification
    {
        $notification = $user->notifications()->findOrFail($id);

        $notification->read_at ??= now();
        $notification->save();

        return $notification;
    }
}
