import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { type FormEvent } from 'react';
import { BasicSection } from '@/components/owner/kost-form/basic-section';
import { DocumentsSection } from '@/components/owner/kost-form/documents-section';
import { EditPhotosSection } from '@/components/owner/kost-form/edit-photos-section';
import { FacilitiesSection } from '@/components/owner/kost-form/facilities-section';
import { RulesSection } from '@/components/owner/kost-form/rules-section';
import {
    formFromKost,
    type EditableKost,
    type Facility,
    type KostEditForm,
    type Rule,
} from '@/components/owner/kost-form/types';
import { Button } from '@/components/ui/button';
import { index, update } from '@/routes/owner/kosts';

export default function OwnerKostEdit({
    kost,
    facilities,
    rules,
}: {
    kost: EditableKost;
    facilities: Facility[];
    rules: Rule[];
}) {
    const form = useForm<KostEditForm>(formFromKost(kost));
    const rejected = kost.status === 'ditolak';

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const endpoint = update.form(kost.id);

        form.submit(endpoint.method, endpoint.action, {
            forceFormData: true,
        });
    }

    return (
        <>
            <Head title="Ubah Kost" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-2">
                    <Link
                        href={index()}
                        className="inline-flex items-center gap-1.5 rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Kembali ke Kost Saya
                    </Link>
                    <h1 className="text-2xl leading-[30px] font-bold text-ink">
                        Ubah kost
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Perbarui data dasar, fasilitas, peraturan, dan foto
                        kost. Alamat serta titik lokasi tidak dapat diubah dari
                        halaman ini. Perubahan langsung berlaku tanpa mengubah
                        status verifikasi.
                    </p>
                </header>

                <form onSubmit={submit} className="space-y-6">
                    <BasicSection form={form} />
                    <FacilitiesSection form={form} facilities={facilities} />
                    <RulesSection form={form} rules={rules} />
                    <EditPhotosSection form={form} photos={kost.photos} />

                    {rejected && (
                        <DocumentsSection
                            form={form}
                            required={false}
                            saved={kost.documents}
                        />
                    )}

                    <div className="flex flex-col-reverse gap-3 border-t border-hairline pt-5 sm:flex-row sm:justify-end">
                        <Button
                            type="button"
                            variant="secondary"
                            asChild
                            className="h-10 rounded-lg"
                        >
                            <Link href={index()}>Batal</Link>
                        </Button>
                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="h-10 rounded-lg bg-ember font-medium text-ink shadow-none hover:bg-ember/90 focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-canvas"
                        >
                            <Save className="size-4" />
                            {form.processing
                                ? 'Menyimpan perubahan…'
                                : 'Simpan perubahan'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

OwnerKostEdit.layout = {
    breadcrumbs: [
        {
            title: 'Kost Saya',
            href: index.url(),
        },
        {
            title: 'Ubah Kost',
            href: index.url(),
        },
    ],
};
