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
import { index as adminKostIndex } from '@/routes/admin/kosts';

export type StatusCount = {
    status: string;
    count: number;
};

export type KostStatusCount = StatusCount;

type ChartRow = StatusCount & {
    label: string;
    color: string;
};

const defaultTitle = 'Kost per status verifikasi';
const defaultDescription =
    'Jumlah kost untuk setiap status verifikasi. Pilih batang untuk membuka daftar kost yang tersaring.';
const defaultSummaryLabel = 'Ringkasan kost per status verifikasi';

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

type StatusBarChartProps = {
    counts: StatusCount[];
    title?: string;
    description?: string;
    summaryLabel?: string;
    barName?: string;
    hrefFor?: (status: string) => string;
};

export function StatusBarChart({
    counts,
    title = defaultTitle,
    description = defaultDescription,
    summaryLabel = defaultSummaryLabel,
    barName = 'Kost',
    hrefFor = (status) => adminKostIndex.url({ query: { status } }),
}: StatusBarChartProps) {
    const { focus, barProps } = useChartFocus();
    const data: ChartRow[] = counts.map((row) => ({
        ...row,
        label: statusMeta[row.status]?.label ?? row.status,
        color: statusMeta[row.status]?.color ?? 'var(--status-inactive)',
    }));

    return (
        <ChartCard title={title} description={description}>
            <div className={chartCanvasClass} data-chart-canvas>
                <ResponsiveContainer width="100%" height="100%">
                    <BarChart
                        data={data}
                        layout="vertical"
                        margin={chartMargin}
                        title={title}
                        desc={description}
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
                            name={barName}
                            minPointSize={2}
                            shape={(props) => {
                                const row = props.payload as
                                    | ChartRow
                                    | undefined;

                                if (row === undefined) {
                                    return <g />;
                                }

                                const href = hrefFor(row.status);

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
                label={summaryLabel}
                items={data.map((row) => ({
                    label: row.label,
                    value: row.count,
                }))}
            />
        </ChartCard>
    );
}
