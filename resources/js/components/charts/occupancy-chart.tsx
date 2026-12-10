import { Link, router } from '@inertiajs/react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { index as typeIndex } from '@/routes/owner/kosts/types';
import { ChartCard } from './chart-card';
import { chartTooltipProps } from './chart-theme';

export type OccupancyRow = {
    kost_id: string;
    kost_name: string;
    room_type_id: string;
    room_type_name: string;
    total: number;
    available: number;
    occupied: number;
    occupancy_pct: number;
};

export function OccupancyChart({ data }: { data: OccupancyRow[] }) {
    return (
        <ChartCard
            title="Keterisian per tipe kamar"
            description="Persentase kamar terisi pada setiap tipe kamar. Pilih batang untuk mengelola tipe kamar pada kost tersebut."
        >
            <ResponsiveContainer width="100%" height="100%" minWidth={0}>
                <BarChart
                    data={data}
                    layout="vertical"
                    margin={{ top: 4, right: 12, bottom: 4, left: 4 }}
                    accessibilityLayer
                    aria-label="Grafik keterisian kamar per tipe kamar"
                >
                    <CartesianGrid
                        horizontal={false}
                        stroke="var(--brand-hairline)"
                    />
                    <XAxis
                        type="number"
                        domain={[0, 'dataMax']}
                        allowDecimals={false}
                        tick={{ fill: 'var(--brand-ink-soft)', fontSize: 12 }}
                        axisLine={false}
                        tickLine={false}
                    />
                    <YAxis
                        type="category"
                        dataKey="room_type_name"
                        width={104}
                        tick={{ fill: 'var(--brand-ink)', fontSize: 12 }}
                        axisLine={false}
                        tickLine={false}
                    />
                    <Tooltip
                        {...chartTooltipProps}
                        formatter={(value, name) => [
                            `${typeof value === 'number' || typeof value === 'string' ? value : ''} kamar`,
                            name === 'occupied' ? 'Terisi' : 'Tersedia',
                        ]}
                        labelFormatter={(_, payload) => {
                            const row = payload[0]?.payload as
                                | OccupancyRow
                                | undefined;
                            return row
                                ? `${row.kost_name}, ${row.room_type_name}`
                                : '';
                        }}
                    />
                    <Bar
                        dataKey="available"
                        name="Tersedia"
                        stackId="occupancy"
                        fill="var(--status-approved)"
                        isAnimationActive={false}
                        cursor="pointer"
                        onClick={(_, index) => {
                            const row = data[index];

                            if (row !== undefined) {
                                router.visit(typeIndex.url(row.kost_id));
                            }
                        }}
                    />
                    <Bar
                        dataKey="occupied"
                        name="Terisi"
                        stackId="occupancy"
                        fill="var(--status-inactive)"
                        radius={[0, 4, 4, 0]}
                        isAnimationActive={false}
                        cursor="pointer"
                        onClick={(_, index) => {
                            const row = data[index];

                            if (row !== undefined) {
                                router.visit(typeIndex.url(row.kost_id));
                            }
                        }}
                    />
                </BarChart>
            </ResponsiveContainer>
            <nav
                aria-label="Kelola tipe kamar berdasarkan keterisian"
                className="sr-only"
            >
                <ul>
                    {data.map((row) => (
                        <li key={row.room_type_id}>
                            <Link
                                href={typeIndex.url(row.kost_id)}
                                className="focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-md focus:bg-surface focus:px-4 focus:py-3 focus:text-ink focus:ring-2 focus:ring-ink"
                            >
                                {row.kost_name}, {row.room_type_name}:{' '}
                                {row.occupancy_pct}% terisi
                            </Link>
                        </li>
                    ))}
                </ul>
            </nav>
        </ChartCard>
    );
}
