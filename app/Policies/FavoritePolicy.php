<?php

namespace App\Policies;

use App\Models\Favorite;
use App\Models\User;

class FavoritePolicy
{
    /**
     * Determine whether the user may see the favorite list.
     */
    public function viewAny(User $user): bool
    {
        return $this->isCustomer($user);
    }

    /**
     * Determine whether the user may add a favorite.
     */
    public function create(User $user): bool
    {
        return $this->isCustomer($user);
    }

    /**
     * Determine whether the user may remove the favorite.
     */
    public function delete(User $user, Favorite $favorite): bool
    {
        return $this->isCustomer($user) && $favorite->user_id === $user->id;
    }

    /**
     * Determine whether the user may remove several favorites at once.
     */
    public function deleteAny(User $user): bool
    {
        return $this->isCustomer($user);
    }

    private function isCustomer(User $user): bool
    {
        return $user->is_active && $user->role?->name === 'customer';
    }
}
