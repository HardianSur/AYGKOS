import { Link } from '@inertiajs/react';
import { ImageOff, MapPin } from 'lucide-react';
import { FacilityIcon } from '@/components/facility-icon';
import { FavoriteButton } from '@/components/favorite-button';
import { show } from '@/routes/kosts/rooms';

export type LandingKostFacility = {
    name: string;
    icon: string;
};

export type LandingKost = {
    id: string;
    name: string;
    city: string;
    type: 'putra' | 'putri' | 'campur';
    photo_url: string | null;
    price_from: number;
    available_rooms: number;
    is_new: boolean;
    favorite_room_type_id: string | null;
    favorite_id: string | null;
    facilities: LandingKostFacility[];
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
    const isAvailable = kost.available_rooms > 0;

    const detailUrl =
        kost.favorite_room_type_id === null
            ? null
            : show({
                  kost: kost.id,
                  roomType: kost.favorite_room_type_id,
              }).url;

    const content = (
        <article className="flex h-full flex-col overflow-hidden rounded-xl border border-hairline bg-surface transition-colors group-hover:border-ember-ink">
            <div className="relative border-b border-hairline">
                {kost.photo_url === null ? (
                    <div className="flex aspect-[4/3] items-center justify-center bg-surface-raised text-ink-soft">
                        <ImageOff className="size-8" aria-hidden="true" />
                    </div>
                ) : (
                    <img
                        src={kost.photo_url}
                        alt={`Foto ${kost.name} di ${kost.city}`}
                        width={800}
                        height={600}
                        loading="lazy"
                        decoding="async"
                        className="aspect-[4/3] w-full object-cover"
                    />
                )}

                {kost.is_new && (
                    <span className="absolute top-2 left-2 inline-flex items-center rounded-full bg-sun px-3 py-1 text-xs leading-4 font-bold text-sun-ink">
                        Baru
                    </span>
                )}
            </div>

            <div className="flex flex-1 flex-col gap-2 p-4">
                <h3 className="text-xl leading-[26px] font-bold text-ink">
                    {kost.name}
                </h3>

                <p className="flex items-center gap-1.5 text-sm leading-[22px] text-ink-soft">
                    <MapPin className="size-4 shrink-0" aria-hidden="true" />
                    {kost.city}
                </p>

                <span className="inline-flex w-fit items-center rounded-full border border-hairline px-3 py-1 text-xs leading-4 font-bold text-ink-soft">
                    {typeLabels[kost.type]}
                </span>

                {kost.facilities.length > 0 && (
                    <ul
                        className="mt-1 flex items-center gap-2"
                        aria-label="Fasilitas"
                    >
                        {kost.facilities.map((facility) => (
                            <li
                                key={facility.name}
                                title={facility.name}
                                className="grid size-7 shrink-0 place-items-center rounded-md border border-hairline bg-canvas text-ink-soft"
                            >
                                <FacilityIcon
                                    name={facility.icon}
                                    className="size-4"
                                />
                                <span className="sr-only">{facility.name}</span>
                            </li>
                        ))}
                    </ul>
                )}

                <p className="mt-1 text-sm leading-[22px] text-ink-soft">
                    Mulai{' '}
                    <span className="text-[22px] leading-7 font-bold text-ink tabular-nums">
                        {rupiah.format(kost.price_from)}
                    </span>{' '}
                    / bulan
                </p>

                <span
                    className={
                        isAvailable
                            ? 'mt-auto inline-flex w-fit items-center rounded-full bg-status-approved-bg px-3 py-1 text-xs leading-4 font-bold text-status-approved tabular-nums'
                            : 'mt-auto inline-flex w-fit items-center rounded-full bg-status-inactive-bg px-3 py-1 text-xs leading-4 font-bold text-status-inactive'
                    }
                >
                    {isAvailable
                        ? `Tersedia ${kost.available_rooms} kamar`
                        : 'Kamar penuh'}
                </span>
            </div>
        </article>
    );

    return (
        <div className="relative h-full">
            {detailUrl === null ? (
                content
            ) : (
                <Link
                    href={detailUrl}
                    aria-label={`${kost.name} di ${kost.city}`}
                    className="group block h-full rounded-xl focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                >
                    {content}
                </Link>
            )}

            <FavoriteButton
                roomTypeId={kost.favorite_room_type_id}
                favoriteId={kost.favorite_id}
                kostName={kost.name}
                className="absolute top-2 right-2 z-10"
            />
        </div>
    );
}
