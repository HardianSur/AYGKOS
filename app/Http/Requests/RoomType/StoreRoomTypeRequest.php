<?php

namespace App\Http\Requests\RoomType;

use App\Http\Requests\RoomType\Concerns\ValidatesRoomType;
use App\Models\Kost;
use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreRoomTypeRequest extends FormRequest
{
    use ValidatesRoomType;

    public function authorize(): bool
    {
        $kost = $this->route('kost');

        return $kost instanceof Kost && Gate::allows('create', [RoomType::class, $kost]);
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

        if (! $kost instanceof Kost) {
            abort(404);
        }

        return $this->roomTypeRules($kost, null);
    }
}
