<?php

namespace App\Http\Requests\RoomType;

use App\Http\Requests\RoomType\Concerns\ValidatesRoomType;
use App\Models\Kost;
use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateRoomTypeRequest extends FormRequest
{
    use ValidatesRoomType;

    public function authorize(): bool
    {
        $kost = $this->route('kost');
        $roomType = $this->route('roomType');

        if (! $kost instanceof Kost || ! $roomType instanceof RoomType || $roomType->kost_id !== $kost->id) {
            abort(404);
        }

        return Gate::allows('update', $roomType);
    }

    protected function prepareForValidation(): void
    {
        $this->prepareSpecifications();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $kost = $this->route('kost');
        $roomType = $this->route('roomType');

        if (! $kost instanceof Kost || ! $roomType instanceof RoomType) {
            abort(404);
        }

        if ($roomType->kost_id !== $kost->id) {
            abort(404);
        }

        $rules = $this->roomTypeRules($kost, $roomType);
        $removeIds = $this->input('remove_photos');

        $rules['remove_photos'] = ['nullable', 'array'];
        $rules['remove_photos.*'] = [
            'uuid',
            Rule::exists('photos', 'id')->where('room_type_id', $roomType->id),
        ];
        $rules['primary_photo_id'] = [
            'nullable',
            'uuid',
            Rule::exists('photos', 'id')->where('room_type_id', $roomType->id),
        ];

        if (is_array($removeIds) && $removeIds !== []) {
            $rules['primary_photo_id'][] = Rule::notIn(array_values($removeIds));
        }

        $rules['photos'][] = function (string $attribute, mixed $value, callable $fail) use ($roomType, $removeIds): void {
            $current = $roomType->photos()->count();
            $removed = is_array($removeIds) ? count($removeIds) : 0;
            $new = is_array($value) ? count($value) : 0;

            if ($current - $removed + $new > 10) {
                $fail('Foto tipe kamar maksimal 10 berkas.');
            }
        };

        return $rules;
    }
}
