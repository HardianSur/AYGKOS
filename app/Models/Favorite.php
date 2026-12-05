<?php

namespace App\Models;

use Database\Factories\FavoriteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $user_id
 * @property string $room_type_id
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'room_type_id'])]
class Favorite extends Model
{
    /** @use HasFactory<FavoriteFactory> */
    use HasFactory, HasUuids;

    /**
     * Favorit sekali tulis: menghapus lalu menambah lagi membuat baris baru.
     */
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Status ketersediaan tipe kamar saat baris ini dibaca.
     *
     * Dihitung di PHP dari relasi yang sudah dimuat: `roomType` dan
     * `roomType.kost.owner` wajib eager load agar tidak menjadi N+1.
     *
     * @return 'tersedia'|'penuh'|'tidak_tersedia'
     */
    public function availabilityStatus(): string
    {
        $roomType = $this->roomType;
        $kost = $roomType?->kost;

        if (
            $roomType === null
            || $roomType->trashed()
            || $roomType->status !== 'aktif'
            || $kost === null
            || $kost->trashed()
            || $kost->status !== 'disetujui'
            || $kost->owner?->is_active !== true
        ) {
            return 'tidak_tersedia';
        }

        return $roomType->available_rooms > 0 ? 'tersedia' : 'penuh';
    }

    /**
     * Id favorit milik pengguna untuk sekumpulan tipe kamar, satu query untuk
     * seluruh kartu pada halaman.
     *
     * @param  array<int, string>  $roomTypeIds
     * @return array<string, string>
     */
    public static function idsByRoomType(?User $user, array $roomTypeIds): array
    {
        if ($user === null || $roomTypeIds === []) {
            return [];
        }

        return $user->favorites()
            ->whereIn('room_type_id', $roomTypeIds)
            ->pluck('id', 'room_type_id')
            ->all();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Tipe kamar yang difavoritkan, termasuk yang sudah dihapus lunak.
     *
     * @return BelongsTo<RoomType, $this>
     */
    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class)->withTrashed();
    }
}
