import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Building2, ImageOff, Plus } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { textareaClass } from '@/components/owner/kost-form/styles';
import {
    cancel as cancelDeletion,
    request as requestDeletion,
} from '@/routes/owner/kosts/deletion';
import {
    create,
    destroy as deleteKost,
    edit as editKost,
    index,
    resubmit as resubmitKost,
    status as changeKostStatus,
} from '@/routes/owner/kosts';
import { index as typeIndex } from '@/routes/owner/kosts/types';
import type { Paginated } from '@/types/pagination';

type KostStatus =
    | 'menunggu_verifikasi'
    | 'disetujui'
    | 'ditolak'
    | 'ditangguhkan'
    | 'nonaktif';

type Kost = {
    id: string;
    name: string;
    city: string;
    type: 'putra' | 'putri' | 'campur';
    status: KostStatus;
    status_reason: string | null;
    deletion_requested: boolean;
    deletion_reason: string | null;
    photo_url: string | null;
};

const statusStyles: Record<KostStatus, string> = {
    menunggu_verifikasi: 'bg-status-pending-bg text-status-pending',
    disetujui: 'bg-status-approved-bg text-status-approved',
    ditolak: 'bg-status-rejected-bg text-status-rejected',
    ditangguhkan: 'bg-status-rejected-bg text-status-rejected',
    nonaktif: 'bg-status-inactive-bg text-status-inactive',
};

const statusLabels: Record<KostStatus, string> = {
    menunggu_verifikasi: 'Menunggu Verifikasi',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    ditangguhkan: 'Ditangguhkan',
    nonaktif: 'Nonaktif',
};

const typeLabels: Record<Kost['type'], string> = {
    putra: 'Putra',
    putri: 'Putri',
    campur: 'Campur',
};

export default function OwnerKostIndex({ kosts }: { kosts: Paginated<Kost> }) {
    return (
        <>
            <Head title="Kost Saya" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
                            Kost Saya
                        </h1>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            Kelola kost yang Anda daftarkan dan pantau status
                            verifikasinya.
                        </p>
                    </div>

                    <Button
                        asChild
                        className="h-10 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                    >
                        <Link href={create()}>
                            <Plus className="size-4" />
                            Ajukan kost
                        </Link>
                    </Button>
                </header>

                {kosts.total === 0 ? (
                    <EmptyState />
                ) : kosts.data.length === 0 ? (
                    <>
                        <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-10 text-center">
                            <p className="text-sm leading-[22px] text-ink-soft">
                                Halaman ini tidak berisi kost.
                            </p>
                            <Button variant="secondary" asChild>
                                <Link href={kosts.first_page_url}>
                                    Kembali ke halaman pertama
                                </Link>
                            </Button>
                        </div>

                        <Pagination kosts={kosts} />
                    </>
                ) : (
                    <>
                        <ul className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            {kosts.data.map((kost) => (
                                <li key={kost.id}>
                                    <KostCard kost={kost} />
                                </li>
                            ))}
                        </ul>

                        <Pagination kosts={kosts} />
                    </>
                )}
            </div>
        </>
    );
}

function KostCard({ kost }: { kost: Kost }) {
    const statusForm = useForm({
        status: kost.status === 'disetujui' ? 'nonaktif' : 'disetujui',
    });
    const resubmitForm = useForm({});
    const deleteForm = useForm({});
    const deletionForm = useForm({ reason: '' });
    const cancelDeletionForm = useForm<{
        deletion_requested_at?: string;
    }>({});
    const [confirmation, setConfirmation] = useState<
        'delete' | 'request' | 'cancel' | null
    >(null);
    const showReason =
        kost.status_reason !== null &&
        (kost.status === 'ditolak' || kost.status === 'ditangguhkan');
    const deletable =
        kost.status === 'menunggu_verifikasi' ||
        kost.status === 'ditolak' ||
        kost.status === 'nonaktif';
    const needsAdminApproval =
        kost.status === 'disetujui' || kost.status === 'ditangguhkan';

    function submitConfirmation(): void {
        if (confirmation === 'delete') {
            deleteForm.delete(deleteKost.url(kost.id), {
                onSuccess: () => setConfirmation(null),
            });
        } else if (confirmation === 'request') {
            deletionForm.post(requestDeletion.url(kost.id), {
                onSuccess: () => {
                    deletionForm.reset();
                    setConfirmation(null);
                },
            });
        } else if (confirmation === 'cancel') {
            cancelDeletionForm.delete(cancelDeletion.url(kost.id), {
                onSuccess: () => setConfirmation(null),
            });
        }
    }

    const confirmationTitle =
        confirmation === 'delete'
            ? 'Hapus kost ini?'
            : confirmation === 'request'
              ? 'Ajukan penghapusan kost?'
              : 'Batalkan permintaan hapus?';
    const confirmationDescription =
        confirmation === 'delete'
            ? 'Kost dan data turunannya akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.'
            : confirmation === 'request'
              ? 'Kost tetap tersimpan sampai Admin memutuskan permintaan ini. Selama menunggu, semua tipe kamar berstatus ditangguhkan dan tidak dapat dikelola.'
              : 'Kost dapat dikelola kembali setelah permintaan dibatalkan.';
    const confirmationProcessing =
        deleteForm.processing ||
        deletionForm.processing ||
        cancelDeletionForm.processing;

    return (
        <article className="flex h-full flex-col overflow-hidden rounded-lg border border-hairline bg-surface">
            {kost.photo_url === null ? (
                <div className="flex aspect-video items-center justify-center bg-canvas text-ink-soft">
                    <div className="flex flex-col items-center gap-2">
                        <ImageOff className="size-8" aria-hidden="true" />
                        <span className="text-xs leading-4">Tanpa foto</span>
                    </div>
                </div>
            ) : (
                <img
                    src={kost.photo_url}
                    alt={`Foto ${kost.name}`}
                    loading="lazy"
                    className="aspect-video w-full object-cover"
                />
            )}

            <div className="flex flex-1 flex-col gap-3 p-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <h2 className="text-lg leading-6 font-bold text-ink">
                        {kost.name}
                    </h2>
                    <span
                        className={cn(
                            'inline-flex rounded-full px-2.5 py-0.5 text-xs leading-4 font-bold',
                            statusStyles[kost.status],
                        )}
                    >
                        {statusLabels[kost.status]}
                    </span>
                </div>

                <dl className="flex flex-wrap gap-x-4 gap-y-1 text-sm leading-[22px] text-ink-soft">
                    <div className="flex items-center gap-1">
                        <dt className="sr-only">Kota</dt>
                        <dd>{kost.city}</dd>
                    </div>
                    <div className="flex items-center gap-1">
                        <dt className="sr-only">Tipe kost</dt>
                        <dd>Kost {typeLabels[kost.type]}</dd>
                    </div>
                </dl>

                {showReason && (
                    <p className="rounded-md bg-status-rejected-bg px-3 py-2 text-sm leading-[22px] text-status-rejected">
                        <span className="font-bold">Alasan: </span>
                        {kost.status_reason}
                    </p>
                )}

                {kost.deletion_requested && (
                    <p className="rounded-md border border-field bg-canvas px-3 py-2 text-sm leading-[22px] text-ink">
                        Permintaan hapus menunggu keputusan Admin.
                        {kost.deletion_reason && (
                            <span className="mt-1 block text-ink-soft">
                                Alasan: {kost.deletion_reason}
                            </span>
                        )}
                    </p>
                )}

                <div className="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-hairline pt-3">
                    {!kost.deletion_requested && (
                        <Link
                            href={editKost.url(kost.id)}
                            aria-label={`Ubah ${kost.name}`}
                            className="inline-flex min-h-11 items-center rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                        >
                            Ubah
                        </Link>
                    )}
                    <Link
                        href={typeIndex.url(kost.id)}
                        aria-label={`Kelola tipe kamar ${kost.name}`}
                        className="inline-flex min-h-11 items-center rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                    >
                        Kelola tipe kamar
                    </Link>

                    {!kost.deletion_requested && kost.status === 'ditolak' && (
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={resubmitForm.processing}
                            onClick={() =>
                                resubmitForm.post(resubmitKost.url(kost.id))
                            }
                            className="min-h-11 rounded-lg"
                        >
                            {resubmitForm.processing
                                ? 'Mengajukan ulang…'
                                : 'Ajukan ulang'}
                        </Button>
                    )}

                    {!kost.deletion_requested &&
                        (kost.status === 'disetujui' ||
                            kost.status === 'nonaktif') && (
                            <div className="grid gap-1">
                                <Button
                                    type="button"
                                    variant="secondary"
                                    disabled={statusForm.processing}
                                    onClick={() => {
                                        statusForm.setData(
                                            'status',
                                            kost.status === 'disetujui'
                                                ? 'nonaktif'
                                                : 'disetujui',
                                        );
                                        statusForm.patch(
                                            changeKostStatus.url(kost.id),
                                            { preserveScroll: true },
                                        );
                                    }}
                                    className="min-h-11 rounded-lg"
                                >
                                    {statusForm.processing
                                        ? 'Menyimpan…'
                                        : kost.status === 'disetujui'
                                          ? 'Nonaktifkan'
                                          : 'Aktifkan'}
                                </Button>
                                <InputError
                                    message={statusForm.errors.status}
                                />
                            </div>
                        )}

                    {kost.deletion_requested ? (
                        <div className="grid gap-1">
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={() => setConfirmation('cancel')}
                                className="min-h-11 rounded-lg"
                            >
                                Batalkan permintaan
                            </Button>
                            <InputError
                                message={
                                    cancelDeletionForm.errors
                                        .deletion_requested_at
                                }
                            />
                        </div>
                    ) : (
                        <>
                            {needsAdminApproval && (
                                <Button
                                    type="button"
                                    variant="secondary"
                                    onClick={() => setConfirmation('request')}
                                    className="min-h-11 rounded-lg"
                                >
                                    Ajukan hapus
                                </Button>
                            )}
                            {deletable && (
                                <Button
                                    type="button"
                                    variant="destructive"
                                    onClick={() => setConfirmation('delete')}
                                    className="min-h-11 rounded-lg"
                                >
                                    Hapus
                                </Button>
                            )}
                        </>
                    )}
                </div>
            </div>

            <Dialog
                open={confirmation !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setConfirmation(null);
                    }
                }}
            >
                <DialogContent
                    className="rounded-xl border-hairline bg-surface text-ink shadow-floating"
                    overlayClassName="bg-scrim"
                >
                    <DialogHeader className="text-left">
                        <DialogTitle className="text-lg leading-6 font-bold">
                            {confirmationTitle}
                        </DialogTitle>
                        <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                            {confirmationDescription}
                        </DialogDescription>
                    </DialogHeader>

                    {confirmation === 'request' && (
                        <div className="grid gap-2">
                            <Label htmlFor={`deletion-reason-${kost.id}`}>
                                Alasan penghapusan (opsional)
                            </Label>
                            <textarea
                                id={`deletion-reason-${kost.id}`}
                                value={deletionForm.data.reason}
                                maxLength={500}
                                rows={3}
                                onChange={(event) =>
                                    deletionForm.setData(
                                        'reason',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={Boolean(
                                    deletionForm.errors.reason,
                                )}
                                className={cn(textareaClass, 'min-h-20')}
                            />
                            <InputError message={deletionForm.errors.reason} />
                        </div>
                    )}

                    <DialogFooter className="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={confirmationProcessing}
                            onClick={() => setConfirmation(null)}
                            className="min-h-11 rounded-lg"
                        >
                            Kembali
                        </Button>
                        <Button
                            type="button"
                            variant={
                                confirmation === 'delete'
                                    ? 'destructive'
                                    : 'default'
                            }
                            disabled={confirmationProcessing}
                            onClick={submitConfirmation}
                            className="min-h-11 rounded-lg"
                        >
                            {confirmationProcessing
                                ? 'Memproses…'
                                : confirmation === 'delete'
                                  ? 'Hapus permanen'
                                  : confirmation === 'request'
                                    ? 'Kirim permintaan'
                                    : 'Batalkan permintaan'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </article>
    );
}

function EmptyState() {
    return (
        <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-14 text-center">
            <span className="grid size-14 place-items-center rounded-full bg-ember-wash text-ember-ink">
                <Building2 className="size-7" aria-hidden="true" />
            </span>
            <div className="space-y-1">
                <h2 className="text-lg leading-6 font-bold text-ink">
                    Belum ada kost
                </h2>
                <p className="max-w-[46ch] text-sm leading-[22px] text-ink-soft">
                    Ajukan kost pertama Anda. Setelah dikirim, kost akan
                    menunggu verifikasi Admin sebelum tampil kepada pencari
                    kost.
                </p>
            </div>
            <Button
                asChild
                className="h-10 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
            >
                <Link href={create()}>
                    <Plus className="size-4" />
                    Ajukan kost
                </Link>
            </Button>
        </div>
    );
}

function Pagination({ kosts }: { kosts: Paginated<Kost> }) {
    if (kosts.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman kost"
            className="flex flex-col items-center justify-between gap-3 sm:flex-row"
        >
            <p className="text-sm leading-[22px] text-ink-soft">
                Halaman {kosts.current_page} dari {kosts.last_page}
                <span className="sr-only">, {kosts.total} kost</span>
            </p>

            <div className="flex gap-2">
                {kosts.prev_page_url === null ? (
                    <Button variant="secondary" disabled>
                        Sebelumnya
                    </Button>
                ) : (
                    <Button variant="secondary" asChild>
                        <Link href={kosts.prev_page_url} preserveScroll>
                            Sebelumnya
                        </Link>
                    </Button>
                )}

                {kosts.next_page_url === null ? (
                    <Button variant="secondary" disabled>
                        Berikutnya
                    </Button>
                ) : (
                    <Button variant="secondary" asChild>
                        <Link href={kosts.next_page_url} preserveScroll>
                            Berikutnya
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}

OwnerKostIndex.layout = {
    breadcrumbs: [
        {
            title: 'Kost Saya',
            href: index.url(),
        },
    ],
};
