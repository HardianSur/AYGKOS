<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Rule;
use Closure;
use Illuminate\Validation\Rule as ValidationRule;

trait ValidatesRule
{
    /**
     * @return array<string, mixed>
     */
    protected function ruleRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', $this->uniqueNameRule()],
            'scope' => ['required', 'string', ValidationRule::in(['kost', 'kamar'])],
            'icon' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama aturan wajib diisi.',
            'name.string' => 'Nama aturan harus berupa teks.',
            'name.max' => 'Nama aturan maksimal 100 karakter.',
            'scope.required' => 'Ruang lingkup wajib dipilih.',
            'scope.in' => 'Ruang lingkup harus kost atau kamar.',
            'icon.required' => 'Ikon wajib dipilih.',
            'icon.string' => 'Ikon harus berupa teks.',
            'icon.max' => 'Nama ikon maksimal 64 karakter.',
            'icon.regex' => 'Ikon harus berupa nama ikon dalam bentuk slug, misalnya cigarette-off.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        if (! is_string($name)) {
            return;
        }

        $normalized = preg_replace('/\s+/', ' ', trim($name));

        if ($normalized !== null) {
            $this->merge(['name' => $normalized]);
        }
    }

    private function uniqueNameRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $query = Rule::query()
                ->whereRaw('lower(name) = lower(?)', [(string) $value]);

            $rule = $this->route('rule');

            if ($rule instanceof Rule) {
                $query->whereKeyNot($rule->getKey());
            }

            if ($query->exists()) {
                $fail('Nama aturan sudah dipakai.');
            }
        };
    }
}
