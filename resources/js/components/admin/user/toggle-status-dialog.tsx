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
import type { UserRow } from '@/components/admin/user/user-table';

export function ToggleStatusDialog({
    open,
    user,
    processing,
    error,
    onCancel,
    onConfirm,
}: {
    open: boolean;
    user: UserRow | null;
    processing: boolean;
    error?: string;
    onCancel: () => void;
    onConfirm: () => void;
}) {
    const deactivating = user?.is_active === true;

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) {
                    onCancel();
                }
            }}
        >
            <DialogContent className="border-hairline bg-surface text-ink shadow-floating">
                <DialogHeader>
                    <DialogTitle className="text-lg leading-6 font-bold">
                        {deactivating ? 'Nonaktifkan akun?' : 'Aktifkan akun?'}
                    </DialogTitle>
                    <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                        {deactivating
                            ? `Akun ${user?.name ?? ''} akan dinonaktifkan dan tidak dapat login sampai diaktifkan kembali.`
                            : `Akun ${user?.name ?? ''} akan diaktifkan kembali dan dapat login seperti biasa.`}
                    </DialogDescription>
                </DialogHeader>

                {deactivating && user?.role === 'pemilik_kost' && (
                    <p className="rounded-lg border border-status-pending/40 bg-status-pending-bg px-3 py-2 text-sm leading-[22px] text-status-pending">
                        Seluruh kost milik akun ini tidak tampil kepada publik
                        selama akun nonaktif.
                    </p>
                )}

                <InputError message={error} />

                <DialogFooter className="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={onCancel}
                        className="cursor-pointer"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        disabled={processing}
                        onClick={onConfirm}
                        className={
                            deactivating
                                ? 'cursor-pointer bg-status-rejected text-white shadow-none hover:bg-status-rejected/90'
                                : 'cursor-pointer bg-ember text-ink shadow-none hover:bg-ember/90 dark:text-canvas'
                        }
                    >
                        {processing
                            ? 'Menyimpan…'
                            : deactivating
                              ? 'Nonaktifkan'
                              : 'Aktifkan'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
