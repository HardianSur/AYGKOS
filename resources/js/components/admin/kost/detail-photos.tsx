export function DetailPhotos({
    photos,
    name,
}: {
    photos: { id: string; url: string }[];
    name: string;
}) {
    return (
        <section className="rounded-xl border border-hairline bg-surface p-5">
            <h2 className="text-lg leading-6 font-bold text-ink">
                Foto bangunan
            </h2>
            {photos.length === 0 ? (
                <p className="mt-2 text-sm leading-[22px] text-ink-soft">
                    Pemilik kost tidak mengunggah foto bangunan.
                </p>
            ) : (
                <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {photos.map((photo) => (
                        <li
                            key={photo.id}
                            className="overflow-hidden rounded-lg border border-hairline"
                        >
                            <img
                                src={photo.url}
                                alt={`Foto bangunan ${name}`}
                                loading="lazy"
                                className="aspect-video w-full object-cover"
                            />
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
