<?php

namespace App\Http\Requests\RoomType\Concerns;

use App\Models\Kost;
use App\Models\RoomType;
use App\Models\Specification;
use Closure;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait ValidatesRoomType
{
    /**
     * Normalize values before validation so each specification is checked
     * against the input type declared by its master row.
     */
    protected function prepareSpecifications(): void
    {
        $specifications = $this->input('specifications');

        if (! is_array($specifications)) {
            return;
        }

        $normalized = [];

        foreach ($specifications as $id => $value) {
            if (! is_string($id)) {
                continue;
            }

            $inputType = Str::isUuid($id)
                ? Specification::query()->whereKey($id)->value('input_type')
                : null;

            if ($inputType === 'boolean') {
                $value = $this->booleanValue($value);
            } elseif (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            if (is_int($value) || is_float($value)) {
                $value = (string) $value;
            }

            if (is_string($value)) {
                $value = trim($value);
            }

            $normalized[$id] = $value;
        }

        $this->merge(['specifications' => $normalized]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function roomTypeRules(Kost $kost, ?RoomType $roomType): array
    {
        /** @var array{max_kb: int, mimes: array<int, string>} $photoLimits */
        $photoLimits = config('uploads.kost_photo');

        $nameRule = Rule::unique('room_types', 'name')
            ->where(fn (Builder $query) => $query
                ->where('kost_id', $kost->id)
                ->whereNull('deleted_at'));

        if ($roomType !== null) {
            $nameRule->ignore($roomType->id);
        }

        $rules = [
            'name' => ['required', 'string', 'max:100', $nameRule],
            'price_per_month' => ['required', 'integer', 'min:1'],
            'total_rooms' => ['required', 'integer', 'min:1'],
            'available_rooms' => ['required', 'integer', 'min:0', 'lte:total_rooms'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => [
                'uuid',
                'distinct',
                Rule::exists('facilities', 'id')->where('scope', 'kamar'),
            ],
            'rules' => ['nullable', 'array'],
            'rules.*' => [
                'uuid',
                'distinct',
                Rule::exists('rules', 'id')->where('scope', 'kamar'),
            ],
            'specifications' => ['nullable', 'array'],
            'photos' => ['nullable', 'array', $this->photoLimitRule($roomType)],
            'photos.*' => [
                'required',
                'file',
                'mimes:'.implode(',', $photoLimits['mimes']),
                'max:'.$photoLimits['max_kb'],
            ],
            'photo_categories' => ['nullable', 'array'],
            'photo_categories.*' => ['string', 'in:kamar,kamar_mandi'],
        ];

        $specifications = $this->input('specifications');

        if (is_array($specifications)) {
            foreach (array_keys($specifications) as $id) {
                if (! is_string($id)) {
                    continue;
                }

                $rules['specifications.'.$id] = $this->specificationRules($id);
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama tipe kamar wajib diisi.',
            'name.unique' => 'Nama tipe kamar sudah dipakai pada kost ini.',
            'price_per_month.min' => 'Harga sewa per bulan harus lebih dari nol.',
            'total_rooms.min' => 'Jumlah kamar harus lebih dari nol.',
            'available_rooms.min' => 'Kamar tersedia tidak boleh negatif.',
            'available_rooms.lte' => 'Kamar tersedia tidak boleh melebihi jumlah kamar.',
            'facilities.*.exists' => 'Fasilitas harus berasal dari master berlingkup kamar.',
            'rules.*.exists' => 'Peraturan harus berasal dari master berlingkup kamar.',
            'photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 3 MB.',
            'photo_categories.*.in' => 'Kategori foto harus kamar atau kamar mandi.',
            'specifications.*.required' => ':attribute wajib diisi.',
            'specifications.*.numeric' => ':attribute harus berupa angka.',
            'specifications.*.string' => ':attribute harus berupa teks.',
            'specifications.*.in' => 'Pilihan :attribute tidak valid.',
        ];
    }

    /**
     * Show the specification name instead of its id in validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];
        $specifications = $this->input('specifications');

        if (! is_array($specifications)) {
            return $attributes;
        }

        foreach (array_keys($specifications) as $id) {
            if (! is_string($id) || ! Str::isUuid($id)) {
                continue;
            }

            $name = Specification::query()->whereKey($id)->value('name');

            if (is_string($name)) {
                $attributes['specifications.'.$id] = $name;
            }
        }

        return $attributes;
    }

    /**
     * @return array<int, mixed>
     */
    private function specificationRules(string $id): array
    {
        $specification = Str::isUuid($id)
            ? Specification::query()->whereKey($id)->first()
            : null;

        if ($specification === null) {
            return [function (string $attribute, mixed $value, callable $fail): void {
                $fail('Spesifikasi tidak dikenal.');
            }];
        }

        $options = $specification->options ?? [];

        if ($options !== []) {
            return ['required', Rule::in($options)];
        }

        if ($specification->input_type === 'number') {
            return ['required', 'numeric'];
        }

        if ($specification->input_type === 'boolean') {
            return ['required', Rule::in(['1', '0'])];
        }

        if ($specification->input_type === 'text') {
            return ['required', 'string', 'max:100'];
        }

        return [function (string $attribute, mixed $value, callable $fail): void {
            $fail('Spesifikasi tidak dikenal.');
        }];
    }

    /**
     * Limit each photo category separately, including retained saved photos.
     */
    private function photoLimitRule(?RoomType $roomType): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($roomType): void {
            if (! is_array($value)) {
                return;
            }

            $counts = ['kamar' => 0, 'kamar_mandi' => 0];

            if ($roomType !== null) {
                $removePhotos = $this->input('remove_photos');
                $removedIds = is_array($removePhotos)
                    ? array_values(array_filter($removePhotos, 'is_string'))
                    : [];

                $photos = $roomType->photos();

                if ($removedIds !== []) {
                    $photos->whereNotIn('id', $removedIds);
                }

                foreach ($photos->pluck('category') as $category) {
                    if (is_string($category) && isset($counts[$category])) {
                        $counts[$category]++;
                    }
                }
            }

            $categories = $this->input('photo_categories');
            $categories = is_array($categories) ? $categories : [];

            foreach (array_keys($value) as $index) {
                $category = $categories[$index] ?? 'kamar';
                $category = is_string($category) && isset($counts[$category])
                    ? $category
                    : 'kamar';

                $counts[$category]++;
            }

            foreach ($counts as $count) {
                if ($count > 10) {
                    $fail('Maksimal 10 foto per kategori.');

                    return;
                }
            }
        };
    }

    private function booleanValue(mixed $value): mixed
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['true', 'false'], true)) {
                return $normalized === 'true' ? '1' : '0';
            }
        }

        return $value;
    }
}
