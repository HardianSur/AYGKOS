import type { ReactNode } from 'react';
import { FacilityIcon } from '@/components/facility-icon';
import { cn } from '@/lib/utils';

export type FilterChip = {
    id: string;
    label: string;
    icon?: string | null;
    selected: boolean;
    disabled?: boolean;
    onToggle: () => void;
};

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

/**
 * Satu grup filter berbentuk chip yang dapat ditekan. Grup kosong tidak
 * ditampilkan agar panel tidak menyisakan judul tanpa pilihan.
 */
export function SearchFilterChips({
    title,
    chips,
    action,
}: {
    title: string;
    chips: FilterChip[];
    action?: ReactNode;
}) {
    if (chips.length === 0) {
        return null;
    }

    return (
        <fieldset className="flex flex-col gap-2">
            <div className="flex items-center justify-between gap-2">
                <legend className="text-sm leading-5 font-bold text-ink">
                    {title}
                </legend>
                {action}
            </div>

            <div className="flex flex-wrap gap-2">
                {chips.map((chip) => (
                    <button
                        key={chip.id}
                        type="button"
                        aria-pressed={chip.selected}
                        onClick={chip.onToggle}
                        className={cn(
                            'inline-flex h-9 items-center gap-1.5 rounded-full border px-3 text-sm font-medium transition-colors',
                            chip.selected
                                ? 'border-ember-ink bg-ember-wash text-ember-ink'
                                : 'border-hairline bg-surface text-ink-soft hover:border-ember-ink hover:text-ember-ink',
                            focusRing,
                        )}
                    >
                        {chip.icon && (
                            <FacilityIcon
                                name={chip.icon}
                                className="size-4 shrink-0"
                            />
                        )}
                        {chip.label}
                    </button>
                ))}
            </div>
        </fieldset>
    );
}
