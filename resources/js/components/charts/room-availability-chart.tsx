import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { ChartCard } from './chart-card';
import { chartTooltipProps } from './chart-theme';

export type RoomTotals = {
    total: number;
    available: number;
    occupied: number;
};

export function RoomAvailabilityChart({ data }: { data: RoomTotals }) {
    const empty =
        data.total === 0 ? (
            <p className="flex h-full items-center justify-center px-4 text-center text-sm leading-[22px] text-ink-soft">
                Belum ada kamar dari kost yang disetujui dan memiliki tipe kamar
                aktif.
            </p>
        ) : undefined;

    return (
        <ChartCard
            title="Kamar tersedia dan terisi"
            description={`Dari ${data.total} kamar aktif pada kost yang disetujui, ${data.available} tersedia dan ${data.occupied} terisi.`}
            empty={empty}
        >
            {data.total > 0 && (
                <ResponsiveContainer width="100%" height="100%" minWidth={0}>
                    <BarChart
                        data={[{ ...data, label: 'Kamar' }]}
                        layout="vertical"
                        margin={{ top: 36, right: 12, bottom: 8, left: 8 }}
                        accessibilityLayer
                        aria-label="Grafik kamar tersedia dan terisi"
                    >
                        <CartesianGrid
                            horizontal={false}
                            stroke="var(--brand-hairline)"
                        />
                        <XAxis
                            type="number"
                            allowDecimals={false}
                            tick={{
                                fill: 'var(--brand-ink-soft)',
                                fontSize: 12,
                            }}
                            axisLine={false}
                            tickLine={false}
                        />
                        <YAxis type="category" dataKey="label" hide />
                        <Tooltip
                            {...chartTooltipProps}
                            formatter={(value, name) => [value, name]}
                        />
                        <Bar
                            dataKey="available"
                            name="Tersedia"
                            stackId="rooms"
                            fill="var(--status-approved)"
                            radius={[4, 0, 0, 4]}
                            isAnimationActive={false}
                        />
                        <Bar
                            dataKey="occupied"
                            name="Terisi"
                            stackId="rooms"
                            fill="var(--status-inactive)"
                            radius={[0, 4, 4, 0]}
                            isAnimationActive={false}
                        />
                    </BarChart>
                </ResponsiveContainer>
            )}
        </ChartCard>
    );
}
