import { Form, Head, Link, usePage } from '@inertiajs/react';
import { AlertTriangle, ShieldCheck, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import CustomerProfileController from '@/actions/App/Http/Controllers/Customer/ProfileController';
import InputError from '@/components/input-error';
import {
    LandingBrand,
    LandingNavbar,
} from '@/components/landing/landing-navbar';
import PasswordInput from '@/components/password-input';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

type Props = {
    mustVerifyEmail: boolean;
    status: string | null;
    passwordRules: string;
};

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

const fieldClass =
    'h-11 w-full rounded-lg border-field bg-surface text-base text-ink placeholder:text-ink-soft focus-visible:border-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface md:text-sm';

export default function CustomerProfile({
    mustVerifyEmail,
    status,
    passwordRules,
}: Props) {
    const { auth } = usePage<PageProps>().props;
    const canManageSensitiveActions = auth.user.email_verified_at !== null;

    return (
        <div className="flex min-h-screen flex-col bg-canvas font-brand">
            <Head title="Profil Saya" />

            <a
                href="#konten-utama"
                className="sr-only rounded-lg bg-surface px-4 py-3 text-sm font-medium text-ink focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:ring-2 focus:ring-ink focus:ring-offset-2 focus:ring-offset-canvas focus:outline-none"
            >
                Lewati ke konten utama
            </a>

            <LandingNavbar />

            <main
                id="konten-utama"
                className="mx-auto w-full max-w-[1200px] flex-1 px-4 pt-8 pb-12 sm:px-6"
            >
                <div className="mx-auto w-full max-w-2xl space-y-6">
                    <header className="space-y-2">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
                            Profil Saya
                        </h1>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            Kelola data akun, nomor WhatsApp, dan keamanan
                            akunmu di satu tempat.
                        </p>
                    </header>

                    <ProfileCard
                        user={auth.user}
                        mustVerifyEmail={mustVerifyEmail}
                        status={status}
                    />

                    {canManageSensitiveActions && (
                        <>
                            <SecurityCard passwordRules={passwordRules} />
                            <DeleteAccountCard />
                        </>
                    )}
                </div>
            </main>

            <footer className="border-t border-hairline bg-surface">
                <div className="mx-auto flex w-full max-w-[1200px] flex-col gap-2 px-4 py-8 sm:px-6">
                    <LandingBrand />
                    <p className="text-sm leading-[22px] text-ink-soft">
                        AYGKOS membantu kamu membandingkan kost dengan data yang
                        jelas dan terbaru.
                    </p>
                </div>
            </footer>
        </div>
    );
}

function ProfileCard({
    user,
    mustVerifyEmail,
    status,
}: {
    user: Auth['user'];
    mustVerifyEmail: boolean;
    status: string | null;
}) {
    const getInitials = useInitials();
    const [preview, setPreview] = useState<string | null>(null);
    const avatarInput = useRef<HTMLInputElement>(null);
    const nameInput = useRef<HTMLInputElement>(null);
    const emailInput = useRef<HTMLInputElement>(null);
    const whatsappInput = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (preview === null) {
            return;
        }

        return () => URL.revokeObjectURL(preview);
    }, [preview]);

    return (
        <section className="rounded-lg border border-hairline bg-surface p-6">
            <header className="space-y-1">
                <h2 className="text-lg leading-6 font-bold text-ink">Profil</h2>
                <p className="text-sm leading-[22px] text-ink-soft">
                    Nama, email, dan foto profil yang tampil di akunmu.
                </p>
            </header>

            <Form
                {...CustomerProfileController.update.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess={['avatar']}
                onSuccess={() => setPreview(null)}
                onError={(errors) => {
                    if (errors.avatar) {
                        avatarInput.current?.focus();

                        return;
                    }

                    if (errors.name) {
                        nameInput.current?.focus();

                        return;
                    }

                    if (errors.email) {
                        emailInput.current?.focus();

                        return;
                    }

                    if (errors.whatsapp_number) {
                        whatsappInput.current?.focus();
                    }
                }}
                className="mt-6 space-y-6"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <Avatar className="size-20 shrink-0 overflow-hidden rounded-full border border-hairline">
                                <AvatarImage
                                    src={preview ?? user.avatar}
                                    alt={`Foto profil ${user.name}`}
                                    className="object-cover"
                                />
                                <AvatarFallback className="rounded-full bg-ember-wash text-lg font-bold text-ember-ink">
                                    {getInitials(user.name)}
                                </AvatarFallback>
                            </Avatar>

                            <div className="grid min-w-0 flex-1 gap-2">
                                <Label htmlFor="avatar">Foto profil</Label>

                                <Input
                                    id="avatar"
                                    ref={avatarInput}
                                    type="file"
                                    name="avatar"
                                    accept="image/jpeg,image/png,image/webp"
                                    aria-describedby={
                                        errors.avatar
                                            ? 'avatar-hint avatar-error'
                                            : 'avatar-hint'
                                    }
                                    aria-invalid={Boolean(errors.avatar)}
                                    className={cn(
                                        'h-auto w-full cursor-pointer rounded-lg border-field bg-surface py-2 text-sm text-ink file:font-medium focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface',
                                    )}
                                    onChange={(event) => {
                                        const file = event.target.files?.[0];

                                        setPreview(
                                            file
                                                ? URL.createObjectURL(file)
                                                : null,
                                        );
                                    }}
                                />

                                <p
                                    id="avatar-hint"
                                    className="text-sm leading-[22px] text-ink-soft"
                                >
                                    JPG, PNG, atau WebP maksimal 3 MB.
                                </p>

                                <InputError
                                    id="avatar-error"
                                    message={errors.avatar}
                                />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Nama lengkap</Label>

                            <Input
                                id="name"
                                ref={nameInput}
                                name="name"
                                defaultValue={user.name}
                                required
                                autoComplete="name"
                                autoCapitalize="words"
                                className={fieldClass}
                                aria-describedby={
                                    errors.name ? 'name-error' : undefined
                                }
                                aria-invalid={Boolean(errors.name)}
                            />

                            <InputError id="name-error" message={errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="email">Email</Label>

                            <Input
                                id="email"
                                ref={emailInput}
                                type="email"
                                name="email"
                                defaultValue={user.email}
                                required
                                autoComplete="username"
                                className={fieldClass}
                                aria-describedby={
                                    errors.email
                                        ? 'email-hint email-error'
                                        : 'email-hint'
                                }
                                aria-invalid={Boolean(errors.email)}
                            />

                            <p
                                id="email-hint"
                                className="text-sm leading-[22px] text-ink-soft"
                            >
                                Mengubah email akan membatalkan verifikasi email
                                saat ini.
                            </p>

                            <InputError
                                id="email-error"
                                message={errors.email}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="whatsapp_number">
                                Nomor WhatsApp (opsional)
                            </Label>

                            <Input
                                id="whatsapp_number"
                                ref={whatsappInput}
                                type="tel"
                                name="whatsapp_number"
                                inputMode="tel"
                                defaultValue={user.whatsapp_number ?? ''}
                                placeholder="081234567890"
                                autoComplete="tel"
                                className={fieldClass}
                                aria-describedby={
                                    errors.whatsapp_number
                                        ? 'whatsapp-hint whatsapp-error'
                                        : 'whatsapp-hint'
                                }
                                aria-invalid={Boolean(errors.whatsapp_number)}
                            />

                            <p
                                id="whatsapp-hint"
                                className="text-sm leading-[22px] text-ink-soft"
                            >
                                Nomor ini tidak diverifikasi lewat kode OTP.
                                Kosongkan kolom untuk menghapus nomor.
                            </p>

                            <InputError
                                id="whatsapp-error"
                                message={errors.whatsapp_number}
                            />
                        </div>

                        {mustVerifyEmail && user.email_verified_at === null && (
                            <div className="rounded-lg border border-status-pending/30 bg-status-pending-bg p-4 text-sm leading-[22px] text-status-pending">
                                Email belum terverifikasi.{' '}
                                <Link
                                    href={send()}
                                    as="button"
                                    className="rounded font-bold underline underline-offset-2 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none"
                                >
                                    Kirim ulang email verifikasi.
                                </Link>
                                {status === 'verification-link-sent' && (
                                    <p className="mt-2 font-bold">
                                        Tautan verifikasi baru sudah dikirim ke
                                        emailmu.
                                    </p>
                                )}
                                <p className="mt-2">
                                    Perbaiki email di atas bila alamatnya salah.
                                    Kartu Keamanan dan Hapus akun tersedia
                                    setelah email terverifikasi.
                                </p>
                            </div>
                        )}

                        <div className="flex justify-end">
                            <Button
                                type="submit"
                                disabled={processing}
                                className={cn(
                                    'h-11 rounded-lg bg-ember px-5 text-sm font-medium text-ink shadow-none hover:bg-ember/90 dark:text-canvas',
                                    focusRing,
                                )}
                            >
                                {processing ? 'Menyimpan…' : 'Simpan perubahan'}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </section>
    );
}

function SecurityCard({ passwordRules }: { passwordRules: string }) {
    const currentPasswordInput = useRef<HTMLInputElement>(null);
    const newPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <section className="rounded-lg border border-hairline bg-surface p-6">
            <header className="flex items-start gap-3">
                <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-ember-wash text-ember-ink">
                    <ShieldCheck className="size-5" aria-hidden="true" />
                </span>
                <div className="space-y-1">
                    <h2 className="text-lg leading-6 font-bold text-ink">
                        Keamanan
                    </h2>
                    <p className="text-sm leading-[22px] text-ink-soft">
                        Ganti password secara berkala agar akunmu tetap aman.
                    </p>
                </div>
            </header>

            <Form
                {...CustomerProfileController.updatePassword.form()}
                options={{ preserveScroll: true }}
                resetOnError={[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]}
                resetOnSuccess
                onError={(errors) => {
                    if (errors.password) {
                        newPasswordInput.current?.focus();

                        return;
                    }

                    if (errors.current_password) {
                        currentPasswordInput.current?.focus();
                    }
                }}
                className="mt-6 space-y-6"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="current_password">
                                Password saat ini
                            </Label>

                            <PasswordInput
                                id="current_password"
                                ref={currentPasswordInput}
                                name="current_password"
                                autoComplete="current-password"
                                className={fieldClass}
                                aria-describedby={
                                    errors.current_password
                                        ? 'current-password-error'
                                        : undefined
                                }
                                aria-invalid={Boolean(errors.current_password)}
                                showLabel="Tampilkan password saat ini"
                                hideLabel="Sembunyikan password saat ini"
                            />

                            <InputError
                                id="current-password-error"
                                message={errors.current_password}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Password baru</Label>

                            <PasswordInput
                                id="password"
                                ref={newPasswordInput}
                                name="password"
                                autoComplete="new-password"
                                className={fieldClass}
                                passwordrules={passwordRules}
                                aria-describedby={
                                    errors.password
                                        ? 'password-hint password-error'
                                        : 'password-hint'
                                }
                                aria-invalid={Boolean(errors.password)}
                                showLabel="Tampilkan password baru"
                                hideLabel="Sembunyikan password baru"
                            />

                            <p
                                id="password-hint"
                                className="text-sm leading-[22px] text-ink-soft"
                            >
                                Gunakan password panjang yang tidak dipakai di
                                layanan lain.
                            </p>

                            <InputError
                                id="password-error"
                                message={errors.password}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Konfirmasi password baru
                            </Label>

                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                className={fieldClass}
                                passwordrules={passwordRules}
                                aria-describedby={
                                    errors.password_confirmation
                                        ? 'password-confirmation-error'
                                        : undefined
                                }
                                aria-invalid={Boolean(
                                    errors.password_confirmation,
                                )}
                                showLabel="Tampilkan konfirmasi password"
                                hideLabel="Sembunyikan konfirmasi password"
                            />

                            <InputError
                                id="password-confirmation-error"
                                message={errors.password_confirmation}
                            />
                        </div>

                        <div className="flex justify-end">
                            <Button
                                type="submit"
                                disabled={processing}
                                className={cn(
                                    'h-11 rounded-lg bg-ember px-5 text-sm font-medium text-ink shadow-none hover:bg-ember/90 dark:text-canvas',
                                    focusRing,
                                )}
                            >
                                {processing
                                    ? 'Memperbarui…'
                                    : 'Perbarui password'}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </section>
    );
}

function DeleteAccountCard() {
    const passwordInput = useRef<HTMLInputElement>(null);

    return (
        <section className="rounded-lg border border-hairline bg-surface p-6">
            <header className="flex items-start gap-3">
                <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-status-rejected-bg text-status-rejected">
                    <AlertTriangle className="size-5" aria-hidden="true" />
                </span>
                <div className="space-y-1">
                    <h2 className="text-lg leading-6 font-bold text-ink">
                        Hapus akun
                    </h2>
                    <p className="text-sm leading-[22px] text-ink-soft">
                        Menghapus akun bersifat permanen. Data akun dan foto
                        profilmu tidak dapat dipulihkan.
                    </p>
                </div>
            </header>

            <Dialog>
                <DialogTrigger asChild>
                    <Button
                        variant="secondary"
                        className={cn(
                            'mt-6 h-11 rounded-lg border border-hairline bg-surface px-4 text-sm font-medium text-danger hover:bg-status-rejected-bg',
                            focusRing,
                        )}
                    >
                        <Trash2 className="size-4" aria-hidden="true" />
                        Hapus akun saya
                    </Button>
                </DialogTrigger>

                <DialogContent className="border-hairline bg-surface text-ink shadow-floating">
                    <DialogHeader>
                        <DialogTitle className="text-lg leading-6 font-bold">
                            Hapus akun ini?
                        </DialogTitle>
                        <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                            Seluruh data akun dan foto profil akan dihapus
                            permanen. Masukkan password untuk mengonfirmasi.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...CustomerProfileController.destroy.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        onError={() => passwordInput.current?.focus()}
                        className="space-y-6"
                    >
                        {({ resetAndClearErrors, processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="delete_password">
                                        Password
                                    </Label>

                                    <PasswordInput
                                        id="delete_password"
                                        ref={passwordInput}
                                        name="password"
                                        autoComplete="current-password"
                                        className={fieldClass}
                                        aria-describedby={
                                            errors.password
                                                ? 'delete-password-error'
                                                : undefined
                                        }
                                        aria-invalid={Boolean(errors.password)}
                                        showLabel="Tampilkan password"
                                        hideLabel="Sembunyikan password"
                                    />

                                    <InputError
                                        id="delete-password-error"
                                        message={errors.password}
                                    />
                                </div>

                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            className={cn(
                                                'h-11 rounded-lg border border-hairline bg-surface text-ink hover:bg-canvas',
                                                focusRing,
                                            )}
                                            onClick={() =>
                                                resetAndClearErrors()
                                            }
                                        >
                                            Batal
                                        </Button>
                                    </DialogClose>

                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className={cn(
                                            'h-11 rounded-lg bg-danger px-5 text-sm font-bold text-danger-ink hover:bg-danger/90',
                                            focusRing,
                                        )}
                                    >
                                        {processing
                                            ? 'Menghapus…'
                                            : 'Hapus akun'}
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </section>
    );
}
