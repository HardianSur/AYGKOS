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

export function DeleteRuleDialog({
    open,
    name,
    processing,
    error,
    onCancel,
    onConfirm,
}: {
    open: boolean;
    name: string;
    processing: boolean;
    error?: string;
    onCancel: () => void;
    onConfirm: () => void;
}) {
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
                        Hapus aturan?
                    </DialogTitle>
                    <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                        Aturan “{name}” akan dihapus permanen. Tindakan ini
                        tidak dapat dibatalkan.
                    </DialogDescription>
                </DialogHeader>

                <InputError message={error} />

                <DialogFooter className="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={onCancel}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        disabled={processing}
                        onClick={onConfirm}
                    >
                        {processing ? 'Menghapus…' : 'Hapus'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
