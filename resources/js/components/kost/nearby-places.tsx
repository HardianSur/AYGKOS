export type NearbyPlace = {
    name: string;
    category: string;
    distance: number;
    latitude: number;
    longitude: number;
};

const categoryLabels: Record<string, string> = {
    public_transport: 'Transportasi umum',
    'commercial.supermarket': 'Supermarket',
    'healthcare.hospital': 'Rumah sakit',
    'catering.restaurant': 'Restoran',
    'education.university': 'Universitas',
};

export function formatDistance(meters: number): string {
    return meters < 1000
        ? `${meters} m`
        : `${(meters / 1000).toFixed(1).replace('.', ',')} km`;
}

/**
 * Daftar tempat terdekat di sekitar kost. Tidak dirender bila data kosong;
 * judul bagian disediakan oleh section "Lokasi Sekitar" pemanggil.
 */
export function NearbyPlaces({ places }: { places: NearbyPlace[] }) {
    if (places.length === 0) {
        return null;
    }

    return (
        <ul className="grid grid-cols-1 gap-3 sm:grid-cols-3">
            {places.map((place) => (
                <li
                    key={`${place.category}-${place.name}`}
                    className="flex flex-col gap-1 rounded-lg border border-hairline bg-surface p-3.5"
                >
                    <span className="text-xs leading-4 font-bold text-ink-soft">
                        {categoryLabels[place.category] ?? place.category}
                    </span>
                    <span className="text-sm leading-5 font-medium text-ink">
                        {place.name}
                    </span>
                    <span className="text-sm leading-[22px] text-ink-soft tabular-nums">
                        {formatDistance(place.distance)}
                    </span>
                </li>
            ))}
        </ul>
    );
}
