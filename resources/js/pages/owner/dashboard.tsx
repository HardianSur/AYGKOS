import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import {
    OccupancyChart,
    type OccupancyRow,
} from '@/components/charts/occupancy-chart';
import {
    RoomAvailabilityChart,
    type RoomTotals,
} from '@/components/charts/room-availability-chart';
import {
    StatusBarChart,
    type StatusCount,
} from '@/components/charts/status-bar-chart';
import { create, index as kostIndex } from '@/routes/owner/kosts';

const statusLabels: Record<string, string> = {
    menunggu_verifikasi: 'Menunggu verifikasi',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    ditangguhkan: 'Ditangguhkan',
    nonaktif: 'Nonaktif',
};

const numberFormat = new Intl.NumberFormat('id-ID');

export default function OwnerDashboard({
    statusCounts,
    roomTotals,
    occupancy,
}: {
    statusCounts: StatusCount[];
    roomTotals: RoomTotals;
    occupancy: OccupancyRow[];
}) {
    const hasKosts = statusCounts.some(({ count }) => count > 0);

    return (
        <>
            <Head title="Dashboard Pemilik Kost" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
                            Dashboard Pemilik Kost
                        </h1>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            Pantau status kost dan ketersediaan kamar Anda.
                        </p>
                    </div>
                    <Button
                        asChild
                        className="min-h-11 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                    >
                        <Link href={create()}>Ajukan kost</Link>
                    </Button>
                </header>

                {!hasKosts && (
                    <p className="rounded-lg border border-hairline bg-surface px-4 py-3 text-sm leading-[22px] text-ink">
                        Belum ada kost terdaftar. Ajukan kost untuk memulai.
                    </p>
                )}

                <section
                    aria-label="Ringkasan kost dan kamar"
                    className="grid min-w-0 gap-4 lg:grid-cols-2"
                >
                    <StatusBarChart
                        counts={statusCounts}
                        title="Kost per status"
                        description="Jumlah kost milik Anda untuk setiap status verifikasi. Pilih batang untuk melihat daftar kost dengan status tersebut."
                        summaryLabel="Ringkasan kost per status"
                        barName="Jumlah kost"
                        hrefFor={(status) =>
                            kostIndex.url({ query: { status } })
                        }
                    />
                    <RoomAvailabilityChart data={roomTotals} />
                </section>

                {occupancy.length === 0 ? (
                    <section
                        aria-labelledby="occupancy-empty-title"
                        className="rounded-lg border border-hairline bg-surface p-4"
                    >
                        <h2
                            id="occupancy-empty-title"
                            className="font-brand text-base leading-6 font-bold text-ink"
                        >
                            Keterisian kamar
                        </h2>
                        <p className="mt-2 text-sm leading-[22px] text-ink-soft">
                            Belum ada tipe kamar aktif pada kost yang disetujui.
                            Data keterisian akan muncul setelah kost disetujui
                            dan tipe kamarnya aktif.
                        </p>
                    </section>
                ) : (
                    <>
                        <OccupancyChart data={occupancy} />

                        <section
                            aria-labelledby="occupancy-table-title"
                            className="min-w-0 rounded-lg border border-hairline bg-surface p-4"
                        >
                            <h2
                                id="occupancy-table-title"
                                className="font-brand text-base leading-6 font-bold text-ink"
                            >
                                Rincian keterisian
                            </h2>
                            <div className="mt-4 overflow-x-auto">
                                <table className="w-full min-w-[40rem] border-collapse text-left text-sm leading-[22px]">
                                    <caption className="sr-only">
                                        Jumlah kamar total, tersedia, terisi,
                                        dan persentase keterisian per tipe
                                        kamar.
                                    </caption>
                                    <thead>
                                        <tr className="border-b border-hairline text-ink-soft">
                                            <th
                                                scope="col"
                                                className="px-3 py-2 font-medium"
                                            >
                                                Kost
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 font-medium"
                                            >
                                                Tipe kamar
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 text-right font-medium"
                                            >
                                                Total
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 text-right font-medium"
                                            >
                                                Tersedia
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 text-right font-medium"
                                            >
                                                Terisi
                                            </th>
                                            <th
                                                scope="col"
                                                className="px-3 py-2 text-right font-medium"
                                            >
                                                Keterisian
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {occupancy.map((row) => (
                                            <tr
                                                key={row.room_type_id}
                                                className="border-b border-hairline last:border-0"
                                            >
                                                <th
                                                    scope="row"
                                                    className="px-3 py-3 font-medium text-ink"
                                                >
                                                    {row.kost_name}
                                                </th>
                                                <td className="px-3 py-3 text-ink">
                                                    {row.room_type_name}
                                                </td>
                                                <td className="px-3 py-3 text-right text-ink tabular-nums">
                                                    {numberFormat.format(
                                                        row.total,
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 text-right text-ink tabular-nums">
                                                    {numberFormat.format(
                                                        row.available,
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 text-right text-ink tabular-nums">
                                                    {numberFormat.format(
                                                        row.occupied,
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 text-right text-ink tabular-nums">
                                                    {row.occupancy_pct}%
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </>
                )}

                <ul className="sr-only" aria-label="Ringkasan jumlah kost">
                    {statusCounts.map(({ status, count }) => (
                        <li key={status}>
                            {statusLabels[status]}: {count} kost
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}
