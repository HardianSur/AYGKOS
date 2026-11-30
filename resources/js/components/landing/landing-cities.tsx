import { ArrowRight } from 'lucide-react';
import { cn } from '@/lib/utils';

type LandingCity = {
    name: string;
    photo: string;
    /** Kartu tinggi menjangkau dua baris grid pada layar lebar. */
    tall: boolean;
};

/**
 * Kota populer ditulis statis: daftarnya tidak bergantung pada kost yang
 * kebetulan sedang tampil, dan setiap kota punya aset di `public/images/landing`.
 */
const cities: LandingCity[] = [
    { name: 'Jakarta', photo: '/images/landing/city-jakarta.webp', tall: true },
    {
        name: 'Bandung',
        photo: '/images/landing/city-bandung.webp',
        tall: false,
    },
    {
        name: 'Yogyakarta',
        photo: '/images/landing/city-yogyakarta.webp',
        tall: false,
    },
    { name: 'Bali', photo: '/images/landing/city-bali.webp', tall: true },
    {
        name: 'Surabaya',
        photo: '/images/landing/city-surabaya.webp',
        tall: false,
    },
    { name: 'Medan', photo: '/images/landing/city-medan.webp', tall: false },
    {
        name: 'Semarang',
        photo: '/images/landing/city-semarang.webp',
        tall: true,
    },
];

function CityCard({
    city,
    hasRecommendations,
}: {
    city: LandingCity;
    hasRecommendations: boolean;
}) {
    const body = (
        <>
            <img
                src={city.photo}
                alt={`Suasana ${city.name}`}
                width={1200}
                height={896}
                loading="lazy"
                decoding="async"
                className="h-full w-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"
            />
            {/* Scrim gelap supaya nama kota tetap kontras di atas foto apa pun. */}
            <div
                aria-hidden="true"
                className="absolute inset-x-0 bottom-0 h-1/2 bg-linear-to-t from-black/70 via-black/10 to-transparent"
            />

            <div className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 p-3 lg:p-4">
                <span className="text-lg leading-6 font-bold text-white">
                    {city.name}
                </span>

                {hasRecommendations && (
                    <span
                        aria-hidden="true"
                        className="inline-flex size-9 shrink-0 items-center justify-center rounded-full border border-white/50 bg-black/30 text-white group-hover:border-ember group-hover:bg-ember group-hover:text-ink dark:group-hover:text-canvas"
                    >
                        <ArrowRight className="size-4" />
                    </span>
                )}
            </div>
        </>
    );

    if (!hasRecommendations) {
        return (
            <div className="relative h-48 overflow-hidden rounded-xl border border-hairline bg-surface lg:h-full">
                {body}
            </div>
        );
    }

    return (
        <a
            href="#rekomendasi"
            aria-label={`${city.name}: lihat rekomendasi kost`}
            className="group relative block h-48 overflow-hidden rounded-xl border border-hairline bg-surface transition-colors hover:border-ember focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none lg:h-full"
        >
            {body}
        </a>
    );
}

export function LandingCities({
    hasRecommendations,
}: {
    hasRecommendations: boolean;
}) {
    return (
        <section
            id="lokasi-populer"
            aria-labelledby="lokasi-populer-judul"
            className="mx-auto w-full max-w-[1200px] scroll-mt-20 px-4 pb-10 sm:px-6"
        >
            <h2
                id="lokasi-populer-judul"
                className="pb-5 text-lg leading-6 font-bold text-ink"
            >
                Lokasi Populer
            </h2>

            <ul className="grid grid-cols-2 gap-3 lg:grid-flow-col lg:grid-cols-5 lg:grid-rows-[184px_184px] lg:gap-4">
                {cities.map((city) => (
                    <li
                        key={city.name}
                        className={cn(city.tall && 'lg:row-span-2')}
                    >
                        <CityCard
                            city={city}
                            hasRecommendations={hasRecommendations}
                        />
                    </li>
                ))}
            </ul>
        </section>
    );
}
