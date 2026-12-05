import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    HeartOff,
    ImageOff,
    MapPin,
    MessageCircle,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    LandingBrand,
    LandingNavbar,
} from '@/components/landing/landing-navbar';
import { SearchPagination } from '@/components/search/search-pagination';
import type { KostType, Paginated } from '@/components/search/types';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import {
    destroy,
    destroyAll,
    index as favoritesIndex,
} from '@/routes/favorites';
import { index as kostsIndex } from '@/routes/kosts';
import { show } from '@/routes/kosts/rooms';

type FavoriteStatus = 'tersedia' | 'penuh' | 'tidak_tersedia';

type FavoriteItem = {
    id: string;
    room_type_id: string | null;
    room_type_name: string | null;
    kost_id: string | null;
    kost_name: string | null;
    city: string | null;
    kost_type: KostType | null;
    price_per_month: number | null;
    available_rooms: number | null;
    status: FavoriteStatus;
    photo_url: string | null;
    whatsapp_url: string | null;
};

type FavoriteFilter = 'semua' | KostType;

type FavoriteFilters = {
    tipe: KostType | null;
};

const filterOptions: { value: FavoriteFilter; label: string }[] = [
    { value: 'semua', label: 'Semua' },
    { value: 'putra', label: 'Putra' },
    { value: 'putri', label: 'Putri' },
    { value: 'campur', label: 'Campur' },
];

const typeLabels: Record<KostType, string> = {
    putra: 'Putra',
    putri: 'Putri',
    campur: 'Campur',
};

const statusStyles: Record<FavoriteStatus, string> = {
    tersedia: 'bg-status-approved-bg text-status-approved',
    penuh: 'bg-status-pending-bg text-status-pending',
    tidak_tersedia: 'bg-status-inactive-bg text-status-inactive',
};

const statusLabels: Record<FavoriteStatus, string> = {
    tersedia: 'Tersedia',
    penuh: 'Kamar penuh',
    tidak_tersedia: 'Tidak tersedia',
};

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none';

/**
 * Daftar tipe kamar favorit Customer. Status ketersediaan datang dari server
 * dan dihitung ulang setiap kunjungan, jadi harga, nama, dan status selalu
 * nilai terbaru tanpa snapshot di tabel favorit.
 */
export default function FavoritesIndex({
    favorites,
    filters,
}: {
    favorites: Paginated<FavoriteItem>;
    filters: FavoriteFilters;
}) {
    const activeFilter = filters.tipe ?? 'semua';

    return (
        <div className="flex min-h-screen flex-col bg-canvas font-brand">
            <Head title="Tipe Kamar Favorit" />

            <a
                href="#konten-utama"
                className="sr-only rounded-lg bg-surface px-4 py-3 text-sm font-medium text-ink focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:ring-2 focus:ring-ink focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
            >
                Lewati ke konten utama
            </a>

            <LandingNavbar />

            <main
                id="konten-utama"
                className="mx-auto flex w-full max-w-[1100px] flex-1 flex-col gap-6 px-4 pt-8 pb-12 sm:px-6 lg:gap-8"
            >
                <header className="flex flex-col justify-between gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end">
                    <div className="space-y-2">
                        <h1 className="text-[28px] leading-9 font-extrabold text-ink lg:text-[32px]">
                            Tipe Kamar Favorit
                        </h1>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            Daftar tipe kamar kost yang kamu simpan. Cek
                            fasilitas, harga bulanan, atau hubungi pemilik
                            langsung lewat WhatsApp.
                        </p>
                    </div>

                    <Button
                        asChild
                        variant="secondary"
                        className="h-10 shrink-0 rounded-lg border border-hairline bg-surface text-ink hover:bg-canvas focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                    >
                        <Link href={kostsIndex.url()} preserveScroll>
                            Cari kost lain
                            <ArrowRight className="size-4" aria-hidden="true" />
                        </Link>
                    </Button>
                </header>

                <nav
                    aria-label="Filter tipe kost"
                    className="flex flex-wrap gap-2"
                >
                    {filterOptions.map((option) => {
                        const active = activeFilter === option.value;

                        return (
                            <Link
                                key={option.value}
                                href={
                                    option.value === 'semua'
                                        ? favoritesIndex.url()
                                        : favoritesIndex.url({
                                              query: { tipe: option.value },
                                          })
                                }
                                preserveScroll
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'inline-flex h-10 items-center rounded-full border px-4 text-sm leading-5 font-medium transition-colors',
                                    focusRing,
                                    active
                                        ? 'border-ember bg-ember text-ink dark:text-canvas'
                                        : 'border-hairline bg-surface text-ink-soft hover:text-ink',
                                )}
                            >
                                {option.label}
                            </Link>
                        );
                    })}
                </nav>

                {favorites.total === 0 ? (
                    <EmptyState />
                ) : favorites.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-12 text-center">
                        <p className="text-sm leading-[22px] text-ink-soft">
                            Halaman ini tidak berisi favorit.
                        </p>
                        <Button variant="secondary" asChild>
                            <Link href={favorites.first_page_url}>
                                Kembali ke halaman pertama
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <>
                        <p className="text-sm leading-[22px] text-ink-soft tabular-nums">
                            Menampilkan {favorites.from ?? 0}–
                            {favorites.to ?? 0} dari {favorites.total} tipe
                            kamar
                        </p>

                        <FavoritesList
                            key={`${activeFilter}-${favorites.current_page}`}
                            favorites={favorites}
                        />
                    </>
                )}

                <SearchPagination
                    results={favorites}
                    label="Navigasi halaman favorit"
                    totalLabel="favorit"
                />
            </main>

            <footer className="border-t border-hairline bg-surface">
                <div className="mx-auto flex w-full max-w-[1100px] flex-col gap-2 px-4 py-8 sm:px-6">
                    <LandingBrand />
                    <p className="text-sm leading-[22px] text-ink-soft">
                        AYGKOS membantu kamu membandingkan kost dengan data yang
                        jelas dan terbaru.
                    </p>
                </div>
            </footer>
        </div>
    );
}

function FavoritesList({ favorites }: { favorites: Paginated<FavoriteItem> }) {
    const [selected, setSelected] = useState<Set<string>>(new Set());
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const pageIds = favorites.data.map((favorite) => favorite.id);
    const selectedIds = pageIds.filter((id) => selected.has(id));
    const allSelected =
        pageIds.length > 0 && selectedIds.length === pageIds.length;
    const partiallySelected = selectedIds.length > 0 && !allSelected;

    function toggleAll(checked: boolean): void {
        setSelected(checked ? new Set(pageIds) : new Set());
    }

    function toggle(id: string, checked: boolean): void {
        setSelected((previous) => {
            const next = new Set(previous);

            if (checked) {
                next.add(id);
            } else {
                next.delete(id);
            }

            return next;
        });
    }

    function removeSelected(): void {
        if (selectedIds.length === 0) {
            return;
        }

        setDeleting(true);

        router.delete(destroyAll.url(), {
            data: { ids: selectedIds },
            preserveScroll: true,
            onSuccess: () => {
                setSelected(new Set());
                setConfirmOpen(false);
            },
            onError: () => {
                toast.error('Gagal menghapus favorit. Coba lagi.');
            },
            onFinish: () => {
                setDeleting(false);
            },
        });
    }

    return (
        <>
            <div className="overflow-hidden rounded-xl border border-hairline bg-surface">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-hairline px-4 py-3">
                    <label className="inline-flex min-h-10 cursor-pointer items-center gap-2 text-sm leading-5 font-medium text-ink">
                        <Checkbox
                            checked={
                                allSelected
                                    ? true
                                    : partiallySelected
                                      ? 'indeterminate'
                                      : false
                            }
                            onCheckedChange={(checked) =>
                                toggleAll(checked === true)
                            }
                            className="border-field data-[state=checked]:border-ember data-[state=checked]:bg-ember data-[state=checked]:text-ink"
                        />
                        Pilih semua ({favorites.data.length})
                    </label>

                    <button
                        type="button"
                        onClick={() => setConfirmOpen(true)}
                        disabled={selectedIds.length === 0}
                        className={cn(
                            'inline-flex h-9 items-center gap-1.5 rounded-lg px-2.5 text-sm font-medium text-danger transition-colors hover:bg-danger/10 disabled:cursor-not-allowed disabled:opacity-40',
                            focusRing,
                        )}
                    >
                        <Trash2 className="size-4" aria-hidden="true" />
                        Hapus terpilih ({selectedIds.length})
                    </button>
                </div>

                <ul className="divide-y divide-hairline">
                    {favorites.data.map((favorite) => (
                        <li key={favorite.id}>
                            <FavoriteRow
                                favorite={favorite}
                                selected={selected.has(favorite.id)}
                                onSelectedChange={(checked) =>
                                    toggle(favorite.id, checked)
                                }
                            />
                        </li>
                    ))}
                </ul>
            </div>

            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent className="border-hairline bg-surface text-ink shadow-floating">
                    <DialogHeader>
                        <DialogTitle className="text-lg leading-6 font-bold">
                            Hapus {selectedIds.length} favorit?
                        </DialogTitle>
                        <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                            Tipe kamar yang dipilih akan dihapus dari daftar
                            favoritmu. Tindakan ini tidak dapat dibatalkan.
                        </DialogDescription>
                    </DialogHeader>

                    <DialogFooter className="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setConfirmOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={deleting}
                            onClick={removeSelected}
                        >
                            {deleting ? 'Menghapus…' : 'Hapus'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

function FavoriteRow({
    favorite,
    selected,
    onSelectedChange,
}: {
    favorite: FavoriteItem;
    selected: boolean;
    onSelectedChange: (checked: boolean) => void;
}) {
    const [removing, setRemoving] = useState(false);
    const title = favorite.room_type_name ?? 'Tipe kamar';
    const kost = favorite.kost_name ?? 'Kost';
    const detailUrl =
        favorite.kost_id === null || favorite.room_type_id === null
            ? null
            : show({
                  kost: favorite.kost_id,
                  roomType: favorite.room_type_id,
              }).url;

    function remove(): void {
        setRemoving(true);
        router.delete(destroy.url(favorite.id), {
            preserveScroll: true,
            onError: () => {
                toast.error('Gagal menghapus favorit. Coba lagi.');
            },
            onFinish: () => {
                setRemoving(false);
            },
        });
    }

    return (
        <article
            className={cn(
                'flex flex-col gap-4 p-4 sm:flex-row sm:items-stretch',
                selected && 'bg-ember-wash/50',
            )}
        >
            <div className="flex items-start gap-3 sm:shrink-0">
                <Checkbox
                    checked={selected}
                    onCheckedChange={(checked) =>
                        onSelectedChange(checked === true)
                    }
                    aria-label={`Pilih ${title} di ${kost}`}
                    className="mt-1 border-field data-[state=checked]:border-ember data-[state=checked]:bg-ember data-[state=checked]:text-ink"
                />

                <div className="relative aspect-[4/3] w-full max-w-40 overflow-hidden rounded-lg border border-hairline bg-surface-raised sm:w-36">
                    {favorite.photo_url === null ? (
                        <div className="flex h-full items-center justify-center text-ink-soft">
                            <ImageOff className="size-7" aria-hidden="true" />
                        </div>
                    ) : (
                        <img
                            src={favorite.photo_url}
                            alt={`Foto ${title} di ${kost}`}
                            width={320}
                            height={240}
                            loading="lazy"
                            decoding="async"
                            className="h-full w-full object-cover"
                        />
                    )}
                </div>
            </div>

            <div className="flex min-w-0 flex-1 flex-col gap-2">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="min-w-0 text-lg leading-6 font-bold text-ink">
                        {detailUrl === null ? (
                            title
                        ) : (
                            <Link
                                href={detailUrl}
                                className="rounded underline-offset-2 hover:text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none"
                            >
                                {title}
                            </Link>
                        )}
                    </h2>
                    {favorite.kost_type !== null && (
                        <span className="rounded-full bg-status-inactive-bg px-2.5 py-1 text-xs leading-4 font-bold text-status-inactive">
                            {typeLabels[favorite.kost_type]}
                        </span>
                    )}
                </div>

                <p className="flex items-center gap-1.5 text-sm leading-[22px] text-ink-soft">
                    <MapPin className="size-4 shrink-0" aria-hidden="true" />
                    <span className="truncate">
                        {kost}
                        {favorite.city === null ? null : ` · ${favorite.city}`}
                    </span>
                </p>

                <p className="text-sm leading-[22px] text-ink-soft">
                    Status diperbarui otomatis dari data Pemilik Kost.
                </p>
            </div>

            <div className="flex shrink-0 flex-col gap-2 border-t border-hairline pt-3 sm:w-56 sm:border-t-0 sm:border-l sm:pt-0 sm:pl-4">
                <p className="text-sm leading-[22px] text-ink-soft tabular-nums">
                    {favorite.price_per_month === null ? (
                        'Harga belum tersedia'
                    ) : (
                        <>
                            <span className="text-[22px] leading-7 font-bold text-ink">
                                {rupiah.format(favorite.price_per_month)}
                            </span>{' '}
                            / bulan
                        </>
                    )}
                </p>

                <span
                    className={`w-fit rounded-full px-3 py-1 text-xs leading-4 font-bold tabular-nums ${statusStyles[favorite.status]}`}
                >
                    {statusLabels[favorite.status]}
                    {favorite.status === 'tersedia' &&
                    favorite.available_rooms !== null
                        ? ` · ${favorite.available_rooms} kamar`
                        : null}
                </span>

                {favorite.whatsapp_url === null ? (
                    <p className="rounded-lg border border-hairline px-3 py-2 text-center text-xs leading-4 text-ink-soft">
                        Nomor WhatsApp belum tersedia
                    </p>
                ) : (
                    <a
                        href={favorite.whatsapp_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className={cn(
                            'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-whatsapp px-3 text-sm leading-5 font-bold text-whatsapp-ink transition-colors hover:bg-whatsapp/90',
                            focusRing,
                        )}
                    >
                        <MessageCircle className="size-4" aria-hidden="true" />
                        Hubungi Pemilik
                    </a>
                )}

                <button
                    type="button"
                    onClick={remove}
                    disabled={removing}
                    aria-label={`Hapus ${title} dari favorit`}
                    className={cn(
                        'inline-flex h-9 items-center justify-center gap-1.5 rounded-lg text-sm font-medium text-danger transition-colors hover:bg-danger/10 disabled:cursor-not-allowed disabled:opacity-60',
                        focusRing,
                    )}
                >
                    <Trash2 className="size-4" aria-hidden="true" />
                    {removing ? 'Menghapus…' : 'Hapus'}
                </button>
            </div>
        </article>
    );
}

function EmptyState() {
    return (
        <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-14 text-center">
            <span className="grid size-14 place-items-center rounded-full bg-ember-wash text-ember-ink">
                <HeartOff className="size-7" aria-hidden="true" />
            </span>

            <div className="space-y-1">
                <h2 className="text-lg leading-6 font-bold text-ink">
                    Belum ada tipe kamar favorit
                </h2>
                <p className="mx-auto max-w-[46ch] text-sm leading-[22px] text-ink-soft">
                    Simpan tipe kamar lewat ikon hati pada kartu kost. Daftar
                    ini akan menampilkan harga dan ketersediaan terbaru.
                </p>
            </div>

            <Button asChild className="h-10 rounded-lg">
                <Link href={kostsIndex.url()}>
                    Cari kost
                    <ArrowRight className="size-4" aria-hidden="true" />
                </Link>
            </Button>
        </div>
    );
}
