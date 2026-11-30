<?php

namespace App\Actions\MasterData;

use App\Models\Rule;
use Illuminate\Support\Facades\DB;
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
        return DB::transaction(function () use ($rule, $attributes): Rule {
            $currentRule = Rule::query()
                ->whereKey($rule->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($attributes['scope'] !== $currentRule->scope && $this->isUsed($currentRule)) {
                throw ValidationException::withMessages([
                    'scope' => "Ruang lingkup aturan \"{$currentRule->name}\" tidak dapat diubah karena masih dipakai oleh {$this->usage($currentRule)}.",
                ]);
            }

            $currentRule->update($attributes);

            return $currentRule;
        });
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
        return $rule->kosts()->withTrashed()->exists()
            || $rule->roomTypes()->withTrashed()->exists();
    }

    private function usage(Rule $rule): string
    {
        $kosts = $rule->kosts()->withTrashed()->orderBy('name')->pluck('name')
            ->map(fn (mixed $name): string => (string) $name)
            ->implode(', ');
        $roomTypes = $rule->roomTypes()->withTrashed()->orderBy('name')->pluck('name')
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
