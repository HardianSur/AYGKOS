<?php

namespace App\Actions\MasterData;

use App\Models\Rule;
use Illuminate\Validation\ValidationException;

class ManageRule
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Rule
    {
        return Rule::create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Rule $rule, array $attributes): Rule
    {
        if ($attributes['scope'] !== $rule->scope && $this->isUsed($rule)) {
            throw ValidationException::withMessages([
                'scope' => "Ruang lingkup aturan \"{$rule->name}\" tidak dapat diubah karena masih dipakai oleh {$this->usage($rule)}.",
            ]);
        }

        $rule->update($attributes);

        return $rule;
    }

    public function delete(Rule $rule): void
    {
        if ($this->isUsed($rule)) {
            throw ValidationException::withMessages([
                'rule' => "Aturan \"{$rule->name}\" tidak dapat dihapus karena masih dipakai oleh {$this->usage($rule)}.",
            ]);
        }

        $rule->delete();
    }

    private function isUsed(Rule $rule): bool
    {
        return $rule->kosts()->exists() || $rule->roomTypes()->exists();
    }

    private function usage(Rule $rule): string
    {
        $kosts = $rule->kosts()->orderBy('name')->pluck('name')
            ->map(fn (mixed $name): string => (string) $name)
            ->implode(', ');
        $roomTypes = $rule->roomTypes()->orderBy('name')->pluck('name')
            ->map(fn (mixed $name): string => (string) $name)
            ->implode(', ');

        $parts = [];

        if ($kosts !== '') {
            $parts[] = "kost {$kosts}";
        }

        if ($roomTypes !== '') {
            $parts[] = "tipe kamar {$roomTypes}";
        }

        return implode(' dan ', $parts);
    }
}
