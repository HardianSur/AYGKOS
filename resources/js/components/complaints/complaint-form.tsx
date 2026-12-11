import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Send } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import {
    KostCombobox,
    type KostOption,
} from '@/components/complaints/kost-combobox';
import type { CategoryOption } from '@/components/complaints/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    fieldClass,
    fileClass,
    textareaClass,
} from '@/components/owner/kost-form/styles';
import { store } from '@/routes/complaints';

type ComplaintFormData = {
    category: string;
    title: string;
    description: string;
    kost_id: string;
    room_type_id: string;
    attachments: File[];
};

export type LockedComplaintContext = {
    kost: {
        id: string;
        name: string;
        city: string;
    };
    room: {
        id: string;
        name: string;
    };
};

/**
 * Formulir aduan bersama Customer dan Pemilik Kost. Pilihan kost hanya muncul
 * untuk kategori laporan_kost dan dikosongkan pada kategori lain. Bila dibuka
 * dari halaman detail tipe kamar, kost dan tipe kamar sudah terkunci.
 */
export function ComplaintForm({
    categories,
    backHref,
    locked,
}: {
    categories: CategoryOption[];
    backHref: string;
    locked?: LockedComplaintContext | null;
}) {
    const isLocked = locked !== undefined && locked !== null;
    const [selectedKost, setSelectedKost] = useState<KostOption | null>(null);
    const [fileError, setFileError] = useState<string | null>(null);

    const form = useForm<ComplaintFormData>({
        category: isLocked
            ? 'laporan_kost'
            : (categories[0]?.value ?? 'lainnya'),
        title: '',
        description: '',
        kost_id: locked?.kost.id ?? '',
        room_type_id: locked?.room.id ?? '',
        attachments: [],
    });

    const needsKost = !isLocked && form.data.category === 'laporan_kost';

    function changeCategory(value: string): void {
        form.setData('category', value);

        if (value !== 'laporan_kost') {
            form.setData('kost_id', '');
            form.setData('room_type_id', '');
            setSelectedKost(null);
        }
    }

    function chooseKost(option: KostOption | null): void {
        setSelectedKost(option);
        form.setData('kost_id', option?.id ?? '');
    }

    function chooseFiles(files: FileList | null): void {
        const chosen = Array.from(files ?? []);

        if (chosen.length > 3) {
            setFileError('Pilih maksimal tiga berkas.');
        } else {
            setFileError(null);
        }

        form.setData('attachments', chosen);
    }

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        if (fileError !== null) {
            return;
        }

        form.post(store.url(), { forceFormData: true });
    }

    return (
        <>
            <header className="space-y-2 border-b border-hairline pb-6">
                <Link
                    href={backHref}
                    className="inline-flex items-center gap-1.5 rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                >
                    <ArrowLeft className="size-4" aria-hidden="true" />
                    Kembali ke Aduan Saya
                </Link>

                <h1 className="text-[28px] leading-9 font-extrabold text-ink lg:text-[32px]">
                    Ajukan Aduan
                </h1>
                <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                    {isLocked
                        ? 'Jelaskan masalah pada kamar ini. Kost dan tipe kamar sudah terisi dari halaman yang Anda buka. Aduan tidak dapat diubah setelah dikirim.'
                        : 'Jelaskan masalah yang Anda temui. Sertakan kost terkait bila aduan menyangkut kost tertentu. Aduan tidak dapat diubah setelah dikirim.'}
                </p>
            </header>

            <form onSubmit={submit} className="space-y-5">
                <section className="space-y-5 rounded-xl border border-hairline bg-surface p-5 sm:p-6">
                    {isLocked ? (
                        <dl className="grid gap-3 rounded-lg border border-hairline bg-canvas p-4 text-sm leading-[22px] sm:grid-cols-2">
                            <div>
                                <dt className="text-xs font-bold text-ink-soft">
                                    Kost
                                </dt>
                                <dd className="font-medium text-ink">
                                    {locked.kost.name} · {locked.kost.city}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-bold text-ink-soft">
                                    Tipe kamar
                                </dt>
                                <dd className="font-medium text-ink">
                                    {locked.room.name}
                                </dd>
                            </div>
                            <InputError message={form.errors.kost_id} />
                            <InputError message={form.errors.room_type_id} />
                        </dl>
                    ) : (
                        <div className="grid gap-2">
                            <Label
                                htmlFor="complaint-category"
                                className="text-ink"
                            >
                                Kategori
                            </Label>
                            <select
                                id="complaint-category"
                                value={form.data.category}
                                onChange={(event) =>
                                    changeCategory(event.target.value)
                                }
                                aria-invalid={Boolean(form.errors.category)}
                                aria-describedby={
                                    form.errors.category
                                        ? 'complaint-category-error'
                                        : undefined
                                }
                                className={fieldClass}
                            >
                                {categories.map((category) => (
                                    <option
                                        key={category.value}
                                        value={category.value}
                                    >
                                        {category.label}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                id="complaint-category-error"
                                message={form.errors.category}
                            />
                        </div>
                    )}

                    {needsKost && (
                        <KostCombobox
                            value={selectedKost}
                            onChange={chooseKost}
                            error={form.errors.kost_id}
                        />
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="complaint-title" className="text-ink">
                            Judul aduan
                        </Label>
                        <Input
                            id="complaint-title"
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                            required
                            maxLength={255}
                            autoComplete="off"
                            placeholder="Ringkas masalahnya dalam satu baris"
                            aria-invalid={Boolean(form.errors.title)}
                            aria-describedby={
                                form.errors.title
                                    ? 'complaint-title-error'
                                    : undefined
                            }
                            className={fieldClass}
                        />
                        <InputError
                            id="complaint-title-error"
                            message={form.errors.title}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="complaint-description"
                            className="text-ink"
                        >
                            Deskripsi
                        </Label>
                        <textarea
                            id="complaint-description"
                            value={form.data.description}
                            onChange={(event) =>
                                form.setData('description', event.target.value)
                            }
                            required
                            maxLength={5000}
                            rows={7}
                            placeholder="Ceritakan kronologi, lokasi, dan bukti yang Anda miliki."
                            aria-invalid={Boolean(form.errors.description)}
                            aria-describedby={
                                form.errors.description
                                    ? 'complaint-description-error'
                                    : 'complaint-description-hint'
                            }
                            className={textareaClass}
                        />
                        <p
                            id="complaint-description-hint"
                            className="text-xs leading-4 text-ink-soft"
                        >
                            Maksimal 5000 karakter.
                        </p>
                        <InputError
                            id="complaint-description-error"
                            message={form.errors.description}
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="complaint-attachments"
                            className="text-ink"
                        >
                            Lampiran (opsional)
                        </Label>
                        <input
                            id="complaint-attachments"
                            type="file"
                            multiple
                            accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                            onChange={(event) =>
                                chooseFiles(event.target.files)
                            }
                            aria-invalid={Boolean(
                                form.errors.attachments ?? fileError,
                            )}
                            aria-describedby="complaint-attachments-hint"
                            className={fileClass}
                        />
                        <p
                            id="complaint-attachments-hint"
                            className="text-xs leading-4 text-ink-soft"
                        >
                            Maksimal tiga berkas JPG, PNG, atau PDF,
                            masing-masing 5 MB.
                        </p>

                        {form.data.attachments.length > 0 && (
                            <ul className="grid gap-1 text-sm leading-[22px] text-ink-soft">
                                {form.data.attachments.map((file) => (
                                    <li key={`${file.name}-${file.size}`}>
                                        {file.name}
                                    </li>
                                ))}
                            </ul>
                        )}

                        <InputError message={fileError ?? undefined} />
                        <InputError message={form.errors.attachments} />
                        {Object.entries(form.errors)
                            .filter(([key]) => key.startsWith('attachments.'))
                            .map(([key, message]) => (
                                <InputError key={key} message={message} />
                            ))}
                    </div>
                </section>

                <div className="flex flex-col-reverse gap-3 border-t border-hairline pt-5 sm:flex-row sm:justify-end">
                    <Button
                        type="button"
                        variant="secondary"
                        asChild
                        className="h-10 rounded-lg"
                    >
                        <Link href={backHref}>Batal</Link>
                    </Button>
                    <Button
                        type="submit"
                        disabled={form.processing || fileError !== null}
                        className="h-10 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                    >
                        <Send className="size-4" aria-hidden="true" />
                        {form.processing ? 'Mengirim…' : 'Kirim aduan'}
                    </Button>
                </div>
            </form>
        </>
    );
}
