import { Head } from '@inertiajs/react';
import { ComplaintHistory } from '@/components/complaints/complaint-history';
import type { ComplaintSummary } from '@/components/complaints/types';
import { create, index, show } from '@/routes/complaints';
import type { Paginated } from '@/types/pagination';

export default function OwnerComplaintIndex({
    complaints,
}: {
    complaints: Paginated<ComplaintSummary>;
}) {
    return (
        <>
            <Head title="Aduan Saya" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <ComplaintHistory
                    complaints={complaints}
                    createHref={create.url()}
                    detailHref={(id) => show.url(id)}
                />
            </div>
        </>
    );
}

OwnerComplaintIndex.layout = {
    breadcrumbs: [
        {
            title: 'Aduan Saya',
            href: index.url(),
        },
    ],
};
