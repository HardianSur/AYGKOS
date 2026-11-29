import { RuleIcon } from '@/components/rule-icon';

export function IconGrid({
    icons,
    selected,
    onSelect,
}: {
    icons: readonly string[];
    selected: string;
    onSelect: (icon: string) => void;
}) {
    return (
        <div
            role="group"
            aria-label="Pilihan ikon aturan"
            className="grid max-h-72 grid-cols-3 gap-2 overflow-y-auto rounded-lg border border-hairline p-2 sm:grid-cols-4 md:grid-cols-5"
        >
            {icons.map((icon) => {
                const isSelected = icon === selected;

                return (
                    <button
                        key={icon}
                        type="button"
                        aria-pressed={isSelected}
                        title={icon}
                        onClick={() => onSelect(icon)}
                        className={
                            isSelected
                                ? 'flex min-h-16 flex-col items-center justify-center gap-1 rounded-lg border border-ember bg-ember-wash px-2 py-2 text-ember-ink focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none'
                                : 'flex min-h-16 flex-col items-center justify-center gap-1 rounded-lg border border-transparent px-2 py-2 text-ink-soft hover:border-hairline hover:bg-canvas focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none'
                        }
                    >
                        <RuleIcon name={icon} className="size-5" />
                        <span className="w-full truncate text-center text-xs leading-4 font-medium">
                            {icon}
                        </span>
                    </button>
                );
            })}
        </div>
    );
}
