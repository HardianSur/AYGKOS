import { ArrowRight } from 'lucide-react';
import { LandingSearchPanel } from '@/components/landing/landing-search-panel';
import { cn } from '@/lib/utils';

type HeroPhoto = {
    key: string;
    src: string;
    src2x: string;
    alt: string;
    width: number;
    height: number;
    priority: boolean;
    className: string;
    sizes: string;
};

function HeroPhoto({ photo }: { photo: HeroPhoto }) {
    return (
        <img
            src={photo.src}
            srcSet={`${photo.src} 800w, ${photo.src2x} 1440w`}
            sizes={photo.sizes}
            width={photo.width}
            height={photo.height}
            alt={photo.alt}
            loading={photo.priority ? 'eager' : 'lazy'}
            fetchPriority={photo.priority ? 'high' : 'auto'}
            decoding="async"
            className={cn(
                'w-full rounded-xl border border-hairline bg-surface object-cover',
                photo.className,
            )}
        />
    );
}

export function LandingHero({
    kostCount,
    geoapifyKey,
    heroPhotos,
}: {
    kostCount: number;
    geoapifyKey: string | null;
    heroPhotos: readonly HeroPhoto[];
}) {
    const [first, second, third] = heroPhotos;

    return (
        <section
            aria-labelledby="hero-judul"
            className="mx-auto w-full max-w-[1200px] px-4 sm:px-6"
        >
            <div className="grid gap-8 lg:grid-cols-12 lg:items-center">
                <div className="flex flex-col gap-4 lg:col-span-6">
                    <p className="inline-flex w-fit items-center rounded-full border border-hairline bg-surface px-3 py-1 text-xs leading-4 font-bold text-ink-soft">
                        Untuk mahasiswa, di mana saja
                    </p>
                    <h1
                        id="hero-judul"
                        className="text-[30px] leading-[38px] font-extrabold tracking-normal text-ink lg:text-[38px] lg:leading-[46px]"
                    >
                        Temukan kost yang terasa seperti rumah.
                    </h1>
                    <p className="max-w-[70ch] text-base leading-[26px] text-ink-soft">
                        Telusuri pilihan kamar kost nyaman di sekitar kampus
                        dengan informasi harga bulanan yang transparan dan
                        ketersediaan kamar terkini.
                    </p>
                    <div id="cari-kost" className="scroll-mt-20">
                        <LandingSearchPanel geoapifyKey={geoapifyKey} />
                    </div>
                </div>

                <div className="hidden lg:col-span-6 lg:grid lg:grid-cols-12 lg:items-start lg:gap-4">
                    <div className="flex flex-col gap-3 lg:col-span-7 lg:gap-4">
                        <HeroPhoto photo={first} />
                        <HeroPhoto photo={third} />
                    </div>

                    <div className="flex flex-col gap-3 lg:col-span-5 lg:gap-4">
                        <HeroPhoto photo={second} />
                        {kostCount > 0 && (
                            <a
                                href="#rekomendasi"
                                className="inline-flex h-16 items-center justify-between gap-2 rounded-xl bg-ember px-4 text-sm leading-5 font-bold text-ink hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none dark:text-canvas"
                            >
                                Cari Sekarang
                                <ArrowRight
                                    className="size-5 shrink-0"
                                    aria-hidden="true"
                                />
                            </a>
                        )}
                    </div>
                </div>
            </div>
        </section>
    );
}
