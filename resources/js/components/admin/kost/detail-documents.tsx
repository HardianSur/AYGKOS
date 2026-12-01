const labels: Record<string, string> = {
    domisili_usaha: 'Domisili usaha',
    izin_lingkungan: 'Izin lingkungan',
    izin_kelurahan: 'Izin kelurahan',
    nib: 'NIB',
    surat_pernyataan: 'Surat pernyataan',
};

const linkClass =
    'rounded-sm font-bold text-ember-ink hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none';

export function DetailDocuments({
    documents,
}: {
    documents: {
        type: string;
        required: boolean;
        uploaded: boolean;
        url: string | null;
    }[];
}) {
    return (
        <section className="rounded-xl border border-hairline bg-surface p-5">
            <h2 className="text-lg leading-6 font-bold text-ink">
                Dokumen izin
            </h2>
            <p className="mt-1 text-sm leading-[22px] text-ink-soft">
                Tautan berlaku 10 menit. Muat ulang halaman bila kedaluwarsa.
            </p>

            <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                {documents.map((document) => {
                    const missingRequired =
                        document.required && !document.uploaded;

                    return (
                        <li
                            key={document.type}
                            className="rounded-lg border border-hairline bg-canvas px-4 py-3"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="font-bold text-ink">
                                    {labels[document.type] ?? document.type}
                                </span>
                                {document.required && (
                                    <span className="inline-flex rounded-full bg-ember-wash px-2.5 py-0.5 text-xs leading-4 font-bold text-ember-ink">
                                        Wajib
                                    </span>
                                )}
                            </div>
                            <p className="mt-1 text-sm leading-[22px] text-ink-soft">
                                {document.uploaded
                                    ? 'Sudah diunggah'
                                    : missingRequired
                                      ? 'Belum diunggah, kekurangan wajib'
                                      : 'Belum diunggah'}
                            </p>
                            {document.url !== null && (
                                <a
                                    href={document.url}
                                    className={`mt-1 inline-block text-sm leading-[22px] ${linkClass}`}
                                >
                                    Buka dokumen
                                </a>
                            )}
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
