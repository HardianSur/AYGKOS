import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { RoomTypeForm } from '@/components/owner/room-type-form/room-type-form';
import type {
    Facility,
    Rule,
    Specification,
} from '@/components/owner/room-type-form/types';
import { index as kostIndex } from '@/routes/owner/kosts';
import { index as typeIndex } from '@/routes/owner/kosts/types';

export default function OwnerRoomTypeCreate({
    kost,
    facilities,
    rules,
    specifications,
}: {
    kost: { id: string; name: string };
    facilities: Facility[];
    rules: Rule[];
    specifications: Specification[];
}) {
    return (
        <>
            <Head title="Tambah Tipe Kamar" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-2">
                    <Link
                        href={typeIndex.url(kost.id)}
                        className="inline-flex items-center gap-1.5 rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Kembali ke tipe kamar
                    </Link>
                    <h1 className="text-2xl leading-[30px] font-bold text-ink">
                        Tambah tipe kamar
                    </h1>
                    <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                        Tipe kamar pada {kost.name} disimpan berstatus nonaktif.
                        Aktifkan setelah data dan fotonya diperiksa.
                    </p>
                </header>

                <RoomTypeForm
                    kostId={kost.id}
                    facilities={facilities}
                    rules={rules}
                    specifications={specifications}
                />
            </div>
        </>
    );
}

OwnerRoomTypeCreate.layout = {
    breadcrumbs: [{ title: 'Kost Saya', href: kostIndex.url() }],
};
