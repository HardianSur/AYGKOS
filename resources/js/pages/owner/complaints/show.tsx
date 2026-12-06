import { Head } from '@inertiajs/react';
import { ComplaintDetailView } from '@/components/complaints/complaint-detail';
import type { ComplaintDetail } from '@/components/complaints/types';
import { index } from '@/routes/complaints';

export default function OwnerComplaintShow({
    complaint,
}: {
    complaint: ComplaintDetail;
}) {
    return (
        <>
            <Head title={`Aduan ${complaint.title}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <ComplaintDetailView
                    complaint={complaint}
                    backHref={index.url()}
                />
            </div>
        </>
    );
}

OwnerComplaintShow.layout = {
    breadcrumbs: [
        {
            title: 'Aduan Saya',
            href: index.url(),
        },
    ],
};
