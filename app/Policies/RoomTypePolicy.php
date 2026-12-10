<?php

namespace App\Policies;

use App\Models\Kost;
use App\Models\RoomType;
use App\Models\User;

class RoomTypePolicy
{
    /**
     * Determine whether the user may manage the room types of a kost.
     */
    public function viewAny(User $user, Kost $kost): bool
    {
        return $this->ownsKost($user, $kost);
    }

    /**
     * Determine whether the user may add a room type to a kost.
     */
    public function create(User $user, Kost $kost): bool
    {
        return $this->ownsKost($user, $kost)
            && $kost->deletion_requested_at === null;
    }

    /**
     * Determine whether the user may edit a room type.
     */
    public function update(User $user, RoomType $roomType): bool
    {
        return $this->ownsEditableRoomType($user, $roomType);
    }

    /**
     * Determine whether the user may delete a room type.
     */
    public function delete(User $user, RoomType $roomType): bool
    {
        return $this->ownsEditableRoomType($user, $roomType);
    }

    /**
     * Determine whether the user may activate or deactivate a room type.
     */
    public function changeStatus(User $user, RoomType $roomType): bool
    {
        return $this->ownsEditableRoomType($user, $roomType);
    }

    private function ownsEditableRoomType(User $user, RoomType $roomType): bool
    {
        $kost = $roomType->kost;

        if (! $kost instanceof Kost || $kost->deletion_requested_at !== null) {
            return false;
        }

        return $this->ownsKost($user, $kost);
    }

    private function ownsKost(User $user, Kost $kost): bool
    {
        return $user->is_active
            && $user->isPemilikKost()
            && $user->hasVerifiedIdentity()
            && $kost->owner_id === $user->id;
    }
}
