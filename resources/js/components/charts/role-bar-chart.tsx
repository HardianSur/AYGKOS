import type { ReactNode } from 'react';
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
    ChartFocusCanvas,
    chartBarProps,
} from '@/components/charts/chart-focus';
import { ChartSummary } from '@/components/charts/chart-summary';
import {
    chartAxisTick,
    chartCanvasClass,
    chartMargin,
    chartTooltipProps,
} from '@/components/charts/chart-theme';

export type UserRoleCount = {
    role: string;
    count: number;
};

const chartTitle = 'Pengguna per peran';
const chartDescription =
    'Jumlah akun untuk setiap peran yang terdaftar, termasuk peran tanpa akun.';

const roleLabels: Record<string, string> = {
    customer: 'Customer',
    pemilik_kost: 'Pemilik Kost',
    admin: 'Admin',
    super_admin: 'Super Admin',
};

function roleLabel(role: string): string {
    return (
        roleLabels[role] ??
        role
            .replace(/_/g, ' ')
            .replace(/\b\w/g, (letter) => letter.toUpperCase())
    );
}

export function RoleBarChart({
    counts,
    action,
}: {
    counts: UserRoleCount[];
    action?: ReactNode;
}) {
    const data = counts.map((row) => ({
        ...row,
        label: roleLabel(row.role),
    }));

    return (
        <ChartCard
            title={chartTitle}
            description={chartDescription}
            action={action}
            empty={
                data.length === 0 ? (
                    <ChartEmpty message="Belum ada peran terdaftar." />
                ) : undefined
            }
        >
            <ChartFocusCanvas className={chartCanvasClass}>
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
                            width={112}
                            tick={chartAxisTick}
                            axisLine={false}
                            tickLine={false}
                        />
                        <Tooltip {...chartTooltipProps} />
                        <Bar
                            dataKey="count"
                            name="Akun"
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
                                        aria-label={`${row.label}: ${row.count} akun`}
                                        {...chartBarProps(
                                            row.label,
                                            `${row.count} akun`,
                                        )}
                                        className="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    >
                                        <rect
                                            x={props.x}
                                            y={props.y}
                                            width={props.width}
                                            height={props.height}
                                            rx={4}
                                            fill="var(--brand-ember-ink)"
                                        />
                                    </g>
                                );
                            }}
                        />
                    </BarChart>
                </ResponsiveContainer>
            </ChartFocusCanvas>
            <ChartSummary
                label="Ringkasan pengguna per peran"
                items={data.map((row) => ({
                    label: row.label,
                    value: row.count,
                }))}
            />
        </ChartCard>
    );
}
