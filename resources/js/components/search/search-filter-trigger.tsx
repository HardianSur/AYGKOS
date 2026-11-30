import { router } from '@inertiajs/react';
import { SlidersHorizontal } from 'lucide-react';
import { SearchFilterPanel } from '@/components/search/search-filter-panel';
import { activeFilterCount } from '@/components/search/search-params';
import type { MasterOptions, SearchFilters } from '@/components/search/types';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { index } from '@/routes/kosts';

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

type Props = {
    filters: SearchFilters;
    facilities: MasterOptions;
    rules: MasterOptions;
    total: number;
};

/**
 * Tombol filter membuka modal yang sama pada semua ukuran layar. Hasil dan
 * peta memakai seluruh lebar halaman, sedangkan filter tidak mengambil ruang
 * permanen.
 */
export function SearchFilterTrigger({
    filters,
    facilities,
    rules,
    total,
}: Props) {
    const count = activeFilterCount(filters);

    const reset = () => {
        router.get(
            index.url(),
            {},
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    };

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className={`h-12 shrink-0 rounded-lg border-field bg-surface px-4 text-ink ${focusRing}`}
                >
                    <SlidersHorizontal className="size-4" aria-hidden="true" />
                    Filter
                    {count > 0 && (
                        <span className="tabular-nums">({count})</span>
                    )}
                </Button>
            </DialogTrigger>

            <DialogContent
                overlayClassName="bg-scrim"
                className="flex max-h-[88vh] w-full flex-col gap-0 overflow-hidden rounded-xl border-hairline bg-surface p-0 sm:max-w-[560px]"
            >
                <div className="flex items-center gap-2 border-b border-hairline py-4 pr-14 pl-5">
                    <SlidersHorizontal
                        className="size-5 shrink-0 text-ember-ink"
                        aria-hidden="true"
                    />
                    <DialogTitle className="text-lg leading-6 font-bold text-ink">
                        Filter Pencarian
                    </DialogTitle>
                    <DialogDescription className="sr-only">
                        Pilih tipe kost, ketersediaan, harga, fasilitas, aturan,
                        dan urutan hasil.
                    </DialogDescription>
                </div>

                <div className="flex-1 overflow-y-auto px-5 py-5">
                    <SearchFilterPanel
                        filters={filters}
                        facilities={facilities}
                        rules={rules}
                    />
                </div>

                <div className="grid grid-cols-[1fr_2fr] items-center gap-3 border-t border-hairline px-5 py-4">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={reset}
                        className={`h-12 rounded-lg border-field bg-surface text-ink hover:text-ember-ink ${focusRing}`}
                    >
                        Reset
                    </Button>

                    <DialogClose asChild>
                        <Button
                            type="button"
                            className={`h-12 rounded-lg bg-ember text-sm font-bold text-ink hover:bg-ember/90 dark:text-canvas ${focusRing}`}
                        >
                            {total > 0
                                ? `Tampilkan ${total} kost`
                                : 'Tampilkan hasil'}
                        </Button>
                    </DialogClose>
                </div>
            </DialogContent>
        </Dialog>
    );
}
