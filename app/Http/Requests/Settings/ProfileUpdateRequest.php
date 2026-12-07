<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Support\WhatsappNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (config('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }

        $this->normalizeWhatsappNumber();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var array{max_kb: int, mimes: array<int, string>} $limits */
        $limits = config('uploads.profile_photo');

        return [
            ...$this->profileRules($this->user()->id),
            ...$this->whatsappNumberRules(),
            'avatar' => [
                'nullable',
                'image',
                'mimes:'.implode(',', $limits['mimes']),
                'max:'.$limits['max_kb'],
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
            'whatsapp_number.regex' => 'Format nomor WhatsApp tidak valid. Gunakan nomor Indonesia, misalnya 081234567890.',
            'whatsapp_number.unique' => 'Nomor WhatsApp sudah dipakai akun lain.',
        ];
    }

    /**
     * Only Customers may edit the WhatsApp number from their profile.
     *
     * For other roles the field is excluded, so a value sent with the Settings
     * form is ignored instead of changing the stored number.
     *
     * @return array<string, array<int, Unique|string>>
     */
    private function whatsappNumberRules(): array
    {
        if ($this->user()?->role?->name !== 'customer') {
            return ['whatsapp_number' => ['exclude']];
        }

        return [
            'whatsapp_number' => [
                'nullable',
                'string',
                'regex:/^628[0-9]{7,11}$/',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }

    /**
     * Normalize the number to `62` before the format rule runs.
     *
     * An empty value clears the number. A value without any digit is kept as
     * typed so the format rule rejects it instead of silently clearing it.
     */
    private function normalizeWhatsappNumber(): void
    {
        if ($this->user()?->role?->name !== 'customer') {
            return;
        }

        $number = $this->input('whatsapp_number');

        if (! is_string($number)) {
            return;
        }

        $this->merge([
            'whatsapp_number' => WhatsappNumber::normalize($number)
                ?? (trim($number) === '' ? null : $number),
        ]);
    }
}
