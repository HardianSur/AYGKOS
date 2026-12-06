import type { ReactNode } from 'react';
import {
    LandingBrand,
    LandingNavbar,
} from '@/components/landing/landing-navbar';

/**
 * Bingkai halaman aduan untuk Customer. Navbar publik tetap tiga menu sesuai
 * FR-FAV-05; tautan Aduan Saya ada di dropdown pengguna.
 */
export function ComplaintPublicShell({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-canvas font-brand">
            <a
                href="#konten-utama"
                className="sr-only rounded-lg bg-surface px-4 py-3 text-sm font-medium text-ink focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:ring-2 focus:ring-ink focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
            >
                Lewati ke konten utama
            </a>

            <LandingNavbar />

            <main
                id="konten-utama"
                className="mx-auto flex w-full max-w-[1000px] flex-1 flex-col gap-6 px-4 pt-8 pb-12 sm:px-6 lg:gap-8"
            >
                {children}
            </main>

            <footer className="border-t border-hairline bg-surface">
                <div className="mx-auto flex w-full max-w-[1000px] flex-col gap-2 px-4 py-8 sm:px-6">
                    <LandingBrand />
                    <p className="text-sm leading-[22px] text-ink-soft">
                        Aduan Anda membantu AYGKOS menjaga data kost tetap dapat
                        dipercaya.
                    </p>
                </div>
            </footer>
        </div>
    );
}
