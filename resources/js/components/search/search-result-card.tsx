import { Link } from '@inertiajs/react';
import { ImageOff, MapPin, MoreHorizontal } from 'lucide-react';
import { FacilityIcon } from '@/components/facility-icon';
import { FavoriteButton } from '@/components/favorite-button';
import type { SearchResult } from '@/components/search/types';
import { home } from '@/routes';

const typeLabels: Record<SearchResult['type'], string> = {
    putra: 'Putra',
    putri: 'Putri',
    campur: 'Campur',
};

const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const MAX_FACILITIES = 4;
const MAX_RULES = 2;

/**
 * Kartu satu kost pada hasil pencarian. Fasilitas dan aturan yang sedang
 * difilter didahulukan agar alasan kost ini muncul langsung terlihat.
 */
export function SearchResultCard({
    kost,
    activeRuleIds,
}: {
    kost: SearchResult;
    activeRuleIds: string[];
}) {
    const isAvailable = kost.available_rooms > 0;
    const facilities = kost.facilities.slice(0, MAX_FACILITIES);
    const extraFacilities = kost.facilities_count - facilities.length;

    const rules = [...kost.rules]
        .sort(
            (a, b) =>
                Number(activeRuleIds.includes(b.id)) -
                Number(activeRuleIds.includes(a.id)),
        )
        .slice(0, MAX_RULES);
    const extraRules = kost.rules_count - rules.length;

    return (
        <div className="relative h-full">
            {/* ponytail: rute detail kost (FR-SRC-08) belum ada; arahkan ke beranda
                sampai halaman detail dibuat, lalu ganti ke `kosts.show`. */}
            <Link
                href={home()}
                aria-label={`${kost.name} di ${kost.city}`}
                className="group block h-full rounded-xl focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
            >
                <article className="flex h-full flex-col overflow-hidden rounded-xl border border-hairline bg-surface transition-colors group-hover:border-ember-ink">
                    <div className="relative overflow-hidden border-b border-hairline bg-surface-raised">
                        {kost.photo_url === null ? (
                            <div className="flex aspect-[16/10] items-center justify-center text-ink-soft">
                                <ImageOff
                                    className="size-8"
                                    aria-hidden="true"
                                />
                            </div>
                        ) : (
                            <img
                                src={kost.photo_url}
                                alt={`Foto ${kost.name} di ${kost.city}`}
                                width={800}
                                height={500}
                                loading="lazy"
                                decoding="async"
                                className="aspect-[16/10] w-full object-cover"
                            />
                        )}

                        {kost.is_new && (
                            <span className="absolute top-3 left-3 inline-flex items-center rounded-full bg-sun px-3 py-1 text-xs leading-4 font-bold text-sun-ink">
                                Baru
                            </span>
                        )}
                    </div>

                    <div className="flex flex-1 flex-col gap-2 p-4">
                        <div className="flex items-start justify-between gap-3">
                            <h3 className="min-w-0 text-xl leading-[26px] font-bold text-ink">
                                {kost.name}
                            </h3>
                            <span className="shrink-0 rounded-full bg-status-inactive-bg px-3 py-1 text-xs leading-4 font-bold text-status-inactive">
                                {typeLabels[kost.type]}
                            </span>
                        </div>

                        <p className="flex items-center gap-1.5 text-sm leading-[22px] text-ink-soft">
                            <MapPin
                                className="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            <span className="truncate">
                                {kost.city}
                                {kost.distance_label === null
                                    ? null
                                    : ` · ${kost.distance_label}`}
                            </span>
                        </p>

                        {facilities.length > 0 && (
                            <ul
                                className="mt-1 flex items-center gap-2"
                                aria-label="Fasilitas"
                            >
                                {facilities.map((facility) => (
                                    <li
                                        key={facility.name}
                                        title={facility.name}
                                        className="grid size-8 shrink-0 place-items-center rounded-md border border-hairline bg-canvas text-ink-soft"
                                    >
                                        <FacilityIcon
                                            name={facility.icon}
                                            className="size-4"
                                        />
                                        <span className="sr-only">
                                            {facility.name}
                                        </span>
                                    </li>
                                ))}

                                {extraFacilities > 0 && (
                                    <li
                                        title={`${extraFacilities} fasilitas lainnya`}
                                        className="grid size-8 shrink-0 place-items-center rounded-md border border-hairline bg-canvas text-ink-soft"
                                    >
                                        <MoreHorizontal
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                        <span className="sr-only">
                                            {extraFacilities} fasilitas lainnya
                                        </span>
                                    </li>
                                )}
                            </ul>
                        )}

                        {rules.length > 0 && (
                            <ul className="flex flex-wrap items-center gap-1.5">
                                {rules.map((rule) => {
                                    const matched = activeRuleIds.includes(
                                        rule.id,
                                    );

                                    return (
                                        <li
                                            key={rule.id}
                                            className={
                                                matched
                                                    ? 'rounded-full border border-ember-ink bg-ember-wash px-2.5 py-1 text-xs leading-4 font-medium text-ember-ink'
                                                    : 'rounded-full border border-hairline bg-canvas px-2.5 py-1 text-xs leading-4 text-ink-soft'
                                            }
                                        >
                                            {rule.name}
                                        </li>
                                    );
                                })}

                                {extraRules > 0 && (
                                    <li className="rounded-full px-1 py-1 text-xs leading-4 text-ink-soft tabular-nums">
                                        +{extraRules} aturan
                                    </li>
                                )}
                            </ul>
                        )}

                        <div className="mt-auto flex flex-wrap items-end justify-between gap-2 border-t border-hairline pt-3">
                            <p className="text-sm leading-[22px] text-ink-soft tabular-nums">
                                Mulai{' '}
                                <span className="text-[22px] leading-7 font-bold text-ink">
                                    {rupiah.format(kost.price_from)}
                                </span>{' '}
                                / bulan
                            </p>

                            <span
                                className={
                                    isAvailable
                                        ? 'rounded-full bg-status-approved-bg px-3 py-1 text-xs leading-4 font-bold text-status-approved tabular-nums'
                                        : 'rounded-full bg-status-inactive-bg px-3 py-1 text-xs leading-4 font-bold text-status-inactive'
                                }
                            >
                                {isAvailable
                                    ? `Tersedia ${kost.available_rooms} kamar`
                                    : 'Kamar penuh'}
                            </span>
                        </div>
                    </div>
                </article>
            </Link>

            <FavoriteButton
                roomTypeId={kost.favorite_room_type_id}
                favoriteId={kost.favorite_id}
                kostName={kost.name}
                className="absolute top-3 right-3 z-10"
            />
        </div>
    );
}
