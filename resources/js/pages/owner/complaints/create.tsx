import { Head } from '@inertiajs/react';
import {
    ComplaintForm,
    type LockedComplaintContext,
} from '@/components/complaints/complaint-form';
import type { CategoryOption } from '@/components/complaints/types';
import { create, index } from '@/routes/complaints';

export default function OwnerComplaintCreate({
    categories,
    locked,
}: {
    categories: CategoryOption[];
    locked: LockedComplaintContext | null;
}) {
    return (
        <>
            <Head title="Ajukan Aduan" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <ComplaintForm
                    categories={categories}
                    backHref={index.url()}
                    locked={locked}
                />
            </div>
        </>
    );
}

OwnerComplaintCreate.layout = {
    breadcrumbs: [
        {
            title: 'Aduan Saya',
            href: index.url(),
        },
        {
            title: 'Ajukan Aduan',
            href: create.url(),
        },
    ],
};
