import { Head } from '@inertiajs/react';
import { ComplaintDetailView } from '@/components/complaints/complaint-detail';
import { ComplaintPublicShell } from '@/components/complaints/public-shell';
import type { ComplaintDetail } from '@/components/complaints/types';
import { index } from '@/routes/complaints';

export default function CustomerComplaintShow({
    complaint,
}: {
    complaint: ComplaintDetail;
}) {
    return (
        <ComplaintPublicShell>
            <Head title={`Aduan ${complaint.title}`} />
            <ComplaintDetailView complaint={complaint} backHref={index.url()} />
        </ComplaintPublicShell>
    );
}
