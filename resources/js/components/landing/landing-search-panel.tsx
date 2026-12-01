import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import LocationAutocomplete, {
    type LocationSuggestion,
} from '@/components/map/location-autocomplete';
import { cn } from '@/lib/utils';
import { index } from '@/routes/kosts';

const kostTypes = [
    { value: 'putra', label: 'Putra' },
    { value: 'putri', label: 'Putri' },
    { value: 'campur', label: 'Campur' },
] as const;

type KostType = (typeof kostTypes)[number]['value'];

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

export function LandingSearchPanel({
    geoapifyKey,
}: {
    geoapifyKey: string | null;
}) {
    const [location, setLocation] = useState<LocationSuggestion | null>(null);
    const [type, setType] = useState<KostType | null>(null);

    const submit = () => {
        const query: Record<string, string | number> = {};

        if (location !== null) {
            query.lokasi = location.label;
            query.lat = location.latitude;
            query.lng = location.longitude;
        }

        if (type !== null) {
            query.tipe = type;
        }

        router.get(index.url(), query);
    };

    return (
        <div
            role="group"
            aria-label="Pencarian kost"
            className="flex flex-col gap-3 rounded-xl border border-hairline bg-surface p-4"
        >
            <div className="flex flex-col gap-1.5">
                <span className="text-sm leading-5 font-medium text-ink">
                    Lokasi atau kampus
                </span>
                {geoapifyKey ? (
                    <LocationAutocomplete
                        id="lokasi-kost"
                        apiKey={geoapifyKey}
                        onSelect={setLocation}
                        onInputChange={() => setLocation(null)}
                        placeholder="Contoh: Jatinangor"
                    />
                ) : (
                    <input
                        id="lokasi-kost"
                        type="text"
                        disabled
                        placeholder="Pencarian lokasi sedang tidak tersedia"
                        className="h-11 w-full rounded-md border border-field bg-canvas px-3 text-base text-ink-soft md:text-sm"
                    />
                )}
            </div>

            <div className="flex flex-col gap-1.5">
                <span className="text-sm leading-5 font-medium text-ink">
                    Tipe kost
                </span>
                <div
                    role="group"
                    aria-label="Tipe kost"
                    className="flex flex-wrap gap-2"
                >
                    {kostTypes.map((option) => {
                        const selected = type === option.value;

                        return (
                            <button
                                key={option.value}
                                type="button"
                                aria-pressed={selected}
                                onClick={() =>
                                    setType(selected ? null : option.value)
                                }
                                className={cn(
                                    'inline-flex h-11 items-center rounded-full border px-4 text-sm font-medium',
                                    selected
                                        ? 'border-ink bg-canvas text-ink'
                                        : 'border-hairline bg-surface text-ink-soft hover:bg-canvas',
                                    focusRing,
                                )}
                            >
                                {option.label}
                            </button>
                        );
                    })}
                </div>
            </div>

            <button
                type="button"
                onClick={submit}
                className={cn(
                    'inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-ember text-sm font-medium text-ink hover:bg-ember/90 dark:text-canvas',
                    focusRing,
                )}
            >
                <Search className="size-4" aria-hidden="true" />
                Cari Kost
            </button>
        </div>
    );
}
