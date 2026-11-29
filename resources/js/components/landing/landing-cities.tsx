import { MapPin } from 'lucide-react';

export function LandingCities({ cities }: { cities: string[] }) {
    if (cities.length === 0) {
        return null;
    }

    return (
        <section
            id="lokasi-populer"
            aria-labelledby="lokasi-populer-judul"
            className="mx-auto w-full max-w-[1200px] px-4 pb-10 sm:px-6"
        >
            <div className="flex flex-col gap-1 pb-5">
                <h2
                    id="lokasi-populer-judul"
                    className="text-lg leading-6 font-bold text-ink"
                >
                    Lokasi populer
                </h2>
                <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                    Kota tempat kost terbaru berada.
                </p>
            </div>

            <ul className="flex flex-wrap gap-2">
                {cities.map((city) => (
                    <li
                        key={city}
                        className="inline-flex items-center gap-2 rounded-full border border-hairline bg-surface px-4 py-2 text-sm leading-[22px] font-medium text-ink"
                    >
                        <MapPin
                            className="size-4 shrink-0 text-ink-soft"
                            aria-hidden="true"
                        />
                        {city}
                    </li>
                ))}
            </ul>
        </section>
    );
}
