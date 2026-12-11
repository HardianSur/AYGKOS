import { useEffect, useRef, useState } from 'react';
import type { FocusEvent, KeyboardEvent, ReactNode } from 'react';

export type ChartFocusState = {
    label: string;
    value: string;
    top: number;
} | null;

const chartFocusEvent = 'chart-focus';

/**
 * Keyboard focus for bar segments.
 *
 * Recharts only advances its own tooltip with arrow keys on horizontal charts,
 * so vertical bars use real focus on each segment. Focus changes are delivered
 * to `ChartFocusCanvas` through a DOM event instead of React state owned by the
 * chart, because re-rendering the chart would replace the focused SVG node and
 * drop focus immediately.
 */
export function chartBarProps(label: string, value: string) {
    return {
        'data-chart-bar': true,
        onFocus: (event: FocusEvent<Element>) => {
            const target = event.currentTarget;
            const canvas = focusCanvas(target);

            if (canvas === null) {
                return;
            }

            const barRect = target.getBoundingClientRect();
            const canvasRect = canvas.getBoundingClientRect();
            const top = barRect.top + barRect.height / 2 - canvasRect.top;

            dispatchFocus(canvas, {
                label,
                value,
                top: Math.min(Math.max(top, 32), canvasRect.height - 32),
            });
        },
        onBlur: (event: FocusEvent<Element>) => {
            const canvas = focusCanvas(event.currentTarget);

            if (canvas !== null) {
                dispatchFocus(canvas, null);
            }
        },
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

export function ChartFocusCanvas({
    className,
    children,
}: {
    className: string;
    children: ReactNode;
}) {
    const [focus, setFocus] = useState<ChartFocusState>(null);
    const canvasRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const canvas = canvasRef.current;

        if (canvas === null) {
            return;
        }

        const handleFocus = (event: Event): void => {
            setFocus((event as CustomEvent<ChartFocusState>).detail);
        };

        canvas.addEventListener(chartFocusEvent, handleFocus);

        return () => canvas.removeEventListener(chartFocusEvent, handleFocus);
    }, []);

    return (
        <div ref={canvasRef} className={className} data-chart-canvas>
            {children}
            <ChartFocusTooltip focus={focus} />
        </div>
    );
}

function focusCanvas(target: Element): HTMLElement | null {
    if (!(target instanceof SVGElement)) {
        return null;
    }

    return target.closest<HTMLElement>('[data-chart-canvas]');
}

function dispatchFocus(canvas: HTMLElement, detail: ChartFocusState): void {
    canvas.dispatchEvent(
        new CustomEvent<ChartFocusState>(chartFocusEvent, { detail }),
    );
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
