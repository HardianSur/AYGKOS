export function DetailOwner({
    owner,
}: {
    owner: {
        name: string | null;
        email: string | null;
        whatsapp_number: string | null;
    };
}) {
    return (
        <section className="rounded-xl border border-hairline bg-surface p-5">
            <h2 className="text-lg leading-6 font-bold text-ink">
                Pemilik kost
            </h2>
            <dl className="mt-4 grid gap-3 text-sm leading-[22px]">
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">Nama</dt>
                    <dd className="font-medium text-ink">
                        {owner.name ?? '-'}
                    </dd>
                </div>
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">Email</dt>
                    <dd className="font-medium break-all text-ink">
                        {owner.email !== null && owner.email !== '' ? (
                            <a
                                href={`mailto:${owner.email}`}
                                className="rounded-sm text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                            >
                                {owner.email}
                            </a>
                        ) : (
                            '-'
                        )}
                    </dd>
                </div>
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">WhatsApp</dt>
                    <dd className="font-medium text-ink tabular-nums">
                        {owner.whatsapp_number ?? '-'}
                    </dd>
                </div>
            </dl>
        </section>
    );
}
