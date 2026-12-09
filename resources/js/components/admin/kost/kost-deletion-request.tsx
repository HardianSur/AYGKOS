import { useForm } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { toast } from 'sonner';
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
import { textareaClass } from '@/components/owner/kost-form/styles';
import { approve, reject } from '@/routes/admin/kosts/deletion';

export function KostDeletionRequest({
    kost,
}: {
    kost: {
        id: string;
        name: string;
        requestedAt: string;
        requestId: string;
        reason: string | null;
    };
}) {
    const approveForm = useForm({ deletion_request_id: kost.requestId });
    const rejectForm = useForm({
        deletion_request_id: kost.requestId,
        reason: '',
    });
    const [confirmApproval, setConfirmApproval] = useState(false);

    function submitRejection(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        rejectForm.post(reject.url(kost.id));
    }

    function confirmDeletion(): void {
        approveForm.post(approve.url(kost.id), {
            onSuccess: () => setConfirmApproval(false),
            onError: (errors) => {
                if (errors.deletion_requested_at) {
                    toast.error(errors.deletion_requested_at);
                }
            },
        });
    }

    return (
        <section
            aria-labelledby="deletion-request-heading"
            className="grid gap-4 rounded-xl border border-status-rejected bg-status-rejected-bg p-4 text-status-rejected"
        >
            <div className="grid gap-1">
                <h2
                    id="deletion-request-heading"
                    className="text-base leading-6 font-bold"
                >
                    Permintaan hapus menunggu keputusan
                </h2>
                <p className="text-sm leading-[22px]">
                    Diajukan pada {kost.requestedAt}.
                </p>
                {kost.reason !== null && (
                    <p className="text-sm leading-[22px]">
                        <span className="font-bold">Alasan Pemilik Kost: </span>
                        {kost.reason}
                    </p>
                )}
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <div className="grid content-start gap-3 rounded-lg border border-hairline bg-surface p-4 text-ink">
                    <h3 className="font-semibold">Setujui penghapusan</h3>
                    <p className="text-sm leading-[22px] text-ink-soft">
                        Menyetujui akan menghapus kost beserta data turunannya
                        dan berkasnya secara permanen.
                    </p>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={approveForm.processing}
                        onClick={() => setConfirmApproval(true)}
                        className="min-h-11 w-full rounded-lg sm:w-fit"
                    >
                        Setujui penghapusan
                    </Button>
                </div>

                <form
                    onSubmit={submitRejection}
                    className="grid gap-3 rounded-lg border border-hairline bg-surface p-4 text-ink"
                >
                    <div className="grid gap-1">
                        <h3 className="font-semibold">Tolak permintaan</h3>
                        <p className="text-sm leading-[22px] text-ink-soft">
                            Alasan penolakan wajib diisi, minimal 10 karakter.
                        </p>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={`deletion-rejection-${kost.id}`}>
                            Alasan penolakan
                        </Label>
                        <textarea
                            id={`deletion-rejection-${kost.id}`}
                            value={rejectForm.data.reason}
                            onChange={(event) =>
                                rejectForm.setData('reason', event.target.value)
                            }
                            minLength={10}
                            maxLength={500}
                            rows={3}
                            required
                            aria-invalid={Boolean(rejectForm.errors.reason)}
                            className={textareaClass}
                        />
                        <InputError message={rejectForm.errors.reason} />
                    </div>
                    <Button
                        type="submit"
                        variant="secondary"
                        disabled={rejectForm.processing}
                        className="min-h-11 w-full rounded-lg sm:w-fit"
                    >
                        {rejectForm.processing
                            ? 'Menyimpan…'
                            : 'Tolak permintaan'}
                    </Button>
                </form>
            </div>

            <Dialog open={confirmApproval} onOpenChange={setConfirmApproval}>
                <DialogContent
                    className="rounded-xl border-hairline bg-surface text-ink shadow-floating"
                    overlayClassName="bg-scrim"
                >
                    <DialogHeader className="text-left">
                        <DialogTitle className="text-lg leading-6 font-bold">
                            Hapus {kost.name}?
                        </DialogTitle>
                        <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                            Kost dan seluruh data turunannya akan dihapus
                            permanen. Tindakan ini tidak dapat dibatalkan.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={approveForm.processing}
                            onClick={() => setConfirmApproval(false)}
                            className="min-h-11 rounded-lg"
                        >
                            Kembali
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={approveForm.processing}
                            onClick={confirmDeletion}
                            className="min-h-11 rounded-lg"
                        >
                            {approveForm.processing
                                ? 'Menghapus…'
                                : 'Hapus permanen'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </section>
    );
}
