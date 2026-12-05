<?php

namespace App\Http\Requests\Search;

use App\Models\Facility;
use App\Models\Rule as KostRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SearchKostsRequest extends FormRequest
{
    /**
     * Nilai `urut` yang didukung halaman pencarian.
     *
     * @var array<int, string>
     */
    private const SORTS = ['terdekat', 'termurah', 'termahal', 'terbaru'];

    /**
     * Pilihan radius maksimum pencarian dalam kilometer.
     *
     * @var array<int, int>
     */
    private const RADIUS_OPTIONS = [1, 2, 3, 5, 10];

    /**
     * Radius bawaan ketika pengguna tidak memilih jarak.
     */
    private const DEFAULT_RADIUS_KM = 1;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Halaman pencarian adalah GET, jadi redirect balik ke URL yang sama akan
     * berputar tanpa henti. Jawab langsung 422 supaya parameter yang salah
     * terlihat jelas alih-alih halaman yang seolah berhasil.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'message' => 'Parameter pencarian tidak valid.',
                'errors' => $validator->errors(),
            ], 422),
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lokasi' => ['nullable', 'string', 'max:255'],
            'kota' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'harga_min' => [
                'nullable', 'integer', 'min:0',
                // `lte` hanya bila batas atas ada: tanpa harga_max, perbandingan
                // terhadap null selalu gagal dan menolak pencarian satu batas.
                ...($this->filled('harga_max') ? ['lte:harga_max'] : []),
            ],
            'harga_max' => ['nullable', 'integer', 'min:0'],
            'tipe' => ['nullable', Rule::in(['putra', 'putri', 'campur'])],
            'urut' => ['nullable', Rule::in(self::SORTS)],
            'radius' => ['nullable', 'integer', Rule::in(self::RADIUS_OPTIONS)],
            'tersedia' => ['nullable', 'boolean'],
            'fasilitas_umum' => ['nullable', 'array', 'max:20'],
            'fasilitas_umum.*' => ['uuid', 'distinct'],
            'fasilitas_kamar' => ['nullable', 'array', 'max:20'],
            'fasilitas_kamar.*' => ['uuid', 'distinct'],
            'aturan_kost' => ['nullable', 'array', 'max:20'],
            'aturan_kost.*' => ['uuid', 'distinct'],
            'aturan_kamar' => ['nullable', 'array', 'max:20'],
            'aturan_kamar.*' => ['uuid', 'distinct'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Cocokkan setiap ID grup dengan master yang sesuai. Satu query per tabel,
     * bukan satu query per grup atau per ID, supaya filter panjang tetap murah.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $groups = [
                    'fasilitas_umum' => [Facility::class, 'umum'],
                    'fasilitas_kamar' => [Facility::class, 'kamar'],
                    'aturan_kost' => [KostRule::class, 'kost'],
                    'aturan_kamar' => [KostRule::class, 'kamar'],
                ];

                /** @var array<class-string<Model>, array<string, array{scope: string, ids: array<int, string>}>> $byModel */
                $byModel = [];

                foreach ($groups as $key => [$model, $scope]) {
                    // ID yang bukan UUID sudah dilaporkan aturan `uuid`, dan
                    // PostgreSQL menolak teks itu sebagai uuid, jadi saring dulu.
                    $ids = array_filter(
                        (array) $this->input($key),
                        fn (mixed $id): bool => is_string($id) && Str::isUuid($id),
                    );

                    if ($ids !== []) {
                        $byModel[$model][$key] = ['scope' => $scope, 'ids' => $ids];
                    }
                }

                foreach ($byModel as $model => $byKey) {
                    /** @var array<string, string> $known id => scope */
                    $known = $model::query()
                        ->whereIn('id', array_merge(...array_column($byKey, 'ids')))
                        ->pluck('scope', 'id')
                        ->all();

                    foreach ($byKey as $key => $group) {
                        foreach ($group['ids'] as $index => $id) {
                            if (($known[$id] ?? null) !== $group['scope']) {
                                $validator->errors()->add(
                                    "{$key}.{$index}",
                                    'Pilihan filter tidak ada pada master dengan scope yang sesuai.',
                                );
                            }
                        }
                    }
                }
            },
        ];
    }

    /**
     * Koordinat pencarian, atau null ketika pengguna tidak memilih lokasi.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function coordinates(): ?array
    {
        $latitude = $this->validated('lat');
        $longitude = $this->validated('lng');

        if ($latitude === null || $longitude === null) {
            return null;
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }

    /**
     * Radius maksimum pencarian dalam kilometer.
     */
    public function radius(): float
    {
        $radius = $this->validated('radius');

        return is_numeric($radius)
            ? (float) $radius
            : (float) self::DEFAULT_RADIUS_KM;
    }

    /**
     * Urutan hasil yang berlaku. `terdekat` tanpa lokasi turun ke `terbaru`
     * karena tautan lama bisa membawanya tanpa koordinat.
     */
    public function sort(): string
    {
        $sort = $this->validated('urut');

        if (! is_string($sort)) {
            return $this->coordinates() === null ? 'terbaru' : 'terdekat';
        }

        if ($sort === 'terdekat' && $this->coordinates() === null) {
            return 'terbaru';
        }

        return $sort;
    }

    /**
     * ID master yang dicentang pada satu grup filter.
     *
     * @return array<int, string>
     */
    public function group(string $key): array
    {
        $values = $this->validated($key);

        return is_array($values) ? array_values(array_map('strval', $values)) : [];
    }

    /**
     * Nilai filter aktif, dipakai halaman untuk mengisi ulang form.
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $latitude = $this->validated('lat');
        $longitude = $this->validated('lng');
        $hargaMin = $this->validated('harga_min');
        $hargaMax = $this->validated('harga_max');
        $kota = $this->validated('kota');

        return [
            'lokasi' => $this->validated('lokasi'),
            'kota' => is_string($kota) && $kota !== '' ? $kota : null,
            'lat' => $latitude === null ? null : (float) $latitude,
            'lng' => $longitude === null ? null : (float) $longitude,
            'harga_min' => $hargaMin === null ? null : (int) $hargaMin,
            'harga_max' => $hargaMax === null ? null : (int) $hargaMax,
            'tipe' => $this->validated('tipe'),
            'urut' => $this->sort(),
            'radius' => $this->radius(),
            'tersedia' => (bool) $this->validated('tersedia'),
            'fasilitas_umum' => $this->group('fasilitas_umum'),
            'fasilitas_kamar' => $this->group('fasilitas_kamar'),
            'aturan_kost' => $this->group('aturan_kost'),
            'aturan_kamar' => $this->group('aturan_kamar'),
        ];
    }
}
