import { MapPin, Search } from 'lucide-react';
import { cn } from '@/lib/utils';

const kostTypes = ['Putra', 'Putri', 'Campur'] as const;

export function LandingSearchPanel() {
    return (
        <div
            role="group"
            aria-label="Pencarian kost"
            className="flex flex-col gap-3 rounded-xl border border-hairline bg-surface p-4"
        >
            <div className="flex flex-col gap-1.5">
                <label
                    htmlFor="lokasi-kost"
                    className="text-sm leading-5 font-medium text-ink"
                >
                    Lokasi atau kampus
                </label>
                <div className="relative">
                    <MapPin
                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-soft"
                        aria-hidden="true"
                    />
                    <input
                        id="lokasi-kost"
                        type="text"
                        disabled
                        placeholder="Contoh: Jatinangor"
                        aria-describedby="pencarian-segera"
                        className={cn(
                            'h-11 w-full rounded-md border border-field bg-canvas pr-3 pl-9 text-base text-ink placeholder:text-ink-soft md:text-sm',
                            'disabled:cursor-not-allowed disabled:text-ink-soft',
                        )}
                    />
                </div>
            </div>

            <div className="flex flex-col gap-1.5">
                <span className="text-sm leading-5 font-medium text-ink">
                    Tipe kost
                </span>
                <div
                    role="group"
                    aria-label="Tipe kost"
                    className="flex flex-wrap gap-2"
                >
                    {kostTypes.map((type) => {
                        const selected = type === 'Putri';

                        return (
                            <button
                                key={type}
                                type="button"
                                disabled
                                aria-pressed={selected}
                                className={cn(
                                    'inline-flex h-11 items-center rounded-full border border-hairline px-4 text-sm font-medium disabled:cursor-not-allowed',
                                    selected
                                        ? 'bg-canvas text-ink'
                                        : 'bg-surface text-ink-soft',
                                )}
                            >
                                {type}
                            </button>
                        );
                    })}
                </div>
            </div>

            <button
                type="button"
                disabled
                aria-describedby="pencarian-segera"
                className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-ember text-sm font-medium text-ink disabled:cursor-not-allowed disabled:opacity-60 dark:text-canvas"
            >
                <Search className="size-4" aria-hidden="true" />
                Cari Kost
            </button>

            <p
                id="pencarian-segera"
                className="text-sm leading-[22px] text-ink-soft"
            >
                Pencarian kost segera hadir.
            </p>
        </div>
    );
}
