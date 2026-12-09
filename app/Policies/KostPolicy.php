<?php

namespace App\Policies;

use App\Models\Kost;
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
     * Determine whether the user may update a kost they own.
     */
    public function update(User $user, Kost $kost): bool
    {
        return $this->canManageOwnedKost($user, $kost)
            && $kost->deletion_requested_at === null;
    }

    /**
     * Determine whether the user may deactivate a kost they own.
     */
    public function deactivate(User $user, Kost $kost): bool
    {
        return $this->canManageOwnedKost($user, $kost)
            && $kost->deletion_requested_at === null;
    }

    /**
     * Determine whether the user may activate a kost they own.
     */
    public function activate(User $user, Kost $kost): bool
    {
        return $this->canManageOwnedKost($user, $kost)
            && $kost->deletion_requested_at === null;
    }

    /**
     * Determine whether the user may delete a kost they own.
     */
    public function delete(User $user, Kost $kost): bool
    {
        return $this->canManageOwnedKost($user, $kost)
            && in_array($kost->status, ['menunggu_verifikasi', 'ditolak', 'nonaktif'], true)
            && $kost->deletion_requested_at === null;
    }

    /**
     * Determine whether the user may request deletion for a kost they own.
     */
    public function requestDeletion(User $user, Kost $kost): bool
    {
        return $this->canManageOwnedKost($user, $kost)
            && $kost->deletion_requested_at === null;
    }

    /**
     * Determine whether the user may cancel a deletion request for a kost they own.
     */
    public function cancelDeletion(User $user, Kost $kost): bool
    {
        return $this->canManageOwnedKost($user, $kost)
            && $kost->deletion_requested_at !== null;
    }

    /**
     * Determine whether the user may resubmit a rejected kost they own.
     */
    public function resubmit(User $user, Kost $kost): bool
    {
        return $this->canManageOwnedKost($user, $kost)
            && $kost->deletion_requested_at === null;
    }

    /**
     * Determine whether the user may decide a deletion request as admin.
     */
    public function reviewDeletion(User $user): bool
    {
        return $this->canReviewKosts($user);
    }

    /**
     * An active Admin may review submissions. Email verification is handled by
     * the route middleware, so it is not checked twice here.
     */
    private function canReviewKosts(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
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

    private function canManageOwnedKost(User $user, Kost $kost): bool
    {
        return $this->canManageKosts($user) && $kost->owner_id === $user->id;
    }
}
