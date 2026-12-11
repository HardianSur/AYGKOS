import { Head } from '@inertiajs/react';
import {
    ComplaintForm,
    type LockedComplaintContext,
} from '@/components/complaints/complaint-form';
import { ComplaintPublicShell } from '@/components/complaints/public-shell';
import type { CategoryOption } from '@/components/complaints/types';
import { index } from '@/routes/complaints';

export default function CustomerComplaintCreate({
    categories,
    locked,
}: {
    categories: CategoryOption[];
    locked: LockedComplaintContext | null;
}) {
    return (
        <ComplaintPublicShell>
            <Head title="Ajukan Aduan" />
            <ComplaintForm
                categories={categories}
                backHref={index.url()}
                locked={locked}
            />
        </ComplaintPublicShell>
    );
}
