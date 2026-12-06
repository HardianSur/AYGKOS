<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    /**
     * Determine whether the user may submit a complaint.
     */
    public function create(User $user): bool
    {
        return $this->canSubmit($user);
    }

    /**
     * Determine whether the user may see their own complaint history.
     */
    public function viewAny(User $user): bool
    {
        return $this->canSubmit($user);
    }

    /**
     * Determine whether the user may open one complaint.
     *
     * The complainant owns the row; an Admin uses the separate admin
     * abilities instead of this one.
     */
    public function view(User $user, Complaint $complaint): bool
    {
        return $complaint->user_id === $user->id && $this->canSubmit($user);
    }

    /**
     * Determine whether the user may see the admin complaint queue.
     */
    public function viewAnyAsAdmin(User $user): bool
    {
        return $this->canHandle($user);
    }

    /**
     * Determine whether the user may inspect a complaint as an Admin.
     */
    public function viewAsAdmin(User $user): bool
    {
        return $this->canHandle($user);
    }

    /**
     * Determine whether the user may change a complaint's status and response.
     */
    public function respondAsAdmin(User $user): bool
    {
        return $this->canHandle($user);
    }

    /**
     * Customer and Pemilik Kost must be active and have verified their identity.
     */
    private function canSubmit(User $user): bool
    {
        return $user->is_active
            && in_array($user->role?->name, ['customer', 'pemilik_kost'], true)
            && $user->hasVerifiedIdentity();
    }

    /**
     * An active Admin may handle complaints.
     */
    private function canHandle(User $user): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && $user->hasVerifiedIdentity();
    }
}
