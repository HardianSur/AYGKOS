<?php

namespace App\Actions\Notification;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;

class NotifyAdmins
{
    /**
     * @return Collection<int, Notification>
     */
    public function handle(string $type, string $message, ?string $referenceType = null, ?string $referenceId = null): Collection
    {
        $notifications = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->whereIn('name', ['admin', 'super_admin']))
            ->orderBy('id')
            ->get()
            ->map(fn (User $admin): Notification => $admin->notifications()->create([
                'type' => $type,
                'message' => $message,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]));

        return $notifications->values();
    }
}
