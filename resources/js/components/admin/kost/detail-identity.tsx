const typeLabels: Record<string, string> = {
    putra: 'Putra',
    putri: 'Putri',
    campur: 'Campur',
};

export function DetailIdentity({
    kost,
}: {
    kost: {
        name: string;
        type: string;
        city: string;
        address: string;
        description: string | null;
        submitted_at: string | null;
    };
}) {
    return (
        <section className="rounded-xl border border-hairline bg-surface p-5">
            <h2 className="text-lg leading-6 font-bold text-ink">
                Identitas kost
            </h2>
            <dl className="mt-4 grid gap-x-6 gap-y-3 text-sm leading-[22px] sm:grid-cols-2">
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">Nama kost</dt>
                    <dd className="font-medium text-ink">{kost.name}</dd>
                </div>
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">Tipe kost</dt>
                    <dd className="font-medium text-ink">
                        Kost {typeLabels[kost.type] ?? kost.type}
                    </dd>
                </div>
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">Kota</dt>
                    <dd className="font-medium text-ink">{kost.city}</dd>
                </div>
                <div className="space-y-0.5">
                    <dt className="text-ink-soft">Diajukan</dt>
                    <dd className="font-medium text-ink tabular-nums">
                        {kost.submitted_at ?? '-'}
                    </dd>
                </div>
                <div className="space-y-0.5 sm:col-span-2">
                    <dt className="text-ink-soft">Alamat lengkap</dt>
                    <dd className="font-medium text-ink">{kost.address}</dd>
                </div>
                {kost.description !== null && kost.description !== '' && (
                    <div className="space-y-0.5 sm:col-span-2">
                        <dt className="text-ink-soft">Deskripsi</dt>
                        <dd className="font-medium text-ink">
                            {kost.description}
                        </dd>
                    </div>
                )}
            </dl>
        </section>
    );
}
