import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    BedDouble,
    CalendarDays,
    MapPin,
    MessageSquareText,
    Paperclip,
    UserRound,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { ComplaintStatusBadge } from '@/components/complaints/status-badge';
import InputError from '@/components/input-error';
import { fieldClass, textareaClass } from '@/components/owner/kost-form/styles';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index, respond } from '@/routes/admin/complaints';

type ComplaintDetail = {
    id: string;
    category: string;
    category_label: string;
    title: string;
    status: string;
    description: string;
    complainant_name: string | null;
    complainant_email: string | null;
    complainant: {
        name: string | null;
        email: string | null;
    };
    kost: {
        id: string;
        name: string;
        city: string;
    } | null;
    room: {
        id: string;
        name: string;
    } | null;
    handler: string | null;
    admin_response: string | null;
    responded_at: string | null;
    created_at: string | null;
    attachments: {
        id: string;
        name: string;
        url: string;
    }[];
};

const statusLabels: Record<string, string> = {
    baru: 'Baru',
    diproses: 'Diproses',
    selesai: 'Selesai',
};

export default function AdminComplaintShow({
    complaint,
    statuses,
}: {
    complaint: ComplaintDetail;
    statuses: string[];
}) {
    const form = useForm({
        status: complaint.status,
        admin_response: complaint.admin_response ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        form.post(respond.url(complaint.id), { preserveScroll: true });
    }

    return (
        <>
            <Head title={`Aduan ${complaint.title}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-2">
                    <Link
                        href={index.url()}
                        className="inline-flex items-center gap-1.5 rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Kembali ke Aduan
                    </Link>

                    <p className="text-xs leading-4 font-bold tracking-wide text-ink-soft uppercase">
                        {complaint.category_label}
                    </p>

                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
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
                        <span className="inline-flex items-center gap-1.5">
                            <UserRound
                                className="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            {complaint.complainant.name ?? '-'}
                            {complaint.complainant.email !== null
                                ? ` · ${complaint.complainant.email}`
                                : ''}
                        </span>
                    </p>
                </header>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="space-y-3 rounded-xl border border-hairline bg-surface p-5 sm:p-6 lg:col-span-2">
                        <h2 className="text-lg leading-6 font-bold text-ink">
                            Isi aduan
                        </h2>
                        <p className="max-w-[75ch] text-sm leading-[22px] whitespace-pre-line text-ink">
                            {complaint.description}
                        </p>

                        {complaint.kost !== null && (
                            <p className="flex items-center gap-1.5 rounded-lg bg-canvas px-3 py-2 text-sm leading-[22px] text-ink-soft">
                                <MapPin
                                    className="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                Kost terkait: {complaint.kost.name} ·{' '}
                                {complaint.kost.city}
                            </p>
                        )}

                        {complaint.room !== null && (
                            <p className="flex items-center gap-1.5 rounded-lg bg-canvas px-3 py-2 text-sm leading-[22px] text-ink-soft">
                                <BedDouble
                                    className="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                Tipe kamar terkait: {complaint.room.name}
                            </p>
                        )}
                    </section>

                    <section className="space-y-3 rounded-xl border border-hairline bg-surface p-5 sm:p-6">
                        <h2 className="text-lg leading-6 font-bold text-ink">
                            Pengadu
                        </h2>
                        <dl className="grid gap-2 text-sm leading-[22px]">
                            <div>
                                <dt className="text-xs font-medium text-ink-soft">
                                    Nama
                                </dt>
                                <dd className="text-ink">
                                    {complaint.complainant.name ?? '-'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium text-ink-soft">
                                    Email
                                </dt>
                                <dd className="break-all text-ink">
                                    {complaint.complainant.email ?? '-'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium text-ink-soft">
                                    Kategori
                                </dt>
                                <dd className="text-ink">
                                    {complaint.category_label}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="space-y-3 rounded-xl border border-hairline bg-surface p-5 sm:p-6 lg:col-span-2">
                        <h2 className="flex items-center gap-2 text-lg leading-6 font-bold text-ink">
                            <MessageSquareText
                                className="size-5 text-ember-ink"
                                aria-hidden="true"
                            />
                            Tanggapan sebelumnya
                        </h2>

                        {complaint.admin_response === null ? (
                            <p className="text-sm leading-[22px] text-ink-soft">
                                Belum ada tanggapan.
                            </p>
                        ) : (
                            <>
                                <p className="max-w-[75ch] text-sm leading-[22px] whitespace-pre-line text-ink">
                                    {complaint.admin_response}
                                </p>
                                <p className="text-xs leading-4 text-ink-soft">
                                    {complaint.handler ?? 'Admin'}
                                    {complaint.responded_at !== null
                                        ? ` · ${complaint.responded_at}`
                                        : ''}
                                </p>
                            </>
                        )}
                    </section>

                    <section className="space-y-3 rounded-xl border border-hairline bg-surface p-5 sm:p-6">
                        <h2 className="text-lg leading-6 font-bold text-ink">
                            Lampiran
                        </h2>

                        {complaint.attachments.length === 0 ? (
                            <p className="text-sm leading-[22px] text-ink-soft">
                                Tidak ada lampiran.
                            </p>
                        ) : (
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
                        )}
                    </section>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-xl border border-hairline bg-surface p-5 sm:p-6"
                >
                    <header className="space-y-1">
                        <h2 className="text-lg leading-6 font-bold text-ink">
                            Tulis tanggapan
                        </h2>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            Status berubah sesuai pilihan dan pengadu menerima
                            notifikasi begitu tanggapan tersimpan.
                        </p>
                    </header>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="complaint-response-status"
                            className="text-ink"
                        >
                            Status
                        </Label>
                        <select
                            id="complaint-response-status"
                            value={form.data.status}
                            onChange={(event) =>
                                form.setData('status', event.target.value)
                            }
                            aria-invalid={Boolean(form.errors.status)}
                            className={fieldClass}
                        >
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {statusLabels[status] ?? status}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.status} />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="complaint-response"
                            className="text-ink"
                        >
                            Tanggapan
                        </Label>
                        <textarea
                            id="complaint-response"
                            value={form.data.admin_response}
                            onChange={(event) =>
                                form.setData(
                                    'admin_response',
                                    event.target.value,
                                )
                            }
                            required
                            maxLength={5000}
                            rows={6}
                            placeholder="Jelaskan hasil pemeriksaan dan langkah yang diambil."
                            aria-invalid={Boolean(form.errors.admin_response)}
                            className={textareaClass}
                        />
                        <p className="text-xs leading-4 text-ink-soft">
                            Maksimal 5000 karakter.
                        </p>
                        <InputError message={form.errors.admin_response} />
                    </div>

                    <div className="flex justify-end border-t border-hairline pt-4">
                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="h-10 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                        >
                            {form.processing
                                ? 'Menyimpan…'
                                : 'Simpan tanggapan'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminComplaintShow.layout = {
    breadcrumbs: [
        {
            title: 'Aduan',
            href: index.url(),
        },
    ],
};
