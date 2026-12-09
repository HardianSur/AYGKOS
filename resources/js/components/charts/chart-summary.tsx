export type ChartSummaryItem = {
    label: string;
    value: number;
};

/**
 * Text alternative for a chart. Recharts renders axis labels as separate
 * SVG nodes, so screen readers get a stable list of names and counts here.
 */
export function ChartSummary({
    label,
    items,
}: {
    label: string;
    items: ChartSummaryItem[];
}) {
    return (
        <dl className="sr-only" aria-label={label}>
            {items.map((item) => (
                <div key={item.label}>
                    <dt>{item.label}</dt>
                    <dd>{item.value}</dd>
                </div>
            ))}
        </dl>
    );
}
