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
import { ChartEmpty } from '@/components/charts/chart-empty';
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

export type ComplaintStatusCount = {
    status: string;
    count: number;
};

const chartTitle = 'Aduan per status';
const chartDescription =
    'Jumlah aduan untuk setiap status penanganan, dari seluruh pengguna.';

const statusLabels: Record<string, string> = {
    baru: 'Baru',
    diproses: 'Diproses',
    selesai: 'Selesai',
};

export function ComplaintStatusChart({
    counts,
}: {
    counts: ComplaintStatusCount[];
}) {
    const { focus, barProps } = useChartFocus();
    const hasData = counts.some((row) => row.count > 0);
    const data = counts.map((row) => ({
        ...row,
        label: statusLabels[row.status] ?? row.status,
    }));

    return (
        <ChartCard
            title={chartTitle}
            description={chartDescription}
            empty={
                hasData ? undefined : <ChartEmpty message="Belum ada aduan." />
            }
        >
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
                            width={96}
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
                            name="Aduan"
                            minPointSize={2}
                            shape={(props) => {
                                const row = props.payload as
                                    | (typeof data)[number]
                                    | undefined;

                                if (row === undefined) {
                                    return <g />;
                                }

                                return (
                                    <g
                                        tabIndex={0}
                                        role="img"
                                        aria-label={`${row.label}: ${row.count} aduan`}
                                        {...barProps(
                                            row.label,
                                            `${row.count} aduan`,
                                        )}
                                        className="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    >
                                        <rect
                                            x={props.x}
                                            y={props.y}
                                            width={props.width}
                                            height={props.height}
                                            rx={4}
                                            fill="var(--chart-4)"
                                        />
                                    </g>
                                );
                            }}
                        />
                    </BarChart>
                </ResponsiveContainer>
                <ChartFocusTooltip focus={focus} />
            </div>
            <ChartSummary
                label="Ringkasan aduan per status"
                items={data.map((row) => ({
                    label: row.label,
                    value: row.count,
                }))}
            />
        </ChartCard>
    );
}
