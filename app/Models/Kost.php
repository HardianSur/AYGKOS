<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $owner_id
 * @property string|null $reviewed_by
 * @property string $name
 * @property string $address
 * @property string $city
 * @property string $latitude
 * @property string $longitude
 * @property string $type
 * @property string|null $description
 * @property string $status
 * @property string|null $status_reason
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $deletion_requested_at
 * @property string|null $deletion_request_id
 * @property string|null $deletion_reason
 * @property string|null $deletion_rejection_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'owner_id', 'reviewed_by', 'name', 'address', 'city', 'latitude', 'longitude',
    'type', 'description', 'status', 'status_reason', 'reviewed_at',
    'deletion_requested_at', 'deletion_request_id', 'deletion_reason', 'deletion_rejection_reason',
])]
class Kost extends Model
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
            'reviewed_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
        ];
    }

    /**
     * Batasi ke kost yang boleh dipilih pada katalog, termasuk kost yang penuh.
     *
     * Aduan harus tetap dapat menyebut kost yang kamarnya sudah habis, jadi
     * ketersediaan kamar tidak menjadi syarat di sini.
     *
     * @param  Builder<Kost>  $query
     */
    public function scopeTampilKatalog(Builder $query): void
    {
        $query
            ->where('status', 'disetujui')
            ->whereHas('owner', fn ($owner) => $owner->where('is_active', true));
    }

    /**
     * Batasi ke kost yang boleh tampil di hasil pencarian publik.
     *
     * Landing sengaja tidak memakai scope ini: landing masih menampilkan kost
     * tanpa kamar tersedia.
     *
     * @param  Builder<Kost>  $query
     */
    public function scopeTampilPublik(Builder $query): void
    {
        $query
            ->tampilKatalog()
            ->whereHas('roomTypes', fn ($roomType) => $roomType
                ->where('status', 'aktif')
                ->where('available_rooms', '>', 0));
    }

    /**
     * Subquery agregat tipe kamar aktif, dipakai bersama sebagai kolom,
     * syarat filter, dan kunci urutan supaya angka yang tampil dan angka yang
     * disaring tidak mungkin berbeda. Query builder menerima closure ini
     * sebagai subquery (`where`, `orderBy`, `addSelect`), jadi satu definisi
     * cukup.
     *
     * @return array{min_price: Closure(QueryBuilder): QueryBuilder, available_rooms: Closure(QueryBuilder): QueryBuilder, cheapest_id: Closure(QueryBuilder): QueryBuilder}
     */
    public static function activeRoomTypeAggregates(): array
    {
        $aktif = fn (QueryBuilder $query): QueryBuilder => $query
            ->from('room_types')
            ->whereColumn('room_types.kost_id', 'kosts.id')
            ->where('room_types.status', 'aktif')
            ->whereNull('room_types.deleted_at');

        return [
            'min_price' => fn (QueryBuilder $query): QueryBuilder => $aktif($query)
                ->selectRaw('min(room_types.price_per_month)'),
            'available_rooms' => fn (QueryBuilder $query): QueryBuilder => $aktif($query)
                ->selectRaw('coalesce(sum(room_types.available_rooms), 0)'),
            // Tipe kamar yang harganya tampil sebagai "mulai" pada kartu; aksi
            // favorit di kartu menyimpan tipe ini karena favorit milik tipe kamar.
            'cheapest_id' => fn (QueryBuilder $query): QueryBuilder => $aktif($query)
                ->select('room_types.id')
                ->orderBy('room_types.price_per_month')
                ->orderBy('room_types.id')
                ->limit(1),
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<Photo, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    /**
     * @return HasMany<RoomType, $this>
     */
    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class);
    }

    /**
     * @return HasMany<KostDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(KostDocument::class);
    }

    /**
     * @return BelongsToMany<Facility, $this>
     */
    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'kost_facilities');
    }

    /**
     * @return BelongsToMany<Rule, $this>
     */
    public function kostRules(): BelongsToMany
    {
        return $this->belongsToMany(Rule::class, 'kost_rules');
    }

    /**
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}
