import { Link, router, usePage } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { destroy, store } from '@/routes/favorites';

export function FavoriteButton({
    roomTypeId,
    favoriteId,
    kostName,
    className,
    loginRedirect,
}: {
    roomTypeId: string | null;
    favoriteId: string | null;
    kostName: string;
    className?: string;
    // Bila diisi, Guest diarahkan ke login lalu kembali ke path ini.
    loginRedirect?: string;
}) {
    const user = usePage().props.auth.user ?? null;
    const [loginOpen, setLoginOpen] = useState(false);
    const [processing, setProcessing] = useState(false);
    const saved = favoriteId !== null;

    // Peran lain tidak punya favorit; jangan tampilkan aksi yang pasti ditolak.
    if (roomTypeId === null || (user !== null && user.role !== 'customer')) {
        return null;
    }

    function handleClick() {
        if (roomTypeId === null) {
            return;
        }

        if (user === null) {
            if (loginRedirect !== undefined) {
                router.visit(login.url({ query: { redirect: loginRedirect } }));

                return;
            }

            setLoginOpen(true);

            return;
        }

        setProcessing(true);

        const options = {
            preserveScroll: true,
            onFinish: () => setProcessing(false),
        };

        if (favoriteId !== null) {
            router.delete(destroy(favoriteId), options);

            return;
        }

        router.post(store(roomTypeId), {}, options);
    }

    return (
        <>
            <button
                type="button"
                aria-pressed={saved}
                aria-label={
                    saved
                        ? `Hapus ${kostName} dari favorit`
                        : `Simpan ${kostName} ke favorit`
                }
                disabled={processing}
                onClick={handleClick}
                className={cn(
                    'inline-flex size-9 items-center justify-center rounded-full border border-hairline bg-surface/95 text-ink shadow-floating backdrop-blur transition-colors hover:bg-surface focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60',
                    className,
                )}
            >
                <Heart
                    className={cn(
                        'size-4',
                        saved && 'fill-current text-ember-ink',
                    )}
                    aria-hidden="true"
                />
            </button>

            <Dialog open={loginOpen} onOpenChange={setLoginOpen}>
                <DialogContent className="border-hairline bg-surface text-ink shadow-floating">
                    <DialogHeader>
                        <DialogTitle className="text-lg leading-6 font-bold">
                            Masuk untuk menyimpan favorit
                        </DialogTitle>
                        <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                            Favorit tersimpan di akunmu. Masuk dulu, lalu tandai
                            kamar yang kamu suka dari kartu kost.
                        </DialogDescription>
                    </DialogHeader>

                    <DialogFooter className="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setLoginOpen(false)}
                        >
                            Nanti saja
                        </Button>
                        <Button asChild>
                            <Link href={login()}>Masuk</Link>
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
