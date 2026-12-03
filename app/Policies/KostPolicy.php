<?php

namespace App\Policies;

use App\Models\User;

class KostPolicy
{
    /**
     * Determine whether the user may see their own kost list.
     */
    public function viewAny(User $user): bool
    {
        return $this->canManageKosts($user);
    }

    /**
     * Determine whether the user may see the admin verification list.
     *
     * This is the Admin path, separate from the owner path above.
     */
    public function viewAnyAsAdmin(User $user): bool
    {
        return $this->canReviewKosts($user);
    }

    /**
     * Determine whether the user may inspect a kost during verification.
     *
     * This is the Admin path, separate from the owner path above.
     */
    public function viewAsAdmin(User $user): bool
    {
        return $this->canReviewKosts($user);
    }

    /**
     * Determine whether the user may decide a kost verification.
     *
     * The route middleware already checks the role, but the ability is the
     * last gate that keeps a non-admin away from a decision.
     */
    public function reviewAsAdmin(User $user): bool
    {
        return $this->canReviewKosts($user);
    }

    /**
     * Determine whether the user may submit a new kost.
     */
    public function create(User $user): bool
    {
        return $this->canManageKosts($user);
    }

    /**
     * An active Admin may review submissions. Email verification is handled by
     * the route middleware, so it is not checked twice here.
     */
    private function canReviewKosts(User $user): bool
    {
        return $user->is_active && $user->role?->name === 'admin';
    }

    /**
     * A kost owner must be active and have verified their identity.
     */
    private function canManageKosts(User $user): bool
    {
        return $user->is_active
            && $user->isPemilikKost()
            && $user->hasVerifiedIdentity();
    }
}
