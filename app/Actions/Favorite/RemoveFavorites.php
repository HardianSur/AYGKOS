<?php

namespace App\Actions\Favorite;

use App\Models\User;

class RemoveFavorites
{
    /**
     * Hapus sekumpulan favorit milik satu Customer dalam satu query.
     *
     * @param  array<int, string>  $ids
     */
    public function handle(User $user, array $ids): int
    {
        return $user->favorites()->whereIn('id', $ids)->delete();
    }
}
