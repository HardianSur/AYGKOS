import { router } from '@inertiajs/react';
import { MapPin, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import LocationAutocomplete, {
    type LocationSuggestion,
} from '@/components/map/location-autocomplete';
import { SearchFilterTrigger } from '@/components/search/search-filter-trigger';
import { toQuery } from '@/components/search/search-params';
import type { MasterOptions, SearchFilters } from '@/components/search/types';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/kosts';

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

const locationInputClass =
    'h-12 w-full rounded-lg border border-field bg-surface pr-3 pl-10 text-sm text-ink placeholder:text-ink-soft focus-visible:border-field focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

type Props = {
    filters: SearchFilters;
    facilities: MasterOptions;
    rules: MasterOptions;
    geoapifyKey: string | null;
    total: number;
};

/**
 * Bilah pencarian halaman hasil: lokasi dan radius diurus di sini, sedangkan
 * filter lain berada di modal yang dibuka tombol Filter.
 */
export function SearchToolbar({
    filters,
    facilities,
    rules,
    geoapifyKey,
    total,
}: Props) {
    const [pending, setPending] = useState<LocationSuggestion | null>(
        filters.lat !== null && filters.lng !== null
            ? {
                  latitude: filters.lat,
                  longitude: filters.lng,
                  label: filters.lokasi ?? '',
                  city: '',
                  address: '',
              }
            : null,
    );
    // Teks yang diketik setelah memilih saran; koordinat lama tidak boleh ikut.
    const [typedLocation, setTypedLocation] = useState<string | null>(null);

    useEffect(() => {
        setPending(
            filters.lat !== null && filters.lng !== null
                ? {
                      latitude: filters.lat,
                      longitude: filters.lng,
                      label: filters.lokasi ?? '',
                      city: '',
                      address: '',
                  }
                : null,
        );
        setTypedLocation(null);
    }, [filters.lat, filters.lng, filters.lokasi]);

    const go = (next: SearchFilters) => {
        router.get(index.url(), toQuery(next), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const submit = () => {
        const edited = typedLocation !== null;

        go({
            ...filters,
            lokasi: pending?.label ?? (edited ? typedLocation : filters.lokasi),
            lat: pending?.latitude ?? (edited ? null : filters.lat),
            lng: pending?.longitude ?? (edited ? null : filters.lng),
        });
    };

    const clearLocation = () => {
        setPending(null);
        setTypedLocation(null);
        go({ ...filters, lokasi: null, lat: null, lng: null });
    };

    return (
        <section
            aria-label="Pencarian dan filter kost"
            className="rounded-xl border border-hairline bg-surface p-4"
        >
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
                className="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3"
            >
                <div className="relative min-w-0 flex-1">
                    <label htmlFor="lokasi-kost" className="sr-only">
                        Cari lokasi, nama kost, atau kampus
                    </label>
                    <MapPin
                        className="pointer-events-none absolute top-1/2 left-3 z-10 size-5 -translate-y-1/2 text-ember-ink"
                        aria-hidden="true"
                    />

                    {geoapifyKey ? (
                        <LocationAutocomplete
                            id="lokasi-kost"
                            apiKey={geoapifyKey}
                            selectedLabel={filters.lokasi}
                            onSelect={(next) => {
                                setPending(next);
                                setTypedLocation(null);
                            }}
                            onInputChange={(value) => {
                                setPending(null);
                                setTypedLocation(value);
                            }}
                            placeholder="Cari lokasi, nama kost, atau kampus (mis. ITB, Unpad)"
                            className={locationInputClass}
                        />
                    ) : (
                        <input
                            id="lokasi-kost"
                            type="text"
                            disabled
                            placeholder="Pencarian lokasi sedang tidak tersedia"
                            className={locationInputClass}
                        />
                    )}
                </div>

                <div className="flex items-center gap-2 sm:shrink-0">
                    <SearchFilterTrigger
                        filters={filters}
                        facilities={facilities}
                        rules={rules}
                        total={total}
                    />

                    <Button
                        type="submit"
                        className={`h-12 flex-1 rounded-lg bg-ember px-5 text-sm font-bold text-ink hover:bg-ember/90 sm:flex-none dark:text-canvas ${focusRing}`}
                    >
                        <Search className="size-4" aria-hidden="true" />
                        Cari Kost
                    </Button>
                </div>
            </form>

            {filters.kota !== null && (
                <div className="mt-3 flex flex-wrap items-center gap-2 border-t border-hairline pt-3">
                    <span className="inline-flex items-center rounded-full border border-ember-ink bg-ember-wash px-3 py-1 text-sm leading-5 font-medium text-ember-ink">
                        Kota: {filters.kota}
                    </span>
                    <button
                        type="button"
                        onClick={() => go({ ...filters, kota: null })}
                        className={`ml-auto shrink-0 rounded text-sm font-bold text-ember-ink underline-offset-2 hover:underline ${focusRing}`}
                    >
                        Hapus
                    </button>
                </div>
            )}

            {filters.lat !== null && filters.lng !== null && (
                <div className="mt-3 flex flex-wrap items-center gap-2 border-t border-hairline pt-3">
                    <p className="min-w-0 truncate text-sm leading-[22px] text-ink-soft">
                        Hasil dalam radius {filters.radius} km dari{' '}
                        <span className="font-medium text-ink">
                            {filters.lokasi ?? 'lokasi terpilih'}
                        </span>
                    </p>
                    <button
                        type="button"
                        onClick={clearLocation}
                        className={`ml-auto shrink-0 rounded text-sm font-bold text-ember-ink underline-offset-2 hover:underline ${focusRing}`}
                    >
                        Hapus
                    </button>
                </div>
            )}
        </section>
    );
}
