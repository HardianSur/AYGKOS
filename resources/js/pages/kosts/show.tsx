import { Head, Link, usePage } from '@inertiajs/react';
import { CheckCircle, ChevronRight, Flag, MapPin } from 'lucide-react';
import { useState } from 'react';
import { FacilityIcon } from '@/components/facility-icon';
import { FavoriteButton } from '@/components/favorite-button';
import {
    DetailGallery,
    type GalleryPhoto,
} from '@/components/kost/detail-gallery';
import {
    NearbyPlaces,
    formatDistance,
    type NearbyPlace,
} from '@/components/kost/nearby-places';
import {
    OtherRoomTypes,
    type OtherRoomType,
} from '@/components/kost/other-room-types';
import { LoginRequiredDialog } from '@/components/kost/login-required-dialog';
import { WhatsAppButton } from '@/components/kost/whatsapp-button';
import {
    LandingBrand,
    LandingNavbar,
} from '@/components/landing/landing-navbar';
import LeafletMap from '@/components/map/leaflet-map';
import { home, login } from '@/routes';
import { index } from '@/routes/kosts';

type Facility = {
    name: string;
    icon: string | null;
};

type NamedRule = {
    name: string;
};

type Specification = {
    name: string;
    value: string;
    unit: string | null;
    input_type: string;
};

type Props = {
    kost: {
        id: string;
        name: string;
        address: string;
        city: string;
        type: 'putra' | 'putri' | 'campur';
        description: string | null;
        latitude: number;
        longitude: number;
        facilities: Facility[];
        rules: NamedRule[];
    };
    roomType: {
        id: string;
        name: string;
        price_per_month: number;
        total_rooms: number;
        available_rooms: number;
        notes: string | null;
        specifications: Specification[];
        facilities: Facility[];
        rules: NamedRule[];
    };
    favorite_id: string | null;
    owner: {
        name: string;
    };
    photos: GalleryPhoto[];
    overlayIndex: number;
    otherRoomTypes: OtherRoomType[];
    whatsappUrl: string | null;
    nearbyPlaces: NearbyPlace[];
    geoapifyKey: string | null;
    loginRedirect: string;
    reportUrl: string;
    canReport: boolean;
};

const typeLabels: Record<Props['kost']['type'], string> = {
    putra: 'Putra',
    putri: 'Putri',
    campur: 'Campur',
};

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function specificationValue(specification: Specification): string {
    if (specification.input_type === 'boolean') {
        return specification.value === '1' ? 'Ya' : 'Tidak';
    }

    return specification.unit === null
        ? specification.value
        : `${specification.value} ${specification.unit}`;
}

export default function KostRoomTypeShow({
    kost,
    roomType,
    favorite_id,
    owner,
    photos,
    overlayIndex,
    otherRoomTypes,
    whatsappUrl,
    nearbyPlaces,
    geoapifyKey,
    loginRedirect,
    reportUrl,
    canReport,
}: Props) {
    const isAvailable = roomType.available_rooms > 0;
    const user = usePage().props.auth.user ?? null;
    const [reportLoginOpen, setReportLoginOpen] = useState(false);
    const whatsappLoginHref =
        user === null
            ? login.url({ query: { redirect: loginRedirect } })
            : null;

    const mapMarkers = nearbyPlaces.map((place) => ({
        id: `nearby-${place.category}-${place.name}`,
        latitude: place.latitude,
        longitude: place.longitude,
        label: `${place.name} · ${formatDistance(place.distance)}`,
    }));

    return (
        <div className="flex min-h-screen flex-col bg-canvas font-brand">
            <Head title={`${roomType.name} - ${kost.name}`} />

            <a
                href="#konten-utama"
                className="sr-only rounded-lg bg-surface px-4 py-3 text-sm font-medium text-ink focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:ring-2 focus:ring-ink focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
            >
                Lewati ke konten utama
            </a>

            <LandingNavbar />

            <main
                id="konten-utama"
                className="mx-auto flex w-full max-w-[1200px] flex-1 flex-col gap-6 px-4 pt-6 pb-12 sm:px-6 lg:gap-8"
            >
                <nav
                    aria-label="Navigasi lokasi halaman"
                    className="flex flex-wrap items-center gap-1.5 text-sm leading-5"
                >
                    <Link
                        href={home()}
                        className="rounded text-ink-soft underline-offset-2 hover:text-ember-ink hover:underline"
                    >
                        Beranda
                    </Link>
                    <ChevronRight
                        className="size-4 text-ink-soft"
                        aria-hidden="true"
                    />
                    <Link
                        href={index.url()}
                        className="rounded text-ink-soft underline-offset-2 hover:text-ember-ink hover:underline"
                    >
                        Cari Kost
                    </Link>
                    <ChevronRight
                        className="size-4 text-ink-soft"
                        aria-hidden="true"
                    />
                    <Link
                        href={index.url({ query: { kota: kost.city } })}
                        className="rounded text-ink-soft underline-offset-2 hover:text-ember-ink hover:underline"
                    >
                        {kost.city}
                    </Link>
                    <ChevronRight
                        className="size-4 text-ink-soft"
                        aria-hidden="true"
                    />
                    <span className="text-ink-soft">{kost.name}</span>
                    <ChevronRight
                        className="size-4 text-ink-soft"
                        aria-hidden="true"
                    />
                    <span className="text-ink" aria-current="page">
                        {roomType.name}
                    </span>
                </nav>

                <DetailGallery
                    photos={photos}
                    name={kost.name}
                    overlayIndex={overlayIndex}
                />

                <div className="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
                    <div className="flex flex-col gap-8 lg:col-span-8">
                        <section className="flex flex-col gap-4 border-b border-hairline pb-8">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center rounded-full bg-ember-wash px-3 py-1 text-xs leading-4 font-bold text-ember-ink">
                                    {roomType.name}
                                </span>
                                <span className="inline-flex items-center rounded-full bg-status-inactive-bg px-3 py-1 text-xs leading-4 font-bold text-status-inactive">
                                    Kost {typeLabels[kost.type]}
                                </span>
                                <span
                                    className={
                                        isAvailable
                                            ? 'inline-flex items-center rounded-full bg-status-approved-bg px-3 py-1 text-xs leading-4 font-bold text-status-approved tabular-nums'
                                            : 'inline-flex items-center rounded-full bg-status-inactive-bg px-3 py-1 text-xs leading-4 font-bold text-status-inactive'
                                    }
                                >
                                    {isAvailable
                                        ? `Tersedia ${roomType.available_rooms} kamar`
                                        : 'Kamar penuh'}
                                </span>
                            </div>

                            <div className="flex items-start justify-between gap-3">
                                <div className="flex min-w-0 flex-col gap-1">
                                    <h1 className="text-[28px] leading-9 font-extrabold text-ink lg:text-[32px]">
                                        {roomType.name}
                                    </h1>
                                    <p className="text-lg leading-7 font-medium text-ink-soft">
                                        {kost.name}
                                    </p>
                                </div>

                                <FavoriteButton
                                    roomTypeId={roomType.id}
                                    favoriteId={favorite_id}
                                    kostName={`${roomType.name} di ${kost.name}`}
                                    loginRedirect={loginRedirect}
                                    className="mt-1 shrink-0"
                                />
                            </div>

                            <p className="flex items-start gap-2 text-sm leading-[22px] text-ink-soft">
                                <MapPin
                                    className="mt-0.5 size-5 shrink-0 text-ember-ink"
                                    aria-hidden="true"
                                />
                                <span>{kost.address}</span>
                            </p>
                        </section>

                        {roomType.specifications.length > 0 && (
                            <section
                                aria-labelledby="judul-spesifikasi"
                                className="flex flex-col gap-4"
                            >
                                <h2
                                    id="judul-spesifikasi"
                                    className="text-lg leading-6 font-bold text-ink"
                                >
                                    Spesifikasi kamar
                                </h2>
                                <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    {roomType.specifications.map(
                                        (specification) => (
                                            <div
                                                key={specification.name}
                                                className="rounded-lg border border-hairline bg-surface p-4"
                                            >
                                                <dt className="text-xs leading-4 font-bold text-ink-soft">
                                                    {specification.name}
                                                </dt>
                                                <dd className="mt-1 text-sm leading-5 font-medium text-ink">
                                                    {specificationValue(
                                                        specification,
                                                    )}
                                                </dd>
                                            </div>
                                        ),
                                    )}
                                </dl>
                            </section>
                        )}

                        {roomType.facilities.length > 0 && (
                            <section
                                aria-labelledby="judul-fasilitas-kamar"
                                className="flex flex-col gap-4 border-t border-hairline pt-8"
                            >
                                <h2
                                    id="judul-fasilitas-kamar"
                                    className="text-lg leading-6 font-bold text-ink"
                                >
                                    Fasilitas kamar
                                </h2>
                                <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    {roomType.facilities.map((facility) => (
                                        <li
                                            key={facility.name}
                                            className="flex items-center gap-3 rounded-lg border border-hairline bg-surface p-3"
                                        >
                                            <span className="inline-flex size-9 shrink-0 items-center justify-center rounded-md border border-hairline bg-canvas text-ember-ink">
                                                <FacilityIcon
                                                    name={facility.icon ?? ''}
                                                    className="size-4"
                                                />
                                            </span>
                                            <span className="text-sm leading-5 font-medium text-ink">
                                                {facility.name}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {roomType.rules.length > 0 && (
                            <section
                                aria-labelledby="judul-aturan-kamar"
                                className="flex flex-col gap-4 border-t border-hairline pt-8"
                            >
                                <h2
                                    id="judul-aturan-kamar"
                                    className="text-lg leading-6 font-bold text-ink"
                                >
                                    Aturan khusus
                                </h2>
                                <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    {roomType.rules.map((rule) => (
                                        <li
                                            key={rule.name}
                                            className="flex items-center gap-3 rounded-lg border border-hairline bg-surface px-4 py-3"
                                        >
                                            <CheckCircle
                                                className="size-5 shrink-0 text-ember-ink"
                                                aria-hidden="true"
                                            />
                                            <span className="text-sm leading-[22px] text-ink">
                                                {rule.name}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {roomType.notes !== null &&
                            roomType.notes.trim() !== '' && (
                                <section
                                    aria-labelledby="judul-catatan"
                                    className="flex flex-col gap-3 border-t border-hairline pt-8"
                                >
                                    <h2
                                        id="judul-catatan"
                                        className="text-lg leading-6 font-bold text-ink"
                                    >
                                        Catatan pemilik
                                    </h2>
                                    <p className="max-w-[70ch] text-sm leading-[22px] whitespace-pre-line text-ink-soft">
                                        {roomType.notes}
                                    </p>
                                </section>
                            )}

                        {kost.description !== null &&
                            kost.description.trim() !== '' && (
                                <section
                                    aria-labelledby="judul-tentang-kost"
                                    className="flex flex-col gap-3 border-t border-hairline pt-8"
                                >
                                    <h2
                                        id="judul-tentang-kost"
                                        className="text-lg leading-6 font-bold text-ink"
                                    >
                                        Tentang kost ini
                                    </h2>
                                    <p className="max-w-[70ch] text-sm leading-[22px] whitespace-pre-line text-ink-soft">
                                        {kost.description}
                                    </p>
                                </section>
                            )}

                        {kost.facilities.length > 0 && (
                            <section
                                aria-labelledby="judul-fasilitas-umum"
                                className="flex flex-col gap-4 border-t border-hairline pt-8"
                            >
                                <h2
                                    id="judul-fasilitas-umum"
                                    className="text-lg leading-6 font-bold text-ink"
                                >
                                    Fasilitas umum
                                </h2>
                                <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    {kost.facilities.map((facility) => (
                                        <li
                                            key={facility.name}
                                            className="flex items-center gap-3 rounded-lg border border-hairline bg-surface p-3"
                                        >
                                            <span className="inline-flex size-9 shrink-0 items-center justify-center rounded-md border border-hairline bg-canvas text-ember-ink">
                                                <FacilityIcon
                                                    name={facility.icon ?? ''}
                                                    className="size-4"
                                                />
                                            </span>
                                            <span className="text-sm leading-5 font-medium text-ink">
                                                {facility.name}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {kost.rules.length > 0 && (
                            <section
                                aria-labelledby="judul-aturan-kost"
                                className="flex flex-col gap-4 border-t border-hairline pt-8"
                            >
                                <h2
                                    id="judul-aturan-kost"
                                    className="text-lg leading-6 font-bold text-ink"
                                >
                                    Aturan kost
                                </h2>
                                <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    {kost.rules.map((rule) => (
                                        <li
                                            key={rule.name}
                                            className="flex items-center gap-3 rounded-lg border border-hairline bg-surface px-4 py-3"
                                        >
                                            <CheckCircle
                                                className="size-5 shrink-0 text-ember-ink"
                                                aria-hidden="true"
                                            />
                                            <span className="text-sm leading-[22px] text-ink">
                                                {rule.name}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        <section
                            aria-labelledby="judul-lokasi"
                            className="flex flex-col gap-4 border-t border-hairline pt-8"
                        >
                            <h2
                                id="judul-lokasi"
                                className="text-lg leading-6 font-bold text-ink"
                            >
                                Lokasi Sekitar
                            </h2>
                            <p className="text-sm leading-[22px] text-ink-soft">
                                {kost.address}, {kost.city}
                            </p>

                            {geoapifyKey === null ? (
                                <p className="rounded-xl border border-dashed border-field bg-surface px-4 py-10 text-center text-sm leading-[22px] text-ink-soft">
                                    Peta sedang tidak tersedia.
                                </p>
                            ) : (
                                <LeafletMap
                                    apiKey={geoapifyKey}
                                    center={{
                                        latitude: kost.latitude,
                                        longitude: kost.longitude,
                                    }}
                                    centerMarker="ring"
                                    markers={mapMarkers}
                                    fitMarkers
                                    className="h-64 w-full rounded-xl border border-hairline"
                                />
                            )}

                            <NearbyPlaces places={nearbyPlaces} />
                        </section>
                    </div>

                    <aside
                        aria-label="Informasi harga dan kontak pemilik"
                        className="lg:sticky lg:top-20 lg:col-span-4"
                    >
                        <div className="flex flex-col gap-5 rounded-xl border border-hairline bg-surface p-6">
                            <div className="flex flex-col gap-1 border-b border-hairline pb-4">
                                <p className="text-xs leading-4 font-bold text-ink-soft">
                                    Harga sewa
                                </p>
                                <p className="tabular-nums">
                                    <span className="text-[28px] leading-9 font-extrabold text-ink">
                                        {rupiah.format(
                                            roomType.price_per_month,
                                        )}
                                    </span>
                                    <span className="text-sm leading-[22px] text-ink-soft">
                                        {' '}
                                        / bulan
                                    </span>
                                </p>
                                <p
                                    className={
                                        isAvailable
                                            ? 'text-sm leading-[22px] text-status-approved tabular-nums'
                                            : 'text-sm leading-[22px] text-status-inactive'
                                    }
                                >
                                    {isAvailable
                                        ? `${roomType.available_rooms} dari ${roomType.total_rooms} kamar tersedia`
                                        : 'Kamar sedang penuh'}
                                </p>
                            </div>

                            <div className="flex items-center gap-3 rounded-lg border border-hairline bg-canvas p-3.5">
                                <span
                                    aria-hidden="true"
                                    className="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-ember-wash text-sm font-bold text-ember-ink"
                                >
                                    {owner.name.slice(0, 1).toUpperCase()}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm leading-5 font-bold text-ink">
                                        {owner.name}
                                    </p>
                                    <p className="text-xs leading-4 text-ink-soft">
                                        Pemilik kost
                                    </p>
                                </div>
                            </div>

                            <WhatsAppButton
                                url={whatsappUrl}
                                loginHref={whatsappLoginHref}
                            />

                            {canReport &&
                                (user === null ? (
                                    <button
                                        type="button"
                                        onClick={() => setReportLoginOpen(true)}
                                        className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg border border-hairline bg-surface px-4 text-sm leading-5 font-bold text-ink transition-colors hover:border-ember-ink hover:text-ember-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                                    >
                                        <Flag
                                            className="size-4 shrink-0"
                                            aria-hidden="true"
                                        />
                                        Laporkan kamar ini
                                    </button>
                                ) : (
                                    <Link
                                        href={reportUrl}
                                        className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg border border-hairline bg-surface px-4 text-sm leading-5 font-bold text-ink transition-colors hover:border-ember-ink hover:text-ember-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                                    >
                                        <Flag
                                            className="size-4 shrink-0"
                                            aria-hidden="true"
                                        />
                                        Laporkan kamar ini
                                    </Link>
                                ))}

                            <p className="text-xs leading-4 text-ink-soft">
                                Tanpa biaya perantara. Kamu akan terhubung
                                langsung dengan pemilik kost melalui WhatsApp.
                            </p>

                            <Link
                                href={index.url({
                                    query: { kota: kost.city },
                                })}
                                className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg border border-hairline bg-surface px-4 text-sm leading-5 font-bold text-ink transition-colors hover:border-ember-ink hover:text-ember-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                            >
                                Lihat kost lain di {kost.city}
                            </Link>
                        </div>
                    </aside>
                </div>

                <OtherRoomTypes
                    kostId={kost.id}
                    kostName={kost.name}
                    roomTypes={otherRoomTypes}
                    loginRedirect={loginRedirect}
                />
            </main>

            <LoginRequiredDialog
                open={reportLoginOpen}
                onOpenChange={setReportLoginOpen}
                title="Masuk untuk melaporkan"
                description="Untuk melaporkan kamar ini, masuk dulu. Setelah masuk, kamu kembali ke halaman ini dan formulir aduan terbuka dengan kamar ini terisi."
                redirect={loginRedirect}
            />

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
