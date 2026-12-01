export function DetailReview({
    review,
}: {
    review: {
        reviewer: string | null;
        reviewed_at: string;
        reason: string | null;
    } | null;
}) {
    if (review === null) {
        return null;
    }

    return (
        <section className="rounded-xl border border-hairline bg-surface p-5">
            <h2 className="text-lg leading-6 font-bold text-ink">
                Riwayat tinjauan
            </h2>
            <dl className="mt-4 grid gap-3 text-sm leading-[22px] sm:grid-cols-2">
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">Peninjau</dt>
                    <dd className="font-medium text-ink">
                        {review.reviewer ?? '-'}
                    </dd>
                </div>
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">Waktu tinjauan</dt>
                    <dd className="font-medium text-ink tabular-nums">
                        {review.reviewed_at}
                    </dd>
                </div>
                <div className="space-y-0.5 sm:col-span-2">
                    <dt className="text-ink-soft">Alasan</dt>
                    <dd className="font-medium text-ink">
                        {review.reason !== null && review.reason !== ''
                            ? review.reason
                            : '-'}
                    </dd>
                </div>
            </dl>
        </section>
    );
}
