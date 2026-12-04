import type { InertiaFormProps } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { FormSection } from '@/components/owner/kost-form/form-section';
import { fieldClass } from '@/components/owner/kost-form/styles';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { RoomTypeFormData, Specification } from './types';

const numberFormat = new Intl.NumberFormat('id-ID');

function optionLabel(value: string, unit: string | null): string {
    if (unit === 'VA' && /^\d+$/.test(value)) {
        return `${numberFormat.format(Number(value))} VA`;
    }

    return unit === null ? value : `${value} ${unit}`;
}

export function SpecificationsSection({
    form,
    specifications,
}: {
    form: InertiaFormProps<RoomTypeFormData>;
    specifications: Specification[];
}) {
    const errors = form.errors as Record<string, string | undefined>;

    return (
        <FormSection
            title="Spesifikasi kamar"
            description="Isi nilai yang sesuai dengan jenis tiap spesifikasi yang ingin dipakai. Biarkan kosong bila tidak dipakai."
        >
            {specifications.length === 0 ? (
                <p className="text-sm leading-[22px] text-ink-soft">
                    Belum ada spesifikasi pada master data.
                </p>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2">
                    {specifications.map((specification) => {
                        const id = `spec-${specification.id}`;
                        const error =
                            errors[`specifications.${specification.id}`];
                        const value =
                            form.data.specifications[specification.id] ?? '';
                        const options = specification.options ?? [];
                        const hasOptions = options.length > 0;

                        function setValue(next: string): void {
                            form.setData('specifications', {
                                ...form.data.specifications,
                                [specification.id]: next,
                            });
                        }

                        return (
                            <div className="grid gap-2" key={specification.id}>
                                <Label htmlFor={id} className="text-ink">
                                    {specification.name}
                                    {specification.unit !== null && (
                                        <span className="font-normal text-ink-soft">
                                            {' '}
                                            ({specification.unit})
                                        </span>
                                    )}
                                </Label>

                                {specification.input_type === 'boolean' ? (
                                    <select
                                        id={id}
                                        value={value}
                                        onChange={(event) =>
                                            setValue(event.target.value)
                                        }
                                        aria-invalid={Boolean(error)}
                                        aria-describedby={
                                            error ? `${id}-error` : undefined
                                        }
                                        className={fieldClass}
                                    >
                                        <option value="">Pilih</option>
                                        <option value="1">Ya</option>
                                        <option value="0">Tidak</option>
                                    </select>
                                ) : hasOptions ? (
                                    <select
                                        id={id}
                                        value={value}
                                        onChange={(event) =>
                                            setValue(event.target.value)
                                        }
                                        aria-invalid={Boolean(error)}
                                        aria-describedby={
                                            error ? `${id}-error` : undefined
                                        }
                                        className={fieldClass}
                                    >
                                        <option value="">Pilih</option>
                                        {options.map((option) => (
                                            <option key={option} value={option}>
                                                {optionLabel(
                                                    option,
                                                    specification.unit,
                                                )}
                                            </option>
                                        ))}
                                    </select>
                                ) : (
                                    <Input
                                        id={id}
                                        type={
                                            specification.input_type ===
                                            'number'
                                                ? 'number'
                                                : 'text'
                                        }
                                        inputMode={
                                            specification.input_type ===
                                            'number'
                                                ? 'numeric'
                                                : undefined
                                        }
                                        maxLength={100}
                                        value={value}
                                        onChange={(event) =>
                                            setValue(event.target.value)
                                        }
                                        aria-invalid={Boolean(error)}
                                        aria-describedby={
                                            error ? `${id}-error` : undefined
                                        }
                                        className={fieldClass}
                                    />
                                )}

                                <InputError
                                    id={`${id}-error`}
                                    message={error}
                                />
                            </div>
                        );
                    })}
                </div>
            )}
        </FormSection>
    );
}
