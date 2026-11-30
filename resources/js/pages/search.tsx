import { Head } from '@inertiajs/react';
import { List, Map } from 'lucide-react';
import { useState } from 'react';
import {
    LandingBrand,
    LandingNavbar,
} from '@/components/landing/landing-navbar';
import { SearchEmptyState } from '@/components/search/search-empty-state';
import { SearchMapPanel } from '@/components/search/search-map-panel';
import { SearchPagination } from '@/components/search/search-pagination';
import { SearchResultCard } from '@/components/search/search-result-card';
import { SearchToolbar } from '@/components/search/search-toolbar';
import type {
    MasterOptions,
    Paginated,
    SearchFilters,
    SearchMarker,
    SearchResult,
} from '@/components/search/types';

type Props = {
    kosts: Paginated<SearchResult>;
    markers: SearchMarker[];
    markersTruncated: boolean;
    filters: SearchFilters;
    facilities: MasterOptions;
    rules: MasterOptions;
    geoapifyKey: string | null;
    markerLimit: number;
};

export default function Search({
    kosts,
    markers,
    markersTruncated,
    filters,
    facilities,
    rules,
    geoapifyKey,
    markerLimit,
}: Props) {
    const activeRuleIds = [...filters.aturan_kost, ...filters.aturan_kamar];
    const [mobileView, setMobileView] = useState<'daftar' | 'peta'>('daftar');

    return (
        <div className="flex min-h-screen flex-col bg-canvas font-brand">
            <Head title="Cari kost" />

            <a
                href="#konten-utama"
                className="sr-only rounded-lg bg-surface px-4 py-3 text-sm font-medium text-ink focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:ring-2 focus:ring-ink focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
            >
                Lewati ke konten utama
            </a>

            <LandingNavbar showRecommendations={false} sectionLinksToHome />

            <main
                id="konten-utama"
                className="mx-auto flex w-full max-w-[1200px] flex-1 flex-col gap-6 px-4 pt-8 pb-12 sm:px-6 lg:gap-8"
            >
                <header className="flex flex-col gap-2">
                    <h1 className="text-[28px] leading-9 font-extrabold text-ink lg:text-[32px]">
                        Cari Kost
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Jelajahi titik lokasi kost di peta dan saring sesuai
                        tipe kamar, fasilitas, serta aturan yang kamu butuhkan.
                    </p>
                </header>

                <SearchToolbar
                    filters={filters}
                    facilities={facilities}
                    rules={rules}
                    geoapifyKey={geoapifyKey}
                    total={kosts.total}
                />

                <div
                    role="group"
                    aria-label="Mode tampilan pencarian"
                    className="grid grid-cols-2 gap-1 rounded-lg border border-hairline bg-surface p-1 lg:hidden"
                >
                    <button
                        type="button"
                        aria-pressed={mobileView === 'daftar'}
                        onClick={() => setMobileView('daftar')}
                        className={`inline-flex h-10 items-center justify-center gap-2 rounded-md border text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none ${
                            mobileView === 'daftar'
                                ? 'border-ember-ink bg-ember-wash text-ember-ink'
                                : 'border-transparent text-ink-soft hover:text-ink'
                        }`}
                    >
                        <List className="size-4" aria-hidden="true" />
                        Daftar ({kosts.total})
                    </button>
                    <button
                        type="button"
                        aria-pressed={mobileView === 'peta'}
                        onClick={() => setMobileView('peta')}
                        className={`inline-flex h-10 items-center justify-center gap-2 rounded-md border text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none ${
                            mobileView === 'peta'
                                ? 'border-ember-ink bg-ember-wash text-ember-ink'
                                : 'border-transparent text-ink-soft hover:text-ink'
                        }`}
                    >
                        <Map className="size-4" aria-hidden="true" />
                        Peta
                    </button>
                </div>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-5 lg:items-start">
                    <div
                        className={`min-w-0 flex-col gap-4 lg:col-span-2 lg:flex ${
                            mobileView === 'peta' ? 'hidden' : 'flex'
                        }`}
                    >
                        <p className="text-sm leading-[22px] text-ink-soft tabular-nums">
                            {kosts.total === 0
                                ? 'Tidak ada kost yang cocok'
                                : `Menampilkan ${kosts.from ?? 0}–${kosts.to ?? 0} dari ${kosts.total} kost`}
                        </p>

                        {kosts.data.length === 0 ? (
                            <SearchEmptyState />
                        ) : (
                            <ul className="flex flex-col gap-4">
                                {kosts.data.map((kost) => (
                                    <li key={kost.id}>
                                        <SearchResultCard
                                            kost={kost}
                                            activeRuleIds={activeRuleIds}
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}

                        <SearchPagination results={kosts} />
                    </div>

                    <div
                        className={`min-w-0 lg:sticky lg:top-20 lg:col-span-3 lg:block ${
                            mobileView === 'daftar' ? 'hidden' : 'block'
                        }`}
                    >
                        <SearchMapPanel
                            markers={markers}
                            markersTruncated={markersTruncated}
                            markerLimit={markerLimit}
                            geoapifyKey={geoapifyKey}
                            filters={filters}
                        />
                    </div>
                </div>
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
