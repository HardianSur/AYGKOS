import { Link, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { index as kostIndex } from '@/routes/owner/kosts';
import { ChartCard } from './chart-card';

export type StatusCount = {
    status: string;
    count: number;
};

const labels: Record<string, string> = {
    menunggu_verifikasi: 'Menunggu verifikasi',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    ditangguhkan: 'Ditangguhkan',
    nonaktif: 'Nonaktif',
};

const colors: Record<string, string> = {
    menunggu_verifikasi: 'var(--status-pending)',
    disetujui: 'var(--status-approved)',
    ditolak: 'var(--status-rejected)',
    ditangguhkan: 'var(--status-rejected)',
    nonaktif: 'var(--status-inactive)',
};

export function StatusBarChart({ data }: { data: StatusCount[] }) {
    return (
        <ChartCard
            title="Kost per status"
            description="Jumlah kost milik Anda untuk setiap status verifikasi. Pilih batang untuk melihat daftar kost dengan status tersebut."
        >
            <ResponsiveContainer width="100%" height="100%" minWidth={0}>
                <BarChart
                    data={data}
                    layout="vertical"
                    margin={{ top: 4, right: 12, bottom: 4, left: 4 }}
                    accessibilityLayer
                    aria-label="Grafik jumlah kost per status verifikasi"
                >
                    <CartesianGrid
                        horizontal={false}
                        stroke="var(--brand-hairline)"
                    />
                    <XAxis
                        type="number"
                        allowDecimals={false}
                        tick={{ fill: 'var(--brand-ink-soft)', fontSize: 12 }}
                        axisLine={false}
                        tickLine={false}
                    />
                    <YAxis
                        type="category"
                        dataKey="status"
                        width={126}
                        tickFormatter={(status: string) => labels[status]}
                        tick={{ fill: 'var(--brand-ink)', fontSize: 12 }}
                        axisLine={false}
                        tickLine={false}
                    />
                    <Tooltip
                        cursor={{ fill: 'var(--brand-ember-wash)' }}
                        formatter={(value) => [value, 'Jumlah kost']}
                        labelFormatter={(status: ReactNode) =>
                            typeof status === 'string'
                                ? (labels[status] ?? status)
                                : ''
                        }
                    />
                    <Bar
                        dataKey="count"
                        name="Jumlah kost"
                        radius={[0, 4, 4, 0]}
                        minPointSize={4}
                        isAnimationActive={false}
                        cursor="pointer"
                        onClick={(_, index) => {
                            const status = data[index]?.status;

                            if (status !== undefined) {
                                router.visit(
                                    kostIndex.url({ query: { status } }),
                                );
                            }
                        }}
                    >
                        {data.map((entry) => (
                            <Cell
                                key={entry.status}
                                fill={colors[entry.status]}
                                cursor="pointer"
                            />
                        ))}
                    </Bar>
                </BarChart>
            </ResponsiveContainer>
            <nav aria-label="Daftar kost per status" className="sr-only">
                <ul>
                    {data.map((entry) => (
                        <li key={entry.status}>
                            <Link
                                href={kostIndex.url({
                                    query: { status: entry.status },
                                })}
                                className="focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-md focus:bg-surface focus:px-4 focus:py-3 focus:text-ink focus:ring-2 focus:ring-ink"
                            >
                                {labels[entry.status]}: {entry.count} kost
                            </Link>
                        </li>
                    ))}
                </ul>
            </nav>
        </ChartCard>
    );
}
