import { useForm } from '@inertiajs/react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store as storeAdmin } from '@/routes/admin/users';

type AdminForm = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
};

const inputClassName =
    'h-11 rounded-lg border-field bg-surface text-ink placeholder:text-ink-soft focus-visible:border-field focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas';

export function CreateAdminDialog({
    open,
    onCancel,
}: {
    open: boolean;
    onCancel: () => void;
}) {
    const form = useForm<AdminForm>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    function close(): void {
        form.reset();
        form.clearErrors();
        onCancel();
    }

    function submit(event: React.FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        form.post(storeAdmin.url(), {
            preserveScroll: true,
            onSuccess: () => close(),
        });
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) {
                    close();
                }
            }}
        >
            <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto border-hairline bg-surface text-ink shadow-floating">
                <DialogHeader>
                    <DialogTitle className="text-lg leading-6 font-bold">
                        Tambah Admin
                    </DialogTitle>
                    <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                        Akun Admin baru langsung aktif dan dapat login dengan
                        kata sandi yang Anda tetapkan.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="space-y-5">
                    <div className="grid gap-2">
                        <Label htmlFor="admin-name" className="text-ink">
                            Nama lengkap
                        </Label>
                        <Input
                            id="admin-name"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            required
                            maxLength={255}
                            autoComplete="name"
                            placeholder="Contoh: Sari Wulandari"
                            aria-invalid={Boolean(form.errors.name)}
                            aria-describedby={
                                form.errors.name
                                    ? 'admin-name-error'
                                    : undefined
                            }
                            className={inputClassName}
                        />
                        <InputError
                            id="admin-name-error"
                            message={form.errors.name}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="admin-email" className="text-ink">
                            Email
                        </Label>
                        <Input
                            id="admin-email"
                            type="email"
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            required
                            maxLength={255}
                            autoComplete="email"
                            placeholder="Contoh: sari@aygkos.id"
                            aria-invalid={Boolean(form.errors.email)}
                            aria-describedby={
                                form.errors.email
                                    ? 'admin-email-error'
                                    : undefined
                            }
                            className={inputClassName}
                        />
                        <InputError
                            id="admin-email-error"
                            message={form.errors.email}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="admin-password" className="text-ink">
                            Kata sandi
                        </Label>
                        <Input
                            id="admin-password"
                            type="password"
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                            required
                            autoComplete="new-password"
                            aria-invalid={Boolean(form.errors.password)}
                            aria-describedby={
                                form.errors.password
                                    ? 'admin-password-error'
                                    : undefined
                            }
                            className={inputClassName}
                        />
                        <InputError
                            id="admin-password-error"
                            message={form.errors.password}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="admin-password-confirmation"
                            className="text-ink"
                        >
                            Konfirmasi kata sandi
                        </Label>
                        <Input
                            id="admin-password-confirmation"
                            type="password"
                            value={form.data.password_confirmation}
                            onChange={(event) =>
                                form.setData(
                                    'password_confirmation',
                                    event.target.value,
                                )
                            }
                            required
                            autoComplete="new-password"
                            aria-invalid={Boolean(
                                form.errors.password_confirmation,
                            )}
                            aria-describedby={
                                form.errors.password_confirmation
                                    ? 'admin-password-confirmation-error'
                                    : undefined
                            }
                            className={inputClassName}
                        />
                        <InputError
                            id="admin-password-confirmation-error"
                            message={form.errors.password_confirmation}
                        />
                    </div>

                    <DialogFooter className="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={form.processing}
                            onClick={close}
                            className="h-11 cursor-pointer"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="h-11 cursor-pointer bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                        >
                            {form.processing ? 'Menyimpan…' : 'Buat akun'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
