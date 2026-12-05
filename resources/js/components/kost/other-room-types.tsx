import { Link } from '@inertiajs/react';
import { ImageOff, MapPin } from 'lucide-react';
import { FavoriteButton } from '@/components/favorite-button';
import { show } from '@/routes/kosts/rooms';

export type OtherRoomType = {
    id: string;
    name: string;
    price_per_month: number;
    available_rooms: number;
    photo_url: string | null;
    favorite_id: string | null;
};

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none';

/**
 * Tipe kamar aktif lain pada kost yang sama. Section disembunyikan bila tidak
 * ada tipe lain.
 */
export function OtherRoomTypes({
    kostId,
    kostName,
    roomTypes,
    loginRedirect,
}: {
    kostId: string;
    kostName: string;
    roomTypes: OtherRoomType[];
    loginRedirect: string;
}) {
    if (roomTypes.length === 0) {
        return null;
    }

    return (
        <section
            aria-labelledby="judul-tipe-lain"
            className="flex flex-col gap-6 border-t border-hairline pt-8 lg:pt-12"
        >
            <h2
                id="judul-tipe-lain"
                className="text-lg leading-6 font-bold text-ink"
            >
                Tipe kamar lain di {kostName}
            </h2>

            <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {roomTypes.map((roomType) => (
                    <li key={roomType.id} className="relative">
                        <Link
                            href={
                                show({
                                    kost: kostId,
                                    roomType: roomType.id,
                                }).url
                            }
                            className={`group flex h-full flex-col overflow-hidden rounded-xl border border-hairline bg-surface transition-colors hover:border-ember-ink ${focusRing}`}
                        >
                            <div className="relative border-b border-hairline bg-surface-raised">
                                {roomType.photo_url === null ? (
                                    <div className="flex aspect-[16/10] items-center justify-center text-ink-soft">
                                        <ImageOff
                                            className="size-8"
                                            aria-hidden="true"
                                        />
                                    </div>
                                ) : (
                                    <img
                                        src={roomType.photo_url}
                                        alt={`Foto ${roomType.name} di ${kostName}`}
                                        width={800}
                                        height={500}
                                        loading="lazy"
                                        decoding="async"
                                        className="aspect-[16/10] w-full object-cover"
                                    />
                                )}
                            </div>

                            <div className="flex flex-1 flex-col gap-2 p-4">
                                <h3 className="text-xl leading-[26px] font-bold text-ink">
                                    {roomType.name}
                                </h3>

                                <p className="flex items-center gap-1.5 text-sm leading-[22px] text-ink-soft">
                                    <MapPin
                                        className="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    {kostName}
                                </p>

                                <div className="mt-auto flex flex-wrap items-end justify-between gap-2 border-t border-hairline pt-3">
                                    <p className="text-sm leading-[22px] text-ink-soft tabular-nums">
                                        <span className="text-[22px] leading-7 font-bold text-ink">
                                            {rupiah.format(
                                                roomType.price_per_month,
                                            )}
                                        </span>{' '}
                                        / bulan
                                    </p>

                                    <span
                                        className={
                                            roomType.available_rooms > 0
                                                ? 'rounded-full bg-status-approved-bg px-3 py-1 text-xs leading-4 font-bold text-status-approved tabular-nums'
                                                : 'rounded-full bg-status-inactive-bg px-3 py-1 text-xs leading-4 font-bold text-status-inactive'
                                        }
                                    >
                                        {roomType.available_rooms > 0
                                            ? `Tersedia ${roomType.available_rooms} kamar`
                                            : 'Kamar penuh'}
                                    </span>
                                </div>
                            </div>
                        </Link>

                        <FavoriteButton
                            roomTypeId={roomType.id}
                            favoriteId={roomType.favorite_id}
                            kostName={`${roomType.name} di ${kostName}`}
                            loginRedirect={loginRedirect}
                            className="absolute top-2 right-2 z-10"
                        />
                    </li>
                ))}
            </ul>
        </section>
    );
}
