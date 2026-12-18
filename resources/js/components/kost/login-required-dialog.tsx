import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { login } from '@/routes';

/**
 * Dialog yang meminta Guest masuk sebelum melanjutkan aksi, dengan
 * tautan masuk yang membawa `redirect` kembali ke halaman asal bila
 * `redirect` diberikan.
 */
export function LoginRequiredDialog({
    open,
    onOpenChange,
    title,
    description,
    redirect,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: string;
    redirect?: string | null;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="border-hairline bg-surface text-ink shadow-floating">
                <DialogHeader>
                    <DialogTitle className="text-lg leading-6 font-bold">
                        {title}
                    </DialogTitle>
                    <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                        {description}
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button
                            type="button"
                            variant="secondary"
                            className="min-h-11 rounded-lg"
                        >
                            Batal
                        </Button>
                    </DialogClose>
                    <Button asChild className="min-h-11 rounded-lg">
                        <Link
                            href={
                                redirect
                                    ? login.url({
                                          query: { redirect },
                                      })
                                    : login.url()
                            }
                        >
                            Masuk
                        </Link>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
