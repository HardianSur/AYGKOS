import { Head } from '@inertiajs/react';
import { LandingCities } from '@/components/landing/landing-cities';
import { LandingHero } from '@/components/landing/landing-hero';
import type { LandingKost } from '@/components/landing/landing-kost-card';
import { LandingLatestSection } from '@/components/landing/landing-latest-section';
import {
    LandingBrand,
    LandingNavbar,
} from '@/components/landing/landing-navbar';

type Props = {
    kosts: LandingKost[];
    geoapifyKey: string | null;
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
        className: 'h-56 object-cover sm:h-72 lg:h-[248px]',
        sizes: '(min-width: 1024px) 34vw, 100vw',
    },
    {
        key: 'hero-2',
        src: '/images/landing/hero-2.webp',
        src2x: '/images/landing/hero-2@2x.webp',
        alt: 'Sudut meja belajar kamar kost bersih dengan rak buku kayu dan lampu baca',
        width: 800,
        height: 800,
        priority: false,
        className: 'h-40 object-cover lg:h-[368px]',
        sizes: '(min-width: 1024px) 24vw, 100vw',
    },
    {
        key: 'hero-3',
        src: '/images/landing/hero-3.webp',
        src2x: '/images/landing/hero-3@2x.webp',
        alt: 'Interior kamar kost luas dengan lemari pakaian kayu terang dan kamar mandi dalam',
        width: 800,
        height: 600,
        priority: false,
        className: 'h-40 object-cover lg:h-[184px]',
        sizes: '(min-width: 1024px) 24vw, 100vw',
    },
] as const;

export default function Landing({ kosts, geoapifyKey }: Props) {
    return (
        <div className="flex min-h-screen flex-col bg-canvas font-brand">
            <Head title="Kost untuk mahasiswa" />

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
                <LandingHero
                    kostCount={kosts.length}
                    geoapifyKey={geoapifyKey}
                    heroPhotos={heroPhotos}
                />
                <LandingLatestSection kosts={kosts} />
                <LandingCities />
            </main>

            <footer className="border-t border-hairline bg-surface">
                <div className="mx-auto flex w-full max-w-[1200px] flex-col gap-2 px-4 py-8 sm:px-6">
                    <LandingBrand />
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Marketplace kost untuk mahasiswa. Hubungi pemilik
                        langsung lewat WhatsApp.
                    </p>
                    <p className="text-sm leading-[22px] text-ink-soft">
                        © 2026 AYGKOS. Seluruh hak cipta dilindungi.
                    </p>
                </div>
            </footer>
        </div>
    );
}
