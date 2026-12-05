import { useState } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

export type GalleryPhoto = {
    url: string;
    category: string;
};

const categoryOrder = [
    'bangunan',
    'kamar',
    'kamar_mandi',
    'fasilitas_umum',
] as const;

const categoryLabels: Record<string, string> = {
    bangunan: 'Bangunan',
    kamar: 'Kamar',
    kamar_mandi: 'Kamar mandi',
    fasilitas_umum: 'Fasilitas umum',
};

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none';

/**
 * Galeri lima foto dengan dialog berkelompok. Overlay "Lihat Semua Foto"
 * menempel pada foto terakhir yang tampil, juga ketika fotonya kurang dari lima.
 */
export function DetailGallery({
    photos,
    name,
    overlayIndex,
}: {
    photos: GalleryPhoto[];
    name: string;
    overlayIndex: number;
}) {
    const [open, setOpen] = useState(false);

    if (photos.length === 0) {
        return (
            <div className="flex aspect-[16/9] items-center justify-center rounded-xl border border-hairline bg-surface-raised text-sm text-ink-soft">
                Foto belum tersedia
            </div>
        );
    }

    const gridPhotos = photos.slice(0, 5);

    return (
        <section
            aria-label={`Galeri foto ${name}`}
            className="flex flex-col gap-3"
        >
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:h-[420px] lg:grid-rows-2">
                {gridPhotos.map((photo, index) => {
                    const isFirst = index === 0;
                    const showOverlay = index === overlayIndex;

                    return (
                        <div
                            key={`${photo.url}-${index}`}
                            className={cn(
                                'relative overflow-hidden rounded-lg border border-hairline bg-surface-raised',
                                isFirst && 'col-span-2 row-span-2',
                            )}
                        >
                            <img
                                src={photo.url}
                                alt={`${name} foto ${index + 1}`}
                                width={isFirst ? 1200 : 600}
                                height={isFirst ? 800 : 400}
                                loading={index === 0 ? undefined : 'lazy'}
                                decoding="async"
                                className="size-full object-cover"
                            />

                            {showOverlay && (
                                <button
                                    type="button"
                                    onClick={() => setOpen(true)}
                                    className={cn(
                                        'absolute inset-0 flex flex-col items-center justify-center gap-1 bg-scrim text-sm font-bold text-white transition-colors hover:bg-scrim/90',
                                        focusRing,
                                    )}
                                >
                                    <span>Lihat Semua Foto</span>
                                    <span className="text-xs font-medium tabular-nums">
                                        {photos.length} foto
                                    </span>
                                </button>
                            )}
                        </div>
                    );
                })}
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent
                    overlayClassName="bg-scrim"
                    className="flex max-h-[88vh] w-full flex-col gap-3 overflow-hidden rounded-xl border-hairline bg-surface p-0 text-ink sm:max-w-3xl"
                >
                    <div className="border-b border-hairline py-4 pr-14 pl-5">
                        <DialogTitle className="text-lg leading-6 font-bold">
                            Galeri foto {name}
                        </DialogTitle>
                        <DialogDescription className="text-sm leading-[22px] text-ink-soft">
                            Seluruh foto halaman ini, dikelompokkan per
                            kategori.
                        </DialogDescription>
                    </div>

                    <div className="flex flex-col gap-6 overflow-y-auto px-5 pt-1 pb-6">
                        {categoryOrder.map((category) => {
                            const items = photos.filter(
                                (photo) => photo.category === category,
                            );

                            if (items.length === 0) {
                                return null;
                            }

                            return (
                                <section
                                    key={category}
                                    aria-label={
                                        categoryLabels[category] ?? category
                                    }
                                    className="flex flex-col gap-3"
                                >
                                    <h3 className="text-sm leading-5 font-bold text-ink">
                                        {categoryLabels[category] ?? category}
                                    </h3>
                                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                        {items.map((photo, index) => (
                                            <img
                                                key={`${photo.url}-${index}`}
                                                src={photo.url}
                                                alt={`${name} ${categoryLabels[category] ?? category} ${index + 1}`}
                                                loading="lazy"
                                                decoding="async"
                                                className="aspect-[4/3] w-full rounded-lg border border-hairline object-cover"
                                            />
                                        ))}
                                    </div>
                                </section>
                            );
                        })}
                    </div>
                </DialogContent>
            </Dialog>
        </section>
    );
}
