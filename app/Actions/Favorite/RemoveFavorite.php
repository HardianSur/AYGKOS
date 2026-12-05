<?php

namespace App\Actions\Favorite;

use App\Models\Favorite;

class RemoveFavorite
{
    /**
     * Hapus baris favorit secara permanen, bukan soft delete.
     */
    public function handle(Favorite $favorite): void
    {
        $favorite->delete();
    }
}
