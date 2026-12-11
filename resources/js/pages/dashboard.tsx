import { Head, router } from '@inertiajs/react';
import {
    ChartPeriodFilter,
    type DashboardFilters,
    type PeriodRange,
} from '@/components/admin/dashboard/chart-period-filter';
import {
    ComplaintCategoryChart,
    type ComplaintCategoryCount,
} from '@/components/charts/complaint-category-chart';
import {
    ComplaintStatusChart,
    type ComplaintStatusCount,
} from '@/components/charts/complaint-status-chart';
import {
    RoleBarChart,
    type UserRoleCount,
} from '@/components/charts/role-bar-chart';
import {
    StatusBarChart,
    type KostStatusCount,
} from '@/components/charts/status-bar-chart';
import { dashboard } from '@/routes/admin';

type DashboardProps = {
    kostStatusCounts: KostStatusCount[];
    complaintStatusCounts: ComplaintStatusCount[];
    complaintCategoryCounts: ComplaintCategoryCount[];
    userRoleCounts: UserRoleCount[];
    availableRooms: number;
    pendingKosts: number;
    newComplaints: number;
    filters: DashboardFilters;
};

type FilterGroup = keyof DashboardFilters;

const filterGroups: FilterGroup[] = ['kost', 'aduan', 'kategori', 'pengguna'];

function periodQuery(filters: DashboardFilters): Record<string, string> {
    const query: Record<string, string> = {};

    for (const group of filterGroups) {
        const range = filters[group];

        if (range.dari !== null) {
            query[`${group}_dari`] = range.dari;
        }

        if (range.sampai !== null) {
            query[`${group}_sampai`] = range.sampai;
        }
    }

    return query;
}

function isPeriodActive(range: PeriodRange): boolean {
    return range.dari !== null || range.sampai !== null;
}

function KpiCard({
    label,
    value,
    detail,
    chip,
}: {
    label: string;
    value: number;
    detail: string;
    chip?: string;
}) {
    return (
        <article className="flex flex-col gap-1 rounded-xl border border-hairline bg-surface p-4">
            <h2 className="text-sm leading-[22px] font-medium text-ink-soft">
                {label}
            </h2>
            <p className="text-[1.75rem] leading-9 font-bold text-ink tabular-nums">
                {value}
            </p>
            <p className="flex flex-wrap items-center gap-2 text-sm leading-[22px] text-ink-soft">
                <span>{detail}</span>
                {chip ? (
                    <span className="rounded-full bg-ember-wash px-2 py-0.5 text-xs leading-4 font-bold text-ember-ink">
                        {chip}
                    </span>
                ) : null}
            </p>
        </article>
    );
}

export default function Dashboard({
    kostStatusCounts,
    complaintStatusCounts,
    complaintCategoryCounts,
    userRoleCounts,
    availableRooms,
    pendingKosts,
    newComplaints,
    filters,
}: DashboardProps) {
    function applyPeriod(group: FilterGroup, range: PeriodRange): void {
        router.get(
            dashboard.url(),
            periodQuery({ ...filters, [group]: range }),
            { preserveState: true, replace: true },
        );
    }

    function filterKey(group: FilterGroup): string {
        return `${group}-${filters[group].dari ?? ''}-${filters[group].sampai ?? ''}`;
    }

    return (
        <>
            <Head title="Dashboard Admin" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-1">
                    <h1 className="text-2xl leading-[30px] font-bold text-ink">
                        Dashboard Admin
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Pantau antrean verifikasi kost dan penanganan aduan.
                        Setiap diagram punya rentang tanggal sendiri, dan angka
                        dihitung ulang setiap halaman dimuat.
                    </p>
                </header>

                <section
                    aria-label="Ringkasan utama"
                    className="grid gap-4 sm:grid-cols-3"
                >
                    <KpiCard
                        label="Kost menunggu verifikasi"
                        value={pendingKosts}
                        detail="Pengajuan yang menunggu keputusan Admin."
                        chip={
                            isPeriodActive(filters.kost)
                                ? 'Sesuai filter'
                                : undefined
                        }
                    />
                    <KpiCard
                        label="Aduan baru"
                        value={newComplaints}
                        detail="Aduan yang belum memasuki penanganan."
                        chip={
                            isPeriodActive(filters.aduan)
                                ? 'Sesuai filter'
                                : undefined
                        }
                    />
                    <KpiCard
                        label="Kamar tersedia"
                        value={availableRooms}
                        detail="Penjumlahan kamar tersedia pada tipe kamar aktif."
                        chip="Saat ini"
                    />
                </section>

                <section
                    aria-label="Rincian data"
                    className="grid gap-4 lg:grid-cols-2"
                >
                    <StatusBarChart
                        counts={kostStatusCounts}
                        action={
                            <ChartPeriodFilter
                                key={filterKey('kost')}
                                label="kost per status verifikasi"
                                filters={filters.kost}
                                onSubmit={(range) => applyPeriod('kost', range)}
                            />
                        }
                    />
                    <ComplaintStatusChart
                        counts={complaintStatusCounts}
                        action={
                            <ChartPeriodFilter
                                key={filterKey('aduan')}
                                label="aduan per status"
                                filters={filters.aduan}
                                onSubmit={(range) =>
                                    applyPeriod('aduan', range)
                                }
                            />
                        }
                    />
                    <ComplaintCategoryChart
                        counts={complaintCategoryCounts}
                        action={
                            <ChartPeriodFilter
                                key={filterKey('kategori')}
                                label="aduan per kategori"
                                filters={filters.kategori}
                                onSubmit={(range) =>
                                    applyPeriod('kategori', range)
                                }
                            />
                        }
                    />
                    <RoleBarChart
                        counts={userRoleCounts}
                        action={
                            <ChartPeriodFilter
                                key={filterKey('pengguna')}
                                label="pengguna per peran"
                                filters={filters.pengguna}
                                onSubmit={(range) =>
                                    applyPeriod('pengguna', range)
                                }
                            />
                        }
                    />
                </section>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard.url(),
        },
    ],
};
