import { useState } from 'react';
import type { FocusEvent, KeyboardEvent } from 'react';

export type ChartFocusState = {
    label: string;
    value: string;
    top: number;
} | null;

/**
 * Keyboard focus for bar segments.
 *
 * Recharts only advances its own tooltip with arrow keys on horizontal charts,
 * so vertical bars use real focus on each segment. The focused segment drives
 * the visual tooltip while its accessible name already carries label and value.
 */
export function useChartFocus() {
    const [focus, setFocus] = useState<ChartFocusState>(null);

    function barProps(label: string, value: string) {
        return {
            'data-chart-bar': true,
            onFocus: (event: FocusEvent<Element>) => {
                const target = event.currentTarget;

                if (!(target instanceof SVGElement)) {
                    return;
                }

                const canvas = target.closest('[data-chart-canvas]');

                if (canvas === null) {
                    return;
                }

                const barRect = target.getBoundingClientRect();
                const canvasRect = canvas.getBoundingClientRect();
                const top = barRect.top + barRect.height / 2 - canvasRect.top;

                setFocus({
                    label,
                    value,
                    top: Math.min(Math.max(top, 32), canvasRect.height - 32),
                });
            },
            onBlur: () => setFocus(null),
            onKeyDown: (event: KeyboardEvent<Element>) => {
                const direction =
                    event.key === 'ArrowRight' || event.key === 'ArrowDown'
                        ? 1
                        : event.key === 'ArrowLeft' || event.key === 'ArrowUp'
                          ? -1
                          : 0;

                if (direction === 0) {
                    return;
                }

                const target = event.currentTarget;

                if (!(target instanceof SVGElement)) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();

                const bars = Array.from(
                    target.ownerSVGElement?.querySelectorAll<SVGElement>(
                        '[data-chart-bar]',
                    ) ?? [],
                );
                const index = bars.indexOf(target);

                bars[index + direction]?.focus();
            },
        };
    }

    return { focus, barProps };
}

export function ChartFocusTooltip({ focus }: { focus: ChartFocusState }) {
    if (focus === null) {
        return null;
    }

    return (
        <div
            aria-hidden="true"
            className="pointer-events-none absolute right-2 z-10 w-max max-w-56 -translate-y-1/2 rounded-lg border border-hairline bg-surface-raised px-3 py-2 text-sm leading-[1.4] text-ink shadow-sm"
            style={{ top: focus.top }}
        >
            <p className="font-bold">{focus.label}</p>
            <p className="text-ink-soft">{focus.value}</p>
        </div>
    );
}
