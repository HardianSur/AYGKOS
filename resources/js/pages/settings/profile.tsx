import { Form, Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';
import { notice } from '@/routes/verification/whatsapp';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
    pendingWhatsappNumber,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    pendingWhatsappNumber?: string | null;
}) {
    const { auth } = usePage<PageProps>().props;
    const getInitials = useInitials();
    const [preview, setPreview] = useState<string | null>(null);
    const [editingNumber, setEditingNumber] = useState(false);
    const numberForm = useForm({ whatsapp_number: '' });

    const isOwner = auth.user.role === 'pemilik_kost';
    const whatsappVerified = auth.user.whatsapp_verified_at !== null;

    useEffect(() => {
        if (numberForm.errors.whatsapp_number) {
            setEditingNumber(true);
        }
    }, [numberForm.errors.whatsapp_number]);

    const submitNumber = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        numberForm.post(ProfileController.requestWhatsappChange.url(), {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name and email address"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    onSuccess={() => setPreview(null)}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="flex items-center gap-4">
                                <Avatar className="size-20 overflow-hidden rounded-full">
                                    <AvatarImage
                                        src={preview ?? auth.user.avatar}
                                        alt={auth.user.name}
                                        className="object-cover"
                                    />
                                    <AvatarFallback className="rounded-full bg-neutral-200 text-lg text-black dark:bg-neutral-700 dark:text-white">
                                        {getInitials(auth.user.name)}
                                    </AvatarFallback>
                                </Avatar>

                                <div className="grid gap-2">
                                    <Label htmlFor="avatar">Foto profil</Label>

                                    <Input
                                        id="avatar"
                                        type="file"
                                        name="avatar"
                                        accept="image/jpeg,image/png,image/webp"
                                        className="h-auto py-2 file:font-medium focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                                        onChange={(event) => {
                                            const file =
                                                event.target.files?.[0];

                                            setPreview(
                                                file
                                                    ? URL.createObjectURL(file)
                                                    : null,
                                            );
                                        }}
                                    />

                                    <p className="text-sm text-muted-foreground">
                                        JPG, PNG, atau WebP maksimal 3 MB
                                    </p>

                                    <InputError message={errors.avatar} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Full name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Email address"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Your email address is unverified.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Click here to re-send the
                                                verification email.
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                A new verification link has been
                                                sent to your email address.
                                            </div>
                                        )}
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                {auth.user.whatsapp_number !== null && (
                    <section
                        aria-labelledby="whatsapp-heading"
                        className="rounded-xl border border-hairline bg-surface p-5 sm:p-6"
                    >
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div className="min-w-0 space-y-1">
                                <h2
                                    id="whatsapp-heading"
                                    className="text-lg font-bold text-ink"
                                >
                                    Nomor WhatsApp
                                </h2>
                                <p className="text-sm leading-[1.6] text-ink-soft">
                                    {isOwner
                                        ? 'Nomor ini dipakai tombol Hubungi Pemilik pada iklan kost Anda.'
                                        : 'Nomor WhatsApp yang terhubung dengan akun ini.'}
                                </p>
                            </div>

                            <span
                                className={cn(
                                    'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold',
                                    whatsappVerified
                                        ? 'bg-status-approved-bg text-status-approved'
                                        : 'bg-status-pending-bg text-status-pending',
                                )}
                            >
                                {whatsappVerified
                                    ? 'Terverifikasi'
                                    : 'Belum terverifikasi'}
                            </span>
                        </div>

                        <dl className="mt-4 grid gap-1">
                            <dt className="text-xs font-bold text-ink-soft">
                                Nomor aktif
                            </dt>
                            <dd className="text-base font-bold tracking-tight text-ink tabular-nums">
                                {auth.user.whatsapp_number}
                            </dd>
                        </dl>

                        {pendingWhatsappNumber && (
                            <div className="mt-4 rounded-lg border border-hairline bg-canvas p-4">
                                <span className="inline-flex items-center rounded-full bg-status-pending-bg px-2.5 py-1 text-xs font-bold text-status-pending">
                                    Menunggu verifikasi
                                </span>

                                <p className="mt-3 text-sm leading-[1.6] text-ink-soft">
                                    Nomor{' '}
                                    <span className="font-semibold text-ink tabular-nums">
                                        {pendingWhatsappNumber}
                                    </span>{' '}
                                    belum aktif. Nomor lama tetap dipakai pada
                                    tautan WhatsApp sampai verifikasi selesai.
                                </p>

                                <Link
                                    href={notice()}
                                    className="mt-3 inline-flex rounded-sm text-sm font-semibold text-ember-ink underline decoration-ember-ink/40 underline-offset-4 transition-colors hover:decoration-ember-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                                >
                                    Verifikasi nomor baru
                                </Link>
                            </div>
                        )}

                        {isOwner && !editingNumber && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditingNumber(true)}
                                aria-controls="whatsapp-change-form"
                                className="mt-5 h-11 border-field bg-surface px-4 text-sm font-semibold text-ink shadow-none hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                            >
                                Ubah nomor
                            </Button>
                        )}

                        {isOwner && editingNumber && (
                            <form
                                id="whatsapp-change-form"
                                onSubmit={submitNumber}
                                className="mt-5 grid gap-4 border-t border-hairline pt-5"
                            >
                                <div className="grid gap-2">
                                    <Label
                                        htmlFor="whatsapp_number"
                                        className="text-ink"
                                    >
                                        Nomor WhatsApp baru
                                    </Label>

                                    <Input
                                        id="whatsapp_number"
                                        name="whatsapp_number"
                                        type="tel"
                                        inputMode="tel"
                                        autoComplete="tel"
                                        required
                                        placeholder="081234567890"
                                        value={numberForm.data.whatsapp_number}
                                        onChange={(event) =>
                                            numberForm.setData(
                                                'whatsapp_number',
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={
                                            !!numberForm.errors.whatsapp_number
                                        }
                                        aria-describedby={
                                            numberForm.errors.whatsapp_number
                                                ? 'whatsapp_number-help whatsapp_number-error'
                                                : 'whatsapp_number-help'
                                        }
                                        className="h-11 w-full border-field bg-surface text-ink shadow-none placeholder:text-ink-soft/60 focus-visible:border-ember-ink focus-visible:ring-2 focus-visible:ring-ember-ink/35 md:text-base"
                                    />

                                    <p
                                        id="whatsapp_number-help"
                                        className="text-sm leading-[1.6] text-ink-soft"
                                    >
                                        Gunakan nomor Indonesia. Kode 6 digit
                                        dikirim ke nomor baru; nomor lama tetap
                                        aktif sampai kode diverifikasi.
                                    </p>

                                    <InputError
                                        id="whatsapp_number-error"
                                        role="alert"
                                        message={
                                            numberForm.errors.whatsapp_number
                                        }
                                    />
                                </div>

                                <div className="flex flex-col gap-2 sm:flex-row">
                                    <Button
                                        type="submit"
                                        disabled={numberForm.processing}
                                        className="h-11 w-full bg-ember text-sm font-semibold text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface sm:w-auto sm:px-5"
                                    >
                                        {numberForm.processing && <Spinner />}
                                        Kirim kode verifikasi
                                    </Button>

                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            setEditingNumber(false);
                                            numberForm.reset();
                                            numberForm.clearErrors();
                                        }}
                                        disabled={numberForm.processing}
                                        className="h-11 w-full border-field bg-surface text-sm font-semibold text-ink shadow-none hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface sm:w-auto sm:px-5"
                                    >
                                        Batal
                                    </Button>
                                </div>
                            </form>
                        )}
                    </section>
                )}
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
