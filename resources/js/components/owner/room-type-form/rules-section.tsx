import type { InertiaFormProps } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { RuleIcon } from '@/components/rule-icon';
import { FormSection } from '@/components/owner/kost-form/form-section';
import { Checkbox } from '@/components/ui/checkbox';
import type { RoomTypeFormData, Rule } from './types';

export function RulesSection({
    form,
    rules,
}: {
    form: InertiaFormProps<RoomTypeFormData>;
    rules: Rule[];
}) {
    function toggle(id: string, checked: boolean): void {
        const current = form.data.rules;

        form.setData(
            'rules',
            checked
                ? [...current, id]
                : current.filter((value) => value !== id),
        );
    }

    return (
        <FormSection
            title="Peraturan khusus kamar"
            description="Aturan tambahan yang berlaku hanya untuk tipe kamar ini."
        >
            {rules.length === 0 ? (
                <p className="text-sm leading-[22px] text-ink-soft">
                    Belum ada peraturan kamar pada master data.
                </p>
            ) : (
                <div className="grid gap-2 sm:grid-cols-2">
                    {rules.map((rule) => {
                        const checked = form.data.rules.includes(rule.id);

                        return (
                            <label
                                key={rule.id}
                                className="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-hairline bg-surface p-3 has-focus-visible:ring-2 has-focus-visible:ring-ink has-focus-visible:ring-offset-2 has-focus-visible:ring-offset-canvas"
                            >
                                <Checkbox
                                    checked={checked}
                                    onCheckedChange={(value) =>
                                        toggle(rule.id, value === true)
                                    }
                                />
                                <span className="flex items-center gap-2 text-sm font-medium text-ink">
                                    <RuleIcon
                                        name={rule.icon}
                                        className="size-4 text-ember-ink"
                                    />
                                    {rule.name}
                                </span>
                            </label>
                        );
                    })}
                </div>
            )}
            <InputError message={form.errors.rules} />
        </FormSection>
    );
}
