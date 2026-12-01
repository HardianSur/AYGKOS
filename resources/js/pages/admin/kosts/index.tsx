import { Head } from '@inertiajs/react';
import {
    IndexFilterBar,
    type KostFilters,
} from '@/components/admin/kost/index-filter-bar';
import { IndexPagination } from '@/components/admin/kost/index-pagination';
import { IndexTable, type KostRow } from '@/components/admin/kost/index-table';
import { index } from '@/routes/admin/kosts';
import type { Paginated } from '@/types/pagination';

export default function AdminKostIndex({
    kosts,
    filters,
}: {
    kosts: Paginated<KostRow>;
    filters: KostFilters;
}) {
    return (
        <>
            <Head title="Verifikasi Kost" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-1">
                    <h1 className="text-2xl leading-[30px] font-bold text-ink">
                        Verifikasi Kost
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Periksa pengajuan kost, saring menurut status dan
                        tanggal, lalu buka detail untuk melihat dokumen izin.
                    </p>
                </header>

                <IndexFilterBar filters={filters} />
                <IndexTable kosts={kosts} />
                <IndexPagination kosts={kosts} />
            </div>
        </>
    );
}

AdminKostIndex.layout = {
    breadcrumbs: [
        {
            title: 'Verifikasi Kost',
            href: index.url(),
        },
    ],
};
