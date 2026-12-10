import { Link } from '@inertiajs/react';
import { StatusBadge } from '@/components/admin/kost/status-badge';
import { index, show } from '@/routes/admin/kosts';
import type { Paginated } from '@/types/pagination';

export type KostRow = {
    id: string;
    name: string;
    owner_name: string;
    status: string;
    deletion_requested: boolean;
    submitted_at: string | null;
};

const linkClass =
    'rounded-sm font-bold text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none';

export function IndexTable({ kosts }: { kosts: Paginated<KostRow> }) {
    if (kosts.data.length === 0) {
        return (
            <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed border-field bg-surface px-6 py-12 text-center">
                <p className="text-sm leading-[22px] text-ink-soft">
                    Tidak ada kost yang cocok dengan filter ini.
                </p>
                <Link href={index.url()} className={linkClass}>
                    Lihat seluruh kost
                </Link>
            </div>
        );
    }

    const firstNumber = (kosts.current_page - 1) * kosts.per_page;

    return (
        <div className="overflow-hidden rounded-xl border border-hairline bg-surface">
            <div className="overflow-x-auto">
                <table className="w-full min-w-[44rem] text-left text-sm">
                    <thead className="border-b border-hairline bg-canvas text-ink-soft">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-medium">
                                No
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Nama kost
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Pemilik
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Status
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Diajukan
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {kosts.data.map((kost, index) => (
                            <tr
                                key={kost.id}
                                className="border-b border-hairline last:border-0"
                            >
                                <td className="px-4 py-3 text-ink-soft tabular-nums">
                                    {firstNumber + index + 1}
                                </td>
                                <td className="px-4 py-3">
                                    <Link
                                        href={show.url(kost.id)}
                                        className={linkClass}
                                    >
                                        {kost.name}
                                    </Link>
                                </td>
                                <td className="px-4 py-3 text-ink-soft">
                                    {kost.owner_name}
                                </td>
                                <td className="px-4 py-3">
                                    <div className="grid justify-items-start gap-1">
                                        <StatusBadge status={kost.status} />
                                        {kost.deletion_requested && (
                                            <span className="text-xs leading-4 font-medium text-status-rejected">
                                                Permintaan hapus menunggu
                                            </span>
                                        )}
                                    </div>
                                </td>
                                <td className="px-4 py-3 text-ink-soft tabular-nums">
                                    {kost.submitted_at ?? '-'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
