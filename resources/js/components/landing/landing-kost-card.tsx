import { ImageOff, MapPin } from 'lucide-react';

export type LandingKost = {
    id: string;
    name: string;
    city: string;
    type: 'putra' | 'putri' | 'campur';
    photo_url: string | null;
    price_from: number;
    available_rooms: number;
};

const typeLabels: Record<LandingKost['type'], string> = {
    putra: 'Putra',
    putri: 'Putri',
    campur: 'Campur',
};

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export function LandingKostCard({ kost }: { kost: LandingKost }) {
    return (
        <article className="flex h-full flex-col overflow-hidden rounded-lg border border-hairline bg-surface">
            {kost.photo_url === null ? (
                <div className="flex aspect-video items-center justify-center bg-surface-raised text-ink-soft">
                    <ImageOff className="size-8" aria-hidden="true" />
                </div>
            ) : (
                <img
                    src={kost.photo_url}
                    alt={`Foto ${kost.name} di ${kost.city}`}
                    width={800}
                    height={450}
                    loading="lazy"
                    className="aspect-video w-full object-cover"
                />
            )}

            <div className="flex flex-1 flex-col gap-2 p-4">
                <span className="inline-flex w-fit items-center rounded-full border border-hairline px-2.5 py-0.5 text-xs leading-4 font-bold text-ink-soft">
                    Kost {typeLabels[kost.type]}
                </span>
                <h3 className="text-lg leading-6 font-bold text-ink">
                    {kost.name}
                </h3>
                <p className="flex items-center gap-1.5 text-sm leading-[22px] text-ink-soft">
                    <MapPin className="size-4 shrink-0" aria-hidden="true" />
                    {kost.city}
                </p>

                <div className="mt-auto flex flex-wrap items-end justify-between gap-2 border-t border-hairline pt-3">
                    <p className="flex flex-col">
                        <span className="text-xs leading-4 text-ink-soft">
                            Mulai dari
                        </span>
                        <span className="text-[22px] leading-[28px] font-bold text-ink tabular-nums">
                            {rupiah.format(kost.price_from)}
                        </span>
                    </p>
                    <p className="text-xs leading-4 text-ink-soft">
                        <span className="tabular-nums">
                            {kost.available_rooms}
                        </span>{' '}
                        kamar tersedia
                    </p>
                </div>
            </div>
        </article>
    );
}
