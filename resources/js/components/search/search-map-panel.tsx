import { Link } from '@inertiajs/react';
import { MapPin, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import LeafletMap, {
    type MapCenter,
    type MapMarker,
} from '@/components/map/leaflet-map';
import type { SearchFilters, SearchMarker } from '@/components/search/types';

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

/**
 * Peta hasil pencarian beserta ringkasan kost yang dipilih. Titik berasal
 * dari seluruh hasil filter (bukan satu halaman kartu); `markersTruncated`
 * memberitahu ketika peta hanya memuat 200 titik pertama.
 */
export function SearchMapPanel({
    markers,
    markersTruncated,
    markerLimit,
    geoapifyKey,
    filters,
}: {
    markers: SearchMarker[];
    markersTruncated: boolean;
    markerLimit: number;
    geoapifyKey: string | null;
    filters: SearchFilters;
}) {
    const [selectedId, setSelectedId] = useState<string | null>(null);

    const selected = markers.find((marker) => marker.id === selectedId) ?? null;

    const center: MapCenter | undefined =
        filters.lat !== null && filters.lng !== null
            ? { latitude: filters.lat, longitude: filters.lng }
            : undefined;

    const mapMarkers: MapMarker[] = useMemo(
        () =>
            markers.map((marker) => ({
                id: marker.id,
                latitude: marker.latitude,
                longitude: marker.longitude,
                label: `${marker.name} · ${rupiah.format(marker.price_from)}`,
            })),
        [markers],
    );

    return (
        <section
            aria-labelledby="peta-hasil-judul"
            className="flex flex-col gap-2"
        >
            <h2 id="peta-hasil-judul" className="sr-only">
                Sebaran kost
            </h2>

            {geoapifyKey ? (
                <div className="relative isolate">
                    <LeafletMap
                        apiKey={geoapifyKey}
                        center={center}
                        radiusKm={center ? filters.radius : undefined}
                        markers={mapMarkers}
                        fitMarkers={
                            center === undefined && filters.kota !== null
                        }
                        onMarkerClick={(id) => setSelectedId(String(id))}
                        zoomControlPosition="topright"
                        className="h-[420px] w-full rounded-xl border border-hairline lg:h-[calc(100vh-112px)] lg:max-h-[680px] lg:min-h-[520px]"
                    />

                    <p className="pointer-events-none absolute top-4 left-4 z-[1000] inline-flex items-center gap-2 rounded-full border border-hairline bg-surface px-3 py-1.5 text-xs leading-4 font-bold text-ink tabular-nums">
                        <span
                            className="size-3 rounded-full border-2 border-ink bg-ember"
                            aria-hidden="true"
                        />
                        {markers.length} titik kost
                        {center ? ` · radius ${filters.radius} km` : ''}
                    </p>

                    {center && (
                        <p className="pointer-events-none absolute top-14 left-4 z-[1000] inline-flex items-center gap-2 rounded-full border border-hairline bg-surface px-3 py-1.5 text-xs leading-4 font-bold text-ink">
                            <span
                                className="relative grid size-3 place-items-center rounded-full border-2 border-ember"
                                aria-hidden="true"
                            >
                                <span className="size-1 rounded-full bg-ember" />
                            </span>
                            Lokasi pencarian
                        </p>
                    )}

                    {selected !== null && (
                        <div className="absolute inset-x-3 bottom-7 z-[1000] flex items-start justify-between gap-3 rounded-xl border border-hairline bg-surface-raised p-3 shadow-floating dark:shadow-none">
                            <div className="flex min-w-0 flex-col gap-1">
                                <p className="flex items-center gap-1.5 text-xs leading-4 font-bold text-ink-soft">
                                    <MapPin
                                        className="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    Ringkasan kost
                                </p>
                                <h3 className="truncate text-base leading-6 font-bold text-ink">
                                    {selected.name}
                                </h3>
                                <p className="text-sm leading-[22px] text-ink-soft">
                                    Mulai{' '}
                                    <span className="font-bold text-ink tabular-nums">
                                        {rupiah.format(selected.price_from)}
                                    </span>{' '}
                                    / bulan
                                </p>
                                {selected.url === null ? (
                                    <p className="text-sm leading-[22px] text-ink-soft">
                                        Detail belum tersedia.
                                    </p>
                                ) : (
                                    <Link
                                        href={selected.url}
                                        className="w-fit rounded text-sm font-bold text-ember-ink underline-offset-2 hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface-raised focus-visible:outline-none"
                                    >
                                        Lihat detail tipe kamar
                                    </Link>
                                )}
                            </div>

                            <button
                                type="button"
                                onClick={() => setSelectedId(null)}
                                aria-label="Tutup ringkasan kost"
                                className="grid size-9 shrink-0 place-items-center rounded-lg border border-hairline bg-surface text-ink-soft hover:bg-canvas focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none"
                            >
                                <X className="size-4" aria-hidden="true" />
                            </button>
                        </div>
                    )}
                </div>
            ) : (
                <p className="rounded-xl border border-dashed border-field bg-surface px-4 py-10 text-center text-sm leading-[22px] text-ink-soft">
                    Peta sedang tidak tersedia.
                </p>
            )}

            {markersTruncated && (
                <p className="text-sm leading-[22px] text-ink-soft">
                    Peta menampilkan {markerLimit} titik pertama. Persempit
                    filter untuk melihat sisa hasil.
                </p>
            )}
        </section>
    );
}
