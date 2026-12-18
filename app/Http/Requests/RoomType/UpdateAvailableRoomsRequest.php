<?php

namespace App\Http\Requests\RoomType;

use App\Models\Kost;
use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateAvailableRoomsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $kost = $this->route('kost');
        $roomType = $this->route('roomType');

        if (! $kost instanceof Kost || ! $roomType instanceof RoomType || $roomType->kost_id !== $kost->id) {
            abort(404);
        }

        return Gate::allows('update', $roomType);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $roomType = $this->route('roomType');

        if (! $roomType instanceof RoomType) {
            abort(404);
        }

        return [
            'available_rooms' => ['required', 'integer', 'min:0', 'lte:'.$roomType->total_rooms],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'available_rooms.integer' => 'Kamar tersedia harus bilangan bulat.',
            'available_rooms.min' => 'Kamar tersedia tidak boleh negatif.',
            'available_rooms.lte' => 'Kamar tersedia tidak boleh melebihi jumlah kamar.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'available_rooms' => 'Kamar tersedia',
        ];
    }
}
