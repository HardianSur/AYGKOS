import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { SearchFilterChips } from '@/components/search/search-filter-chips';
import { toQuery, toggleId } from '@/components/search/search-params';
import {
    type KostType,
    type MasterOptions,
    type SearchFilters,
    type SearchSort,
} from '@/components/search/types';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { index } from '@/routes/kosts';

const typeOptions: { value: KostType; label: string }[] = [
    { value: 'putra', label: 'Putra' },
    { value: 'putri', label: 'Putri' },
    { value: 'campur', label: 'Campur' },
];

const sortOptions: { value: SearchSort; label: string }[] = [
    { value: 'terdekat', label: 'Terdekat' },
    { value: 'termurah', label: 'Termurah' },
    { value: 'termahal', label: 'Termahal' },
    { value: 'terbaru', label: 'Terbaru' },
];

const radiusOptions = [1, 2, 3, 5, 10];

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

const priceInputClass =
    'h-11 w-full rounded-lg border border-field bg-surface px-3 text-sm text-ink tabular-nums placeholder:text-ink-soft focus-visible:border-field focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

const chipClass = (selected: boolean) =>
    cn(
        'inline-flex h-9 items-center justify-center rounded-full border px-3 text-sm font-medium transition-colors',
        selected
            ? 'border-ember-ink bg-ember-wash text-ember-ink'
            : 'border-hairline bg-surface text-ink-soft hover:border-ember-ink hover:text-ember-ink',
        focusRing,
    );

type Props = {
    filters: SearchFilters;
    facilities: MasterOptions;
    rules: MasterOptions;
};

/**
 * Isi modal filter. Seluruh keadaan berasal dari props (query string);
 * setiap perubahan langsung menulis query string baru lewat `router.get`,
 * sehingga filter tidak pernah diduplikasi di state komponen.
 */
export function SearchFilterPanel({ filters, facilities, rules }: Props) {
    const [hargaMin, setHargaMin] = useState(
        filters.harga_min === null ? '' : String(filters.harga_min),
    );
    const [hargaMax, setHargaMax] = useState(
        filters.harga_max === null ? '' : String(filters.harga_max),
    );

    // Ikuti perubahan dari luar (mis. kembali ke tautan yang dibagikan).
    // Dipisah agar perubahan satu batas tidak menimpa draf batas lainnya.
    useEffect(() => {
        setHargaMin(
            filters.harga_min === null ? '' : String(filters.harga_min),
        );
    }, [filters.harga_min]);

    useEffect(() => {
        setHargaMax(
            filters.harga_max === null ? '' : String(filters.harga_max),
        );
    }, [filters.harga_max]);

    const submit = (next: SearchFilters) => {
        router.get(index.url(), toQuery(next), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const applyPrice = () => {
        const min = hargaMin === '' ? null : Number(hargaMin);
        const max = hargaMax === '' ? null : Number(hargaMax);

        if (min !== null && max !== null && min > max) {
            return;
        }

        submit({ ...filters, harga_min: min, harga_max: max });
    };

    const hasLocation = filters.lat !== null && filters.lng !== null;

    const facilityChips = [
        ...(facilities.umum ?? []).map((option) => {
            const selected = filters.fasilitas_umum.includes(option.id);

            return {
                id: `umum-${option.id}`,
                label: option.name,
                icon: option.icon,
                selected,
                onToggle: () =>
                    submit(
                        toggleId(
                            filters,
                            'fasilitas_umum',
                            option.id,
                            !selected,
                        ),
                    ),
            };
        }),
        ...(facilities.kamar ?? []).map((option) => {
            const selected = filters.fasilitas_kamar.includes(option.id);

            return {
                id: `fasilitas-kamar-${option.id}`,
                label: option.name,
                icon: option.icon,
                selected,
                onToggle: () =>
                    submit(
                        toggleId(
                            filters,
                            'fasilitas_kamar',
                            option.id,
                            !selected,
                        ),
                    ),
            };
        }),
    ];

    const ruleChips = [
        ...(rules.kost ?? []).map((option) => {
            const selected = filters.aturan_kost.includes(option.id);

            return {
                id: `kost-${option.id}`,
                label: option.name,
                selected,
                onToggle: () =>
                    submit(
                        toggleId(filters, 'aturan_kost', option.id, !selected),
                    ),
            };
        }),
        ...(rules.kamar ?? []).map((option) => {
            const selected = filters.aturan_kamar.includes(option.id);

            return {
                id: `aturan-kamar-${option.id}`,
                label: option.name,
                selected,
                onToggle: () =>
                    submit(
                        toggleId(filters, 'aturan_kamar', option.id, !selected),
                    ),
            };
        }),
    ];

    return (
        <div className="flex flex-col gap-6">
            <fieldset className="flex flex-col gap-2">
                <legend className="text-sm leading-5 font-bold text-ink">
                    Tipe kost
                </legend>
                <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <button
                        type="button"
                        aria-pressed={filters.tipe === null}
                        onClick={() => submit({ ...filters, tipe: null })}
                        className={chipClass(filters.tipe === null)}
                    >
                        Semua
                    </button>

                    {typeOptions.map((option) => (
                        <button
                            key={option.value}
                            type="button"
                            aria-pressed={filters.tipe === option.value}
                            onClick={() =>
                                submit({
                                    ...filters,
                                    tipe:
                                        filters.tipe === option.value
                                            ? null
                                            : option.value,
                                })
                            }
                            className={chipClass(filters.tipe === option.value)}
                        >
                            {option.label}
                        </button>
                    ))}
                </div>
            </fieldset>

            <fieldset className="flex flex-col gap-2">
                <legend className="text-sm leading-5 font-bold text-ink">
                    Jarak maksimum
                </legend>
                <div
                    role="group"
                    aria-label="Radius pencarian"
                    className="grid grid-cols-5 gap-2"
                >
                    {radiusOptions.map((radius) => {
                        const selected = filters.radius === radius;

                        return (
                            <button
                                key={radius}
                                type="button"
                                aria-pressed={selected}
                                disabled={!hasLocation}
                                onClick={() => submit({ ...filters, radius })}
                                className={cn(
                                    chipClass(selected),
                                    !hasLocation &&
                                        'cursor-not-allowed opacity-50 hover:border-hairline hover:text-ink-soft',
                                )}
                            >
                                {radius} km
                            </button>
                        );
                    })}
                </div>
                {!hasLocation && (
                    <p className="text-sm leading-[22px] text-ink-soft">
                        Pilih lokasi dulu untuk memakai radius.
                    </p>
                )}
            </fieldset>

            <SearchFilterChips
                title="Ketersediaan"
                chips={[
                    {
                        id: 'tersedia',
                        label: 'Hanya kamar tersedia',
                        selected: filters.tersedia,
                        onToggle: () =>
                            submit({
                                ...filters,
                                tersedia: !filters.tersedia,
                            }),
                    },
                ]}
            />

            <div className="flex flex-col gap-2">
                <span className="text-sm leading-5 font-bold text-ink">
                    Rentang harga
                </span>
                <div className="flex items-center gap-2">
                    <label className="flex-1">
                        <span className="sr-only">Harga minimum</span>
                        <input
                            type="number"
                            inputMode="numeric"
                            min={0}
                            value={hargaMin}
                            placeholder="Min"
                            onChange={(event) =>
                                setHargaMin(event.target.value)
                            }
                            onBlur={applyPrice}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter') {
                                    applyPrice();
                                }
                            }}
                            className={priceInputClass}
                        />
                    </label>
                    <span aria-hidden="true" className="text-ink-soft">
                        –
                    </span>
                    <label className="flex-1">
                        <span className="sr-only">Harga maksimum</span>
                        <input
                            type="number"
                            inputMode="numeric"
                            min={0}
                            value={hargaMax}
                            placeholder="Maks"
                            onChange={(event) =>
                                setHargaMax(event.target.value)
                            }
                            onBlur={applyPrice}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter') {
                                    applyPrice();
                                }
                            }}
                            className={priceInputClass}
                        />
                    </label>
                </div>
            </div>

            <SearchFilterChips title="Fasilitas" chips={facilityChips} />

            <SearchFilterChips title="Aturan kost" chips={ruleChips} />

            <div className="flex flex-col gap-2">
                <Label
                    htmlFor="urut-pencarian"
                    className="text-sm font-bold text-ink"
                >
                    Urutkan
                </Label>
                <Select
                    value={filters.urut}
                    onValueChange={(value) =>
                        submit({ ...filters, urut: value as SearchSort })
                    }
                >
                    <SelectTrigger
                        id="urut-pencarian"
                        className="h-12 w-full rounded-lg border-field bg-surface text-ink"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent className="rounded-lg border-hairline bg-surface text-ink">
                        {sortOptions.map((option) => (
                            <SelectItem
                                key={option.value}
                                value={option.value}
                                disabled={
                                    option.value === 'terdekat' && !hasLocation
                                }
                            >
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
        </div>
    );
}
