import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { DetailActions } from '@/components/admin/kost/detail-actions';
import { KostDeletionRequest } from '@/components/admin/kost/kost-deletion-request';
import { DetailDocuments } from '@/components/admin/kost/detail-documents';
import { DetailFacilities } from '@/components/admin/kost/detail-facilities';
import { DetailIdentity } from '@/components/admin/kost/detail-identity';
import { DetailLocation } from '@/components/admin/kost/detail-location';
import { DetailOwner } from '@/components/admin/kost/detail-owner';
import { DetailPhotos } from '@/components/admin/kost/detail-photos';
import { DetailReview } from '@/components/admin/kost/detail-review';
import { StatusBadge } from '@/components/admin/kost/status-badge';
import { index } from '@/routes/admin/kosts';

type KostDetail = {
    id: string;
    name: string;
    type: string;
    city: string;
    address: string;
    description: string | null;
    status: string;
    status_reason: string | null;
    deletion_requested_at: string | null;
    deletion_request_id: string | null;
    deletion_reason: string | null;
    deletion_rejection_reason: string | null;
    submitted_at: string | null;
    latitude: number | null;
    longitude: number | null;
    owner: {
        name: string | null;
        email: string | null;
        whatsapp_number: string | null;
    };
    photos: { id: string; url: string }[];
    facilities: { id: string; name: string; icon: string }[];
    rules: { id: string; name: string }[];
    documents: {
        type: string;
        required: boolean;
        uploaded: boolean;
        url: string | null;
    }[];
    review: {
        reviewer: string | null;
        reviewed_at: string;
        reason: string | null;
    } | null;
};

export default function AdminKostShow({
    kost,
    geoapifyKey,
}: {
    kost: KostDetail;
    geoapifyKey: string | null;
}) {
    return (
        <>
            <Head title={`Detail Kost ${kost.name}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="space-y-2">
                    <Link
                        href={index.url()}
                        className="inline-flex items-center gap-1.5 rounded-sm text-sm leading-[22px] font-medium text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                    >
                        <ArrowLeft className="size-4" aria-hidden="true" />
                        Kembali ke Verifikasi Kost
                    </Link>
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
                            {kost.name}
                        </h1>
                        <StatusBadge status={kost.status} />
                    </div>
                    <p className="text-sm leading-[22px] text-ink-soft">
                        Diajukan {kost.submitted_at ?? '-'} oleh{' '}
                        {kost.owner.name ?? 'Pemilik tidak diketahui'}.
                    </p>
                </header>

                <DetailActions kost={kost} />

                {kost.deletion_requested_at !== null &&
                    kost.deletion_request_id !== null && (
                        <KostDeletionRequest
                            kost={{
                                id: kost.id,
                                name: kost.name,
                                requestedAt: kost.deletion_requested_at,
                                requestId: kost.deletion_request_id,
                                reason: kost.deletion_reason,
                            }}
                        />
                    )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <DetailIdentity kost={kost} />
                    <DetailOwner owner={kost.owner} />
                    <DetailLocation
                        latitude={kost.latitude}
                        longitude={kost.longitude}
                        geoapifyKey={geoapifyKey}
                    />
                    <DetailFacilities
                        facilities={kost.facilities}
                        rules={kost.rules}
                    />
                    <div className="lg:col-span-2">
                        <DetailPhotos photos={kost.photos} name={kost.name} />
                    </div>
                    <div className="lg:col-span-2">
                        <DetailDocuments documents={kost.documents} />
                    </div>
                    <div className="lg:col-span-2">
                        <DetailReview review={kost.review} />
                    </div>
                </div>
            </div>
        </>
    );
}

AdminKostShow.layout = {
    breadcrumbs: [
        {
            title: 'Verifikasi Kost',
            href: index.url(),
        },
    ],
};
