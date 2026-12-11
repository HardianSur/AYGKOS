import { Link } from '@inertiajs/react';
import {
    ArrowLeft,
    BedDouble,
    CalendarDays,
    MapPin,
    MessageSquareText,
    Paperclip,
} from 'lucide-react';
import { ComplaintStatusBadge } from '@/components/complaints/status-badge';
import type { ComplaintDetail } from '@/components/complaints/types';

/**
 * Detail aduan milik pengadu. Tautan lampiran sudah bertanda tangan dari
 * server; halaman ini tidak membentuk URL berkas sendiri.
 */
export function ComplaintDetailView({
    complaint,
    backHref,
}: {
    complaint: ComplaintDetail;
    backHref: string;
}) {
    return (
        <>
            <header className="space-y-2 border-b border-hairline pb-6">
                <Link
                    href={backHref}
                    className="inline-flex items-center gap-1.5 rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                >
                    <ArrowLeft className="size-4" aria-hidden="true" />
                    Kembali ke Aduan Saya
                </Link>

                <p className="text-xs leading-4 font-bold tracking-wide text-ink-soft uppercase">
                    {complaint.category_label}
                </p>

                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-[28px] leading-9 font-extrabold text-ink lg:text-[32px]">
                        {complaint.title}
                    </h1>
                    <ComplaintStatusBadge status={complaint.status} />
                </div>

                <p className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm leading-[22px] text-ink-soft">
                    <span className="inline-flex items-center gap-1.5">
                        <CalendarDays
                            className="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        Diajukan {complaint.created_at ?? '-'}
                    </span>
                    {complaint.kost !== null && (
                        <span className="inline-flex items-center gap-1.5">
                            <MapPin
                                className="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            {complaint.kost.name} · {complaint.kost.city}
                        </span>
                    )}
                    {complaint.room !== null && (
                        <span className="inline-flex items-center gap-1.5">
                            <BedDouble
                                className="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            {complaint.room.name}
                        </span>
                    )}
                </p>
            </header>

            <section
                aria-labelledby="isi-aduan"
                className="space-y-3 rounded-xl border border-hairline bg-surface p-5 sm:p-6"
            >
                <h2
                    id="isi-aduan"
                    className="text-lg leading-6 font-bold text-ink"
                >
                    Isi aduan
                </h2>
                <p className="max-w-[75ch] text-sm leading-[22px] whitespace-pre-line text-ink">
                    {complaint.description}
                </p>
            </section>

            {complaint.attachments.length > 0 && (
                <section
                    aria-labelledby="lampiran-aduan"
                    className="space-y-3 rounded-xl border border-hairline bg-surface p-5 sm:p-6"
                >
                    <h2
                        id="lampiran-aduan"
                        className="text-lg leading-6 font-bold text-ink"
                    >
                        Lampiran
                    </h2>
                    <ul className="grid gap-2">
                        {complaint.attachments.map((attachment) => (
                            <li key={attachment.id}>
                                <a
                                    href={attachment.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex max-w-full items-center gap-2 rounded-lg border border-hairline px-3 py-2 text-sm leading-[22px] font-medium text-ember-ink hover:bg-canvas focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none"
                                >
                                    <Paperclip
                                        className="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span className="truncate">
                                        {attachment.name}
                                    </span>
                                </a>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <section
                aria-labelledby="tanggapan-admin"
                className="space-y-3 rounded-xl border border-hairline bg-surface p-5 sm:p-6"
            >
                <h2
                    id="tanggapan-admin"
                    className="flex items-center gap-2 text-lg leading-6 font-bold text-ink"
                >
                    <MessageSquareText
                        className="size-5 text-ember-ink"
                        aria-hidden="true"
                    />
                    Tanggapan Admin
                </h2>

                {complaint.admin_response === null ? (
                    <p className="text-sm leading-[22px] text-ink-soft">
                        Aduan ini belum ditanggapi. Admin akan membalas setelah
                        laporan diperiksa.
                    </p>
                ) : (
                    <>
                        <p className="max-w-[75ch] text-sm leading-[22px] whitespace-pre-line text-ink">
                            {complaint.admin_response}
                        </p>
                        {complaint.responded_at !== null && (
                            <p className="text-xs leading-4 text-ink-soft">
                                Ditanggapi {complaint.responded_at}
                            </p>
                        )}
                    </>
                )}
            </section>
        </>
    );
}
