import { Head, Link, router } from '@inertiajs/react';
import { ComplaintPagination } from '@/components/complaints/complaint-pagination';
import { ComplaintStatusBadge } from '@/components/complaints/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index, show } from '@/routes/admin/complaints';
import type { Paginated } from '@/types/pagination';
import { type FormEvent, useState } from 'react';

type ComplaintRow = {
    id: string;
    category: string;
    category_label: string;
    title: string;
    status: string;
    complainant_name: string | null;
    complainant_email: string | null;
    kost_name: string | null;
    created_at: string | null;
};

type ComplaintFilters = {
    status: string | null;
    category: string | null;
    q: string | null;
};

const statusOptions = [
    ['', 'Semua status'],
    ['baru', 'Baru'],
    ['diproses', 'Diproses'],
    ['selesai', 'Selesai'],
] as const;

const categoryOptions = [
    ['', 'Semua kategori'],
    ['laporan_kost', 'Laporan Kost'],
    ['laporan_pengguna', 'Laporan Pengguna'],
    ['kendala_sistem', 'Kendala Sistem'],
    ['lainnya', 'Lainnya'],
] as const;

const fieldClass =
    'h-10 w-full cursor-pointer rounded-lg border border-field bg-surface px-3 text-sm text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas';

const searchClass =
    'h-10 w-full rounded-lg border border-field bg-surface px-3 text-sm text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas';

export default function AdminComplaintIndex({
    complaints,
    filters,
}: {
    complaints: Paginated<ComplaintRow>;
    filters: ComplaintFilters;
}) {
    const [values, setValues] = useState({
        q: filters.q ?? '',
        status: filters.status ?? '',
        category: filters.category ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const query: Record<string, string | number> = { page: 1 };

        if (values.q.trim() !== '') {
            query.q = values.q.trim();
        }

        if (values.status !== '') {
            query.status = values.status;
        }

        if (values.category !== '') {
            query.category = values.category;
        }

        router.get(index.url(), query, { preserveState: true, replace: true });
    }

    function reset(): void {
        setValues({ q: '', status: '', category: '' });
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    return (
        <>
            <Head title="Aduan" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-1">
                    <h1 className="text-2xl leading-[30px] font-bold text-ink">
                        Aduan
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Tinjau aduan dari Customer dan Pemilik Kost, lalu ubah
                        status dan tulis tanggapan untuk pengadu.
                    </p>
                </header>

                <form
                    onSubmit={submit}
                    className="grid gap-4 rounded-xl border border-hairline bg-surface p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end"
                >
                    <div className="grid gap-2 sm:col-span-2 lg:col-span-2">
                        <Label
                            htmlFor="complaint-filter-q"
                            className="text-ink"
                        >
                            Cari aduan
                        </Label>
                        <input
                            id="complaint-filter-q"
                            type="search"
                            value={values.q}
                            onChange={(event) =>
                                setValues((current) => ({
                                    ...current,
                                    q: event.target.value,
                                }))
                            }
                            placeholder="Judul, pengadu, atau nama kost"
                            className={searchClass}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="complaint-filter-status"
                            className="text-ink"
                        >
                            Status
                        </Label>
                        <select
                            id="complaint-filter-status"
                            value={values.status}
                            onChange={(event) =>
                                setValues((current) => ({
                                    ...current,
                                    status: event.target.value,
                                }))
                            }
                            className={fieldClass}
                        >
                            {statusOptions.map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="complaint-filter-category"
                            className="text-ink"
                        >
                            Kategori
                        </Label>
                        <select
                            id="complaint-filter-category"
                            value={values.category}
                            onChange={(event) =>
                                setValues((current) => ({
                                    ...current,
                                    category: event.target.value,
                                }))
                            }
                            className={fieldClass}
                        >
                            {categoryOptions.map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="flex flex-col gap-2 sm:col-span-2 sm:flex-row sm:items-end lg:col-span-4 lg:justify-end">
                        <Button
                            type="submit"
                            className="h-10 cursor-pointer rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                        >
                            Terapkan filter
                        </Button>
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={reset}
                            className="h-10 cursor-pointer rounded-lg"
                        >
                            Hapus filter
                        </Button>
                    </div>
                </form>

                {complaints.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed border-field bg-surface px-6 py-12 text-center">
                        <p className="text-sm leading-[22px] text-ink-soft">
                            Tidak ada aduan yang cocok dengan filter ini.
                        </p>
                        <Link
                            href={index.url()}
                            className="rounded-sm text-sm font-bold text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                        >
                            Lihat seluruh aduan
                        </Link>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-xl border border-hairline bg-surface">
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[52rem] text-left text-sm">
                                <thead className="border-b border-hairline bg-canvas text-ink-soft">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            No
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Judul
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Kategori
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Pengadu
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Status
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Diajukan
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {complaints.data.map(
                                        (complaint, position) => (
                                            <tr
                                                key={complaint.id}
                                                className="border-b border-hairline last:border-0"
                                            >
                                                <td className="px-4 py-3 text-ink-soft tabular-nums">
                                                    {(complaints.current_page -
                                                        1) *
                                                        complaints.per_page +
                                                        position +
                                                        1}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Link
                                                        href={show.url(
                                                            complaint.id,
                                                        )}
                                                        className="rounded-sm font-bold text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                                                    >
                                                        {complaint.title}
                                                    </Link>
                                                </td>
                                                <td className="px-4 py-3 text-ink-soft">
                                                    {complaint.category_label}
                                                </td>
                                                <td className="px-4 py-3 text-ink-soft">
                                                    {complaint.complainant_name ??
                                                        '-'}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <ComplaintStatusBadge
                                                        status={
                                                            complaint.status
                                                        }
                                                    />
                                                </td>
                                                <td className="px-4 py-3 text-ink-soft tabular-nums">
                                                    {complaint.created_at ??
                                                        '-'}
                                                </td>
                                            </tr>
                                        ),
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                <ComplaintPagination
                    complaints={complaints}
                    label="Navigasi halaman aduan admin"
                />
            </div>
        </>
    );
}

AdminComplaintIndex.layout = {
    breadcrumbs: [
        {
            title: 'Aduan',
            href: index.url(),
        },
    ],
};
