<?php

namespace App\Http\Requests\Owner;

use App\Models\Kost;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateKostRequest extends FormRequest
{
    /**
     * The documents that may be replaced while the kost is rejected.
     *
     * @var array<int, string>
     */
    private const DOCUMENT_TYPES = [
        'nib',
        'surat_pernyataan',
        'domisili_usaha',
        'izin_lingkungan',
        'izin_kelurahan',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $kost = $this->route('kost');

        return $kost instanceof Kost && Gate::allows('update', $kost);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Only the editable fields have rules, so address, city, latitude, and
     * longitude can never reach validated() even when they are sent.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var array{max_kb: int, mimes: array<int, string>} $photoLimits */
        $photoLimits = config('uploads.kost_photo');

        /** @var array{max_kb: int, mimes: array<int, string>} $documentLimits */
        $documentLimits = config('uploads.kost_document');

        $kost = $this->route('kost');

        if (! $kost instanceof Kost) {
            abort(404);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:putra,putri,campur'],
            'description' => ['nullable', 'string', 'max:2000'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => [
                'uuid',
                'distinct',
                Rule::exists('facilities', 'id')->where('scope', 'umum'),
            ],
            'rules' => ['nullable', 'array'],
            'rules.*' => [
                'uuid',
                'distinct',
                Rule::exists('rules', 'id')->where('scope', 'kost'),
            ],
            'photos' => ['nullable', 'array', $this->photoLimitRule($kost)],
            'photos.*' => [
                'required',
                'file',
                'mimes:'.implode(',', $photoLimits['mimes']),
                'max:'.$photoLimits['max_kb'],
            ],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => [
                'uuid',
                'distinct',
                Rule::exists('photos', 'id')
                    ->where('kost_id', $kost->id)
                    ->whereNull('room_type_id'),
            ],
            'primary_photo_id' => [
                'nullable',
                'uuid',
                Rule::exists('photos', 'id')
                    ->where('kost_id', $kost->id)
                    ->whereNull('room_type_id'),
            ],
        ];

        $removeIds = $this->input('remove_photos');

        if (is_array($removeIds) && $removeIds !== []) {
            $rules['primary_photo_id'][] = Rule::notIn(array_values($removeIds));
        }

        // Documents are only accepted while the kost is rejected. For any
        // other status the request has no document rules, so the input is
        // ignored without rejecting the update.
        if ($kost->status === 'ditolak') {
            $rules['documents'] = ['nullable', 'array'];

            foreach (self::DOCUMENT_TYPES as $type) {
                $rules["documents.$type"] = [
                    'nullable',
                    'file',
                    'mimes:'.implode(',', $documentLimits['mimes']),
                    'max:'.$documentLimits['max_kb'],
                ];
            }
        }

        return $rules;
    }

    /**
     * Keep the total of retained and newly uploaded photos at ten.
     */
    private function photoLimitRule(Kost $kost): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($kost): void {
            if (! is_array($value)) {
                return;
            }

            $removePhotos = $this->input('remove_photos');
            $removedIds = is_array($removePhotos)
                ? array_values(array_filter($removePhotos, 'is_string'))
                : [];

            $photos = $kost->photos()->whereNull('room_type_id');

            if ($removedIds !== []) {
                $photos->whereNotIn('id', $removedIds);
            }

            if ($photos->count() + count($value) > 10) {
                $fail('Maksimal 10 foto.');
            }
        };
    }
}
