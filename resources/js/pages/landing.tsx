import { Head } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { LandingCities } from '@/components/landing/landing-cities';
import type { LandingKost } from '@/components/landing/landing-kost-card';
import { LandingLatestSection } from '@/components/landing/landing-latest-section';
import {
    LandingBrand,
    LandingNavbar,
} from '@/components/landing/landing-navbar';
import { LandingSearchPanel } from '@/components/landing/landing-search-panel';
type Props = {
    kosts: LandingKost[];
    cities: string[];
};

const heroPhotos = [
    {
        key: 'hero-1',
        src: '/images/landing/hero-1.webp',
        src2x: '/images/landing/hero-1@2x.webp',
        alt: 'Kamar kost modern dengan pencahayaan alami, tempat tidur rapi, dan meja belajar menghadap jendela',
        width: 800,
        height: 600,
        priority: true,
        className: 'h-56 w-full rounded-xl object-cover sm:h-72 lg:h-[248px]',
        sizes: '(min-width: 1024px) 58vw, 100vw',
    },
    {
        key: 'hero-2',
        src: '/images/landing/hero-2.webp',
        src2x: '/images/landing/hero-2@2x.webp',
        alt: 'Sudut meja belajar kamar kost bersih dengan rak buku kayu dan lampu baca',
        width: 800,
        height: 800,
        priority: false,
        className: 'h-40 w-full rounded-xl object-cover lg:h-[168px]',
        sizes: '(min-width: 1024px) 42vw, 100vw',
    },
    {
        key: 'hero-3',
        src: '/images/landing/hero-3.webp',
        src2x: '/images/landing/hero-3@2x.webp',
        alt: 'Interior kamar kost luas dengan lemari pakaian kayu terang dan kamar mandi dalam',
        width: 800,
        height: 600,
        priority: false,
        className: 'h-40 w-full rounded-xl object-cover lg:h-[184px]',
        sizes: '(min-width: 1024px) 42vw, 100vw',
    },
] as const;

export default function Landing({ kosts, cities }: Props) {
    const hasKosts = kosts.length > 0;

    return (
        <div className="flex min-h-screen flex-col bg-canvas font-brand">
            <Head title="AYGKOS - Kost untuk mahasiswa" />

            <a
                href="#konten-utama"
                className="sr-only rounded-lg bg-surface px-4 py-3 text-sm font-medium text-ink focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:ring-2 focus:ring-ink focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
            >
                Lewati ke konten utama
            </a>

            <LandingNavbar />

            <main
                id="konten-utama"
                className="flex flex-1 flex-col gap-10 pt-8 pb-4"
            >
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
                                Telusuri pilihan kamar kost nyaman di sekitar
                                kampus dengan informasi harga bulanan yang
                                transparan dan ketersediaan kamar terkini.
                            </p>
                            <LandingSearchPanel />
                        </div>

                        <div className="flex flex-col gap-3 lg:col-span-6">
                            <div className="grid gap-3 sm:grid-cols-2">
                                {heroPhotos.map((photo) => (
                                    <img
                                        key={photo.key}
                                        src={photo.src}
                                        srcSet={`${photo.src} 800w, ${photo.src2x} 1440w`}
                                        sizes={photo.sizes}
                                        width={photo.width}
                                        height={photo.height}
                                        alt={photo.alt}
                                        loading={
                                            photo.priority ? 'eager' : 'lazy'
                                        }
                                        fetchPriority={
                                            photo.priority ? 'high' : 'auto'
                                        }
                                        decoding="async"
                                        className={photo.className}
                                    />
                                ))}
                            </div>
                            {hasKosts && (
                                <a
                                    href="#kost-terbaru"
                                    className="inline-flex h-12 items-center justify-center gap-2 rounded-lg bg-ember px-4 text-sm font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none dark:text-canvas"
                                >
                                    Cari Sekarang
                                    <ArrowRight
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </a>
                            )}
                        </div>
                    </div>
                </section>

                <LandingLatestSection kosts={kosts} />
                <LandingCities cities={cities} />
            </main>

            <footer className="border-t border-hairline bg-surface">
                <div className="mx-auto flex w-full max-w-[1200px] flex-col gap-2 px-4 py-8 sm:px-6">
                    <LandingBrand />
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Marketplace kost untuk mahasiswa. Hubungi pemilik
                        langsung lewat WhatsApp.
                    </p>
                </div>
            </footer>
        </div>
    );
}
