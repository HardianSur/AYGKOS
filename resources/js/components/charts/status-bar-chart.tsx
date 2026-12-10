import { router } from '@inertiajs/react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { ChartCard } from '@/components/charts/chart-card';
import {
    ChartFocusTooltip,
    useChartFocus,
} from '@/components/charts/chart-focus';
import { ChartSummary } from '@/components/charts/chart-summary';
import {
    chartAxisTick,
    chartCanvasClass,
    chartMargin,
    chartTooltipProps,
} from '@/components/charts/chart-theme';
import { index as kostIndex } from '@/routes/admin/kosts';

export type KostStatusCount = {
    status: string;
    count: number;
};

type ChartRow = KostStatusCount & {
    label: string;
    color: string;
};

const chartTitle = 'Kost per status verifikasi';
const chartDescription =
    'Jumlah kost untuk setiap status verifikasi. Pilih batang untuk membuka daftar kost yang tersaring.';

const statusMeta: Record<string, { label: string; color: string }> = {
    menunggu_verifikasi: {
        label: 'Menunggu Verifikasi',
        color: 'var(--status-pending)',
    },
    disetujui: { label: 'Disetujui', color: 'var(--status-approved)' },
    ditolak: { label: 'Ditolak', color: 'var(--status-rejected)' },
    ditangguhkan: { label: 'Ditangguhkan', color: 'var(--status-rejected)' },
    nonaktif: { label: 'Nonaktif', color: 'var(--status-inactive)' },
};

export function StatusBarChart({ counts }: { counts: KostStatusCount[] }) {
    const { focus, barProps } = useChartFocus();
    const data: ChartRow[] = counts.map((row) => ({
        ...row,
        label: statusMeta[row.status]?.label ?? row.status,
        color: statusMeta[row.status]?.color ?? 'var(--status-inactive)',
    }));

    return (
        <ChartCard title={chartTitle} description={chartDescription}>
            <div className={chartCanvasClass} data-chart-canvas>
                <ResponsiveContainer width="100%" height="100%">
                    <BarChart
                        data={data}
                        layout="vertical"
                        margin={chartMargin}
                        title={chartTitle}
                        desc={chartDescription}
                        accessibilityLayer={false}
                    >
                        <CartesianGrid
                            horizontal={false}
                            stroke="var(--brand-hairline)"
                        />
                        <XAxis
                            type="number"
                            allowDecimals={false}
                            tick={chartAxisTick}
                            axisLine={false}
                            tickLine={false}
                        />
                        <YAxis
                            type="category"
                            dataKey="label"
                            width={148}
                            tick={chartAxisTick}
                            axisLine={false}
                            tickLine={false}
                        />
                        <Tooltip
                            {...chartTooltipProps}
                            active={focus === null ? undefined : false}
                        />
                        <Bar
                            dataKey="count"
                            name="Kost"
                            minPointSize={2}
                            shape={(props) => {
                                const row = props.payload as
                                    | ChartRow
                                    | undefined;

                                if (row === undefined) {
                                    return <g />;
                                }

                                const href = kostIndex.url({
                                    query: { status: row.status },
                                });

                                return (
                                    <a
                                        href={href}
                                        aria-label={`${row.label}: ${row.count} kost. Buka daftar tersaring.`}
                                        tabIndex={0}
                                        {...barProps(
                                            row.label,
                                            `${row.count} kost`,
                                        )}
                                        onClick={(event) => {
                                            if (
                                                event.metaKey ||
                                                event.ctrlKey ||
                                                event.shiftKey ||
                                                event.altKey
                                            ) {
                                                return;
                                            }

                                            event.preventDefault();
                                            router.get(href);
                                        }}
                                        className="cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    >
                                        <rect
                                            x={props.x}
                                            y={props.y}
                                            width={props.width}
                                            height={props.height}
                                            rx={4}
                                            fill={row.color}
                                        />
                                    </a>
                                );
                            }}
                        />
                    </BarChart>
                </ResponsiveContainer>
                <ChartFocusTooltip focus={focus} />
            </div>
            <ChartSummary
                label="Ringkasan kost per status verifikasi"
                items={data.map((row) => ({
                    label: row.label,
                    value: row.count,
                }))}
            />
        </ChartCard>
    );
}
