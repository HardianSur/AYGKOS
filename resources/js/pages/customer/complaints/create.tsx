import { Head } from '@inertiajs/react';
import { ComplaintForm } from '@/components/complaints/complaint-form';
import { ComplaintPublicShell } from '@/components/complaints/public-shell';
import type { CategoryOption } from '@/components/complaints/types';
import { index } from '@/routes/complaints';

export default function CustomerComplaintCreate({
    categories,
}: {
    categories: CategoryOption[];
}) {
    return (
        <ComplaintPublicShell>
            <Head title="Ajukan Aduan" />
            <ComplaintForm categories={categories} backHref={index.url()} />
        </ComplaintPublicShell>
    );
}
