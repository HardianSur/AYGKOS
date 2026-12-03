import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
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
import { approve, reject, suspend } from '@/routes/admin/kosts';

type Decision = 'approve' | 'reject' | 'suspend';

const textareaClass =
    'min-h-24 w-full rounded-lg border border-field bg-surface px-3 py-2 text-sm leading-[22px] text-ink placeholder:text-ink-soft focus-visible:border-field focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none';

/**
 * Decision controls for one kost. The buttons follow the current status so
 * Admin never sees a control that would fail the status guard.
 */
export function DetailActions({
    kost,
}: {
    kost: { id: string; name: string; status: string };
}) {
    const [decision, setDecision] = useState<Decision | null>(null);
    const [open, setOpen] = useState(false);
    const form = useForm<{ reason: string; status?: string }>({ reason: '' });

    function openDialog(next: Decision): void {
        form.reset();
        form.clearErrors();
        setDecision(next);
        setOpen(true);
    }

    function close(): void {
        if (form.processing) {
            return;
        }

        setOpen(false);
    }

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (decision === null) {
            return;
        }

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        };

        if (decision === 'approve') {
            form.post(approve.url({ kost: kost.id }), options);

            return;
        }

        const url =
            decision === 'reject'
                ? reject.url({ kost: kost.id })
                : suspend.url({ kost: kost.id });

        form.post(url, options);
    }

    if (kost.status !== 'menunggu_verifikasi' && kost.status !== 'disetujui') {
        return null;
    }

    const pending = kost.status === 'menunggu_verifikasi';
    const reasonRequired = decision === 'reject' || decision === 'suspend';

    return (
        <section className="rounded-xl border border-hairline bg-surface p-5">
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="space-y-1">
                    <h2 className="text-lg leading-6 font-bold text-ink">
                        Keputusan verifikasi
                    </h2>
                    <p className="max-w-[60ch] text-sm leading-[22px] text-ink-soft">
                        {pending
                            ? 'Setujui untuk menayangkan kost, atau tolak dengan alasan yang bisa dibaca Pemilik Kost.'
                            : 'Tangguhkan kost bila sudah tidak layak tampil di katalog publik.'}
                    </p>
                </div>

                <div className="flex flex-wrap gap-2">
                    {pending ? (
                        <>
                            <Button
                                type="button"
                                className="min-h-11"
                                onClick={() => openDialog('approve')}
                            >
                                Setujui
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                className="min-h-11"
                                onClick={() => openDialog('reject')}
                            >
                                Tolak
                            </Button>
                        </>
                    ) : (
                        <Button
                            type="button"
                            variant="destructive"
                            className="min-h-11"
                            onClick={() => openDialog('suspend')}
                        >
                            Tangguhkan
                        </Button>
                    )}
                </div>
            </div>

            <Dialog
                open={open}
                onOpenChange={(next) => {
                    if (!next) {
                        close();
                    }
                }}
            >
                <DialogContent className="border-hairline bg-surface text-ink shadow-floating">
                    <form onSubmit={submit} className="grid gap-4">
                        <DialogHeader>
                            <DialogTitle className="text-lg leading-6 font-bold">
                                {decision === 'approve'
                                    ? 'Setujui kost ini?'
                                    : decision === 'reject'
                                      ? 'Tolak pengajuan kost'
                                      : 'Tangguhkan kost'}
                            </DialogTitle>
                            <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                                {decision === 'approve'
                                    ? `Kost “${kost.name}” akan langsung tampil kepada publik dan tidak dapat dikembalikan ke menunggu verifikasi.`
                                    : decision === 'reject'
                                      ? 'Tulis alasan penolakan yang akan dibaca Pemilik Kost. Alasan wajib diisi 10 sampai 500 karakter.'
                                      : 'Kost akan hilang dari katalog publik. Tulis alasan penangguhan yang akan dibaca Pemilik Kost.'}
                            </DialogDescription>
                        </DialogHeader>

                        {reasonRequired ? (
                            <div className="grid gap-2">
                                <Label
                                    htmlFor="review-reason"
                                    className="text-ink"
                                >
                                    Alasan
                                </Label>
                                <textarea
                                    id="review-reason"
                                    value={form.data.reason}
                                    onChange={(event) =>
                                        form.setData(
                                            'reason',
                                            event.target.value,
                                        )
                                    }
                                    rows={4}
                                    maxLength={500}
                                    placeholder="Contoh: Dokumen izin belum lengkap."
                                    aria-invalid={Boolean(form.errors.reason)}
                                    aria-describedby={
                                        form.errors.reason
                                            ? 'review-reason-error'
                                            : undefined
                                    }
                                    className={textareaClass}
                                />
                                <InputError
                                    id="review-reason-error"
                                    message={form.errors.reason}
                                />
                            </div>
                        ) : null}

                        <InputError message={form.errors.status} />

                        <DialogFooter className="gap-2">
                            <Button
                                type="button"
                                variant="secondary"
                                className="min-h-11"
                                disabled={form.processing}
                                onClick={close}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant={
                                    decision === 'approve'
                                        ? 'default'
                                        : 'destructive'
                                }
                                className="min-h-11"
                                disabled={form.processing}
                            >
                                {form.processing
                                    ? 'Menyimpan…'
                                    : decision === 'approve'
                                      ? 'Setujui'
                                      : decision === 'reject'
                                        ? 'Tolak'
                                        : 'Tangguhkan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </section>
    );
}
