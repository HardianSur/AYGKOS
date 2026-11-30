import { MapPin } from 'lucide-react';
import { cn } from '@/lib/utils';

export type LandingCity = {
    name: string;
    photo_url: string | null;
    kost_count: number;
};

/**
 * Kota dengan kost terbanyak pada daftar, hanya bila pemenangnya tunggal.
 * Dipakai untuk satu sorotan jingga yang punya alasan, bukan dekorasi.
 */
function mostKostCity(cities: LandingCity[]): string | null {
    if (cities.length < 2) {
        return null;
    }

    const sorted = [...cities].sort((a, b) => b.kost_count - a.kost_count);

    return sorted[0].kost_count > sorted[1].kost_count ? sorted[0].name : null;
}

function CityLabel({ city }: { city: LandingCity }) {
    return (
        <div className="flex flex-col gap-0.5">
            <span className="text-lg leading-6 font-bold">{city.name}</span>
            <span className="text-xs leading-4 tabular-nums opacity-80">
                {city.kost_count} kost
            </span>
        </div>
    );
}

function LandingCityCard({
    city,
    highlighted,
}: {
    city: LandingCity;
    highlighted: boolean;
}) {
    const shell = cn(
        'relative h-full min-h-32 overflow-hidden rounded-xl border bg-surface',
        highlighted ? 'border-ember' : 'border-hairline',
    );

    const badge = highlighted ? (
        <span className="absolute top-3 left-3 rounded-full bg-ember px-2.5 py-1 text-xs leading-4 font-bold text-ink dark:text-canvas">
            Terbanyak
        </span>
    ) : null;

    if (city.photo_url === null) {
        return (
            <div
                className={cn(shell, 'flex flex-col justify-end p-4 text-ink')}
            >
                {badge}
                <CityLabel city={city} />
            </div>
        );
    }

    return (
        <div className={shell}>
            <img
                src={city.photo_url}
                alt={`Suasana ${city.name}`}
                width={1200}
                height={896}
                loading="lazy"
                decoding="async"
                className="h-full w-full object-cover"
            />
            {/* Scrim gelap di bawah supaya nama kota tetap kontras di atas foto apa pun. */}
            <div
                aria-hidden="true"
                className="absolute inset-x-0 bottom-0 h-3/5 bg-linear-to-t from-black/75 via-black/25 to-transparent"
            />
            {badge}
            <div className="absolute inset-x-0 bottom-0 p-4 text-white">
                <CityLabel city={city} />
            </div>
        </div>
    );
}

export function LandingCities({ cities }: { cities: LandingCity[] }) {
    if (cities.length === 0) {
        return null;
    }

    const highlighted = mostKostCity(cities);

    return (
        <section
            id="lokasi-populer"
            aria-labelledby="lokasi-populer-judul"
            className="mx-auto w-full max-w-[1200px] scroll-mt-20 px-4 pb-10 sm:px-6"
        >
            <div className="flex flex-col gap-1 pb-5">
                <h2
                    id="lokasi-populer-judul"
                    className="text-lg leading-6 font-bold text-ink"
                >
                    Lokasi populer
                </h2>
                <p className="flex items-center gap-1.5 text-sm leading-[22px] text-ink-soft">
                    <MapPin className="size-4 shrink-0" aria-hidden="true" />
                    Kota tempat kost pada rekomendasi di atas berada.
                </p>
            </div>

            <ul className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                {cities.map((city) => (
                    <li key={city.name} className="h-40 lg:h-56">
                        <LandingCityCard
                            city={city}
                            highlighted={highlighted === city.name}
                        />
                    </li>
                ))}
            </ul>
        </section>
    );
}
