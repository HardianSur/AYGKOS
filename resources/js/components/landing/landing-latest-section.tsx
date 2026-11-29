import {
    LandingKostCard,
    type LandingKost,
} from '@/components/landing/landing-kost-card';

export function LandingLatestSection({ kosts }: { kosts: LandingKost[] }) {
    if (kosts.length === 0) {
        return null;
    }

    return (
        <section
            id="kost-terbaru"
            aria-labelledby="kost-terbaru-judul"
            className="mx-auto w-full max-w-[1200px] px-4 pb-10 sm:px-6"
        >
            <div className="flex flex-col gap-1 pb-5">
                <h2
                    id="kost-terbaru-judul"
                    className="text-lg leading-6 font-bold text-ink"
                >
                    Kost terbaru
                </h2>
                <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                    Kost yang baru bergabung di AYGKOS, lengkap dengan harga
                    mulai dan kamar tersedia.
                </p>
            </div>

            <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {kosts.map((kost) => (
                    <li key={kost.id}>
                        <LandingKostCard kost={kost} />
                    </li>
                ))}
            </ul>
        </section>
    );
}
