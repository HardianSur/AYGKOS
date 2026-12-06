import { Link } from '@inertiajs/react';
import { ArrowRight, CalendarDays, MessagesSquare, Plus } from 'lucide-react';
import { ComplaintPagination } from '@/components/complaints/complaint-pagination';
import { ComplaintStatusBadge } from '@/components/complaints/status-badge';
import type { ComplaintSummary } from '@/components/complaints/types';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/pagination';

/**
 * Riwayat aduan bersama untuk Customer dan Pemilik Kost. Halaman pembungkus
 * hanya menentukan layout dan tautan detail sesuai peran.
 */
export function ComplaintHistory({
    complaints,
    createHref,
    detailHref,
}: {
    complaints: Paginated<ComplaintSummary>;
    createHref: string;
    detailHref: (id: string) => string;
}) {
    return (
        <>
            <header className="flex flex-col justify-between gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end">
                <div className="space-y-2">
                    <h1 className="text-[28px] leading-9 font-extrabold text-ink lg:text-[32px]">
                        Aduan Saya
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Pantau status aduan yang sudah Anda kirim dan baca
                        tanggapan Admin.
                    </p>
                </div>

                <Button
                    asChild
                    className="h-10 shrink-0 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                >
                    <Link href={createHref}>
                        <Plus className="size-4" aria-hidden="true" />
                        Ajukan aduan
                    </Link>
                </Button>
            </header>

            {complaints.total === 0 ? (
                <EmptyState createHref={createHref} />
            ) : complaints.data.length === 0 ? (
                <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-10 text-center">
                    <p className="text-sm leading-[22px] text-ink-soft">
                        Halaman ini tidak berisi aduan.
                    </p>
                    <Button variant="secondary" asChild>
                        <Link href={complaints.first_page_url}>
                            Kembali ke halaman pertama
                        </Link>
                    </Button>
                </div>
            ) : (
                <ul className="space-y-3">
                    {complaints.data.map((complaint) => (
                        <li key={complaint.id}>
                            <article className="rounded-xl border border-hairline bg-surface p-4 sm:p-5">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0 space-y-1">
                                        <p className="text-xs leading-4 font-bold tracking-wide text-ink-soft uppercase">
                                            {complaint.category_label}
                                        </p>
                                        <h2 className="text-lg leading-6 font-bold text-ink">
                                            <Link
                                                href={detailHref(complaint.id)}
                                                className="rounded-sm underline-offset-2 hover:text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none"
                                            >
                                                {complaint.title}
                                            </Link>
                                        </h2>
                                    </div>
                                    <ComplaintStatusBadge
                                        status={complaint.status}
                                    />
                                </div>

                                <p className="mt-2 flex items-center gap-1.5 text-sm leading-[22px] text-ink-soft">
                                    <CalendarDays
                                        className="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    Diajukan {complaint.created_at ?? '-'}
                                </p>

                                {complaint.admin_response !== null && (
                                    <p className="mt-3 line-clamp-2 rounded-lg bg-canvas px-3 py-2 text-sm leading-[22px] text-ink-soft">
                                        {complaint.admin_response}
                                    </p>
                                )}

                                <Link
                                    href={detailHref(complaint.id)}
                                    className="mt-3 inline-flex items-center gap-1.5 rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none"
                                >
                                    Lihat detail
                                    <ArrowRight
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </Link>
                            </article>
                        </li>
                    ))}
                </ul>
            )}

            <ComplaintPagination
                complaints={complaints}
                label="Navigasi halaman aduan"
            />
        </>
    );
}

function EmptyState({ createHref }: { createHref: string }) {
    return (
        <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-14 text-center">
            <span className="grid size-14 place-items-center rounded-full bg-ember-wash text-ember-ink">
                <MessagesSquare className="size-7" aria-hidden="true" />
            </span>

            <div className="space-y-1">
                <h2 className="text-lg leading-6 font-bold text-ink">
                    Belum ada aduan
                </h2>
                <p className="mx-auto max-w-[46ch] text-sm leading-[22px] text-ink-soft">
                    Aduan yang Anda kirim akan muncul di sini beserta status dan
                    tanggapan Admin.
                </p>
            </div>

            <Button asChild className="h-10 rounded-lg">
                <Link href={createHref}>
                    Ajukan aduan
                    <ArrowRight className="size-4" aria-hidden="true" />
                </Link>
            </Button>
        </div>
    );
}
