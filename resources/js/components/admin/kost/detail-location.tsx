import LeafletMap from '@/components/map/leaflet-map';

export function DetailLocation({
    latitude,
    longitude,
    geoapifyKey,
}: {
    latitude: number | null;
    longitude: number | null;
    geoapifyKey: string | null;
}) {
    return (
        <section className="rounded-xl border border-hairline bg-surface p-5">
            <h2 className="text-lg leading-6 font-bold text-ink">Lokasi</h2>
            <p className="mt-1 text-sm leading-[22px] text-ink-soft tabular-nums">
                {latitude !== null && longitude !== null
                    ? `${latitude}, ${longitude}`
                    : 'Koordinat tidak tersedia.'}
            </p>
            <div className="mt-4">
                {latitude !== null &&
                longitude !== null &&
                geoapifyKey !== null &&
                geoapifyKey !== '' ? (
                    <LeafletMap
                        apiKey={geoapifyKey}
                        center={{ latitude, longitude }}
                        interactiveMarkers={false}
                        markers={[
                            {
                                id: 'kost',
                                latitude,
                                longitude,
                                label: 'Lokasi kost',
                            },
                        ]}
                        className="h-80 w-full rounded-lg border border-hairline"
                    />
                ) : (
                    <p className="rounded-md bg-status-rejected-bg px-3 py-2 text-sm leading-[22px] text-status-rejected">
                        Peta tidak tersedia karena koordinat atau kunci Geoapify
                        belum diisi.
                    </p>
                )}
            </div>
        </section>
    );
}
