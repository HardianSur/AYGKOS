import { Head } from '@inertiajs/react';
import { ComplaintHistory } from '@/components/complaints/complaint-history';
import { ComplaintPublicShell } from '@/components/complaints/public-shell';
import type { ComplaintSummary } from '@/components/complaints/types';
import { create, show } from '@/routes/complaints';
import type { Paginated } from '@/types/pagination';

export default function CustomerComplaintIndex({
    complaints,
}: {
    complaints: Paginated<ComplaintSummary>;
}) {
    return (
        <ComplaintPublicShell>
            <Head title="Aduan Saya" />
            <ComplaintHistory
                complaints={complaints}
                createHref={create.url()}
                detailHref={(id) => show.url(id)}
            />
        </ComplaintPublicShell>
    );
}
