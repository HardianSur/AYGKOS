<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Only an active Admin or Super Admin may browse the account list.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    /**
     * Only an active Super Admin may create a new Admin account.
     */
    public function createAdmin(User $actor): bool
    {
        return $actor->is_active && $actor->isSuperAdmin();
    }

    /**
     * Decide whether the actor may toggle the target account's active status.
     *
     * Matrix:
     *
     *   actor          customer/owner   admin   super_admin
     *   admin                 yes         no          no
     *   super_admin           yes        yes          no
     *
     * Two extra guards apply: nobody may change their own account, and no one
     * may change a Super Admin. Refusing every Super Admin, rather than
     * counting the last active one, keeps the rule query-free and free of
     * races between concurrent requests.
     */
    public function updateStatus(User $actor, User $target): bool
    {
        if (! $actor->is_active || ! $actor->isAdmin()) {
            return false;
        }

        if ($actor->is($target)) {
            return false;
        }

        if ($target->isSuperAdmin()) {
            return false;
        }

        if ($target->isAdmin()) {
            return $actor->isSuperAdmin();
        }

        return true;
    }
}
