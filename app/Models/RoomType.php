<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $kost_id
 * @property string $name
 * @property int $price_per_month
 * @property int $total_rooms
 * @property int $available_rooms
 * @property string|null $notes
 * @property string $status
 * @property string|null $status_before_freeze
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'kost_id', 'name', 'price_per_month', 'total_rooms', 'available_rooms', 'notes', 'status',
    'status_before_freeze',
])]
class RoomType extends Model
{
    use HasUuids, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_month' => 'integer',
            'total_rooms' => 'integer',
            'available_rooms' => 'integer',
        ];
    }

    /**
     * Batasi tipe kamar yang boleh tampil di halaman detail dan difavoritkan:
     * tipe aktif, kost disetujui, pemilik aktif, tanpa syarat kamar tersedia.
     *
     * @param  Builder<RoomType>  $query
     */
    public function scopeTampilDetail(Builder $query): void
    {
        $query
            ->where('status', 'aktif')
            ->whereHas('kost', fn (Builder $kost) => $kost
                ->where('status', 'disetujui')
                ->whereHas('owner', fn (Builder $owner) => $owner->where('is_active', true)));
    }

    /**
     * @return BelongsTo<Kost, $this>
     */
    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    /**
     * @return HasMany<Photo, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    /**
     * @return BelongsToMany<Facility, $this>
     */
    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'room_type_facilities');
    }

    /**
     * @return BelongsToMany<Rule, $this>
     */
    public function rules(): BelongsToMany
    {
        return $this->belongsToMany(Rule::class, 'room_type_rules');
    }

    /**
     * @return BelongsToMany<Specification, $this>
     */
    public function specifications(): BelongsToMany
    {
        return $this->belongsToMany(Specification::class, 'room_type_specifications')
            ->withPivot('value');
    }

    /**
     * @return HasMany<Favorite, $this>
     */
    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }
}
