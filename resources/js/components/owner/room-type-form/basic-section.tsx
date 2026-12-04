import type { InertiaFormProps } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { FormSection } from '@/components/owner/kost-form/form-section';
import { fieldClass, textareaClass } from '@/components/owner/kost-form/styles';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { RoomTypeFormData } from './types';

function formatThousands(value: string): string {
    if (value === '') {
        return '';
    }

    return value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

export function BasicSection({
    form,
}: {
    form: InertiaFormProps<RoomTypeFormData>;
}) {
    const { setData } = form;

    return (
        <FormSection
            title="Data tipe kamar"
            description="Nama, harga, dan jumlah kamar yang ditawarkan pada kost ini."
        >
            <div className="grid gap-2">
                <Label htmlFor="type-name" className="text-ink">
                    Nama tipe kamar
                </Label>
                <Input
                    id="type-name"
                    value={form.data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    required
                    maxLength={100}
                    autoComplete="off"
                    placeholder="Contoh: Kamar AC"
                    aria-invalid={Boolean(form.errors.name)}
                    aria-describedby={
                        form.errors.name ? 'type-name-error' : undefined
                    }
                    className={fieldClass}
                />
                <InputError id="type-name-error" message={form.errors.name} />
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
                <div className="grid gap-2">
                    <Label htmlFor="type-price" className="text-ink">
                        Harga sewa per bulan
                    </Label>
                    <div className="relative">
                        <span
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-ink-soft"
                        >
                            Rp
                        </span>
                        <Input
                            id="type-price"
                            type="text"
                            inputMode="numeric"
                            autoComplete="off"
                            value={formatThousands(form.data.price_per_month)}
                            onChange={(event) =>
                                setData(
                                    'price_per_month',
                                    event.target.value
                                        .replace(/\D/g, '')
                                        .replace(/^0+(?=\d)/, ''),
                                )
                            }
                            required
                            aria-invalid={Boolean(form.errors.price_per_month)}
                            aria-describedby={
                                form.errors.price_per_month
                                    ? 'type-price-error'
                                    : undefined
                            }
                            className={cn(fieldClass, 'pl-10')}
                        />
                    </div>
                    <InputError
                        id="type-price-error"
                        message={form.errors.price_per_month}
                    />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="type-total" className="text-ink">
                        Jumlah kamar
                    </Label>
                    <Input
                        id="type-total"
                        type="number"
                        min="1"
                        step="1"
                        inputMode="numeric"
                        value={form.data.total_rooms}
                        onChange={(event) =>
                            setData('total_rooms', event.target.value)
                        }
                        required
                        aria-invalid={Boolean(form.errors.total_rooms)}
                        aria-describedby={
                            form.errors.total_rooms
                                ? 'type-total-error'
                                : undefined
                        }
                        className={fieldClass}
                    />
                    <InputError
                        id="type-total-error"
                        message={form.errors.total_rooms}
                    />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="type-available" className="text-ink">
                        Kamar tersedia
                    </Label>
                    <Input
                        id="type-available"
                        type="number"
                        min="0"
                        step="1"
                        inputMode="numeric"
                        value={form.data.available_rooms}
                        onChange={(event) =>
                            setData('available_rooms', event.target.value)
                        }
                        required
                        aria-invalid={Boolean(form.errors.available_rooms)}
                        aria-describedby={
                            form.errors.available_rooms
                                ? 'type-available-error'
                                : undefined
                        }
                        className={fieldClass}
                    />
                    <InputError
                        id="type-available-error"
                        message={form.errors.available_rooms}
                    />
                </div>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="type-notes" className="text-ink">
                    Catatan{' '}
                    <span className="font-normal text-ink-soft">
                        (opsional)
                    </span>
                </Label>
                <textarea
                    id="type-notes"
                    value={form.data.notes}
                    onChange={(event) => setData('notes', event.target.value)}
                    rows={3}
                    maxLength={2000}
                    placeholder="Contoh: listrik dan air sudah termasuk sewa."
                    aria-invalid={Boolean(form.errors.notes)}
                    aria-describedby={
                        form.errors.notes ? 'type-notes-error' : undefined
                    }
                    className={textareaClass}
                />
                <InputError id="type-notes-error" message={form.errors.notes} />
            </div>
        </FormSection>
    );
}
