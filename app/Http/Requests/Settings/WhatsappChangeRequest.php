<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Support\WhatsappNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WhatsappChangeRequest extends FormRequest
{
    /**
     * Normalisasi nomor ke awalan `62` sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $number = $this->input('whatsapp_number');

        if (is_string($number)) {
            $this->merge(['whatsapp_number' => WhatsappNumber::normalize($number)]);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return [];
        }

        return [
            'whatsapp_number' => [
                'required',
                'string',
                'regex:/^628[0-9]{7,11}$/',
                Rule::unique(User::class, 'whatsapp_number')->ignore($user->id),
                Rule::notIn([$user->whatsapp_number]),
            ],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'whatsapp_number.required' => 'Masukkan nomor WhatsApp baru.',
            'whatsapp_number.regex' => 'Format nomor WhatsApp tidak valid. Gunakan nomor Indonesia, misalnya 081234567890.',
            'whatsapp_number.unique' => 'Nomor WhatsApp sudah dipakai akun lain.',
            'whatsapp_number.not_in' => 'Nomor baru harus berbeda dari nomor WhatsApp Anda sekarang.',
        ];
    }
}
