<?php

namespace App\Http\Requests\Complaint;

use App\Models\Kost;
use App\Models\RoomType;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var array{max_kb: int, max_files: int, mimes: array<int, string>} $limits */
        $limits = config('uploads.complaint_attachment');

        return [
            'category' => ['required', 'string', 'in:laporan_kost,laporan_pengguna,kendala_sistem,lainnya'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'kost_id' => ['nullable', 'uuid', 'required_if:category,laporan_kost'],
            'room_type_id' => ['nullable', 'uuid'],
            'attachments' => ['nullable', 'array', 'max:'.$limits['max_files']],
            'attachments.*' => [
                'file',
                'mimes:'.implode(',', $limits['mimes']),
                'max:'.$limits['max_kb'],
            ],
        ];
    }

    /**
     * Pastikan kost yang dilaporkan memang ada pada katalog yang boleh dipilih,
     * dan tipe kamar yang disebut benar-benar milik kost tersebut.
     *
     * Aturan `exists` biasa tidak dapat mengecek status pemilik, jadi
     * pemeriksaan memakai scope yang sama dengan endpoint pencarian.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('category') !== 'laporan_kost') {
                    return;
                }

                $kostId = $this->input('kost_id');

                if (! is_string($kostId) || $kostId === '' || ! Str::isUuid($kostId)) {
                    return;
                }

                if (! Kost::query()->tampilKatalog()->whereKey($kostId)->exists()) {
                    $validator->errors()->add(
                        'kost_id',
                        'Kost yang dipilih tidak tersedia pada katalog.',
                    );

                    return;
                }

                $roomTypeId = $this->input('room_type_id');

                if (! is_string($roomTypeId) || $roomTypeId === '' || ! Str::isUuid($roomTypeId)) {
                    return;
                }

                $belongsToKost = RoomType::query()
                    ->tampilDetail()
                    ->whereKey($roomTypeId)
                    ->where('kost_id', $kostId)
                    ->exists();

                if (! $belongsToKost) {
                    $validator->errors()->add(
                        'room_type_id',
                        'Tipe kamar yang dipilih bukan bagian dari kost tersebut.',
                    );
                }
            },
        ];
    }
}
