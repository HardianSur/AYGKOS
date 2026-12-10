import type { ReactNode } from 'react';

type ChartCardProps = {
    title: string;
    description: string;
    empty?: ReactNode;
    action?: ReactNode;
    children: ReactNode;
};

export function ChartCard({
    title,
    description,
    empty,
    action,
    children,
}: ChartCardProps) {
    return (
        <figure className="flex flex-col gap-4 rounded-xl border border-hairline bg-surface p-4">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <h2 className="min-w-0 font-brand text-base leading-6 font-bold text-ink">
                    {title}
                </h2>
                {action}
            </div>

            <figcaption className="sr-only">{description}</figcaption>

            <div className="h-56 sm:h-64 lg:h-72">{empty ?? children}</div>
        </figure>
    );
}
