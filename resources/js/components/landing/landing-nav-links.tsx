import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

export type LandingNavLink = {
    label: string;
    to: string;
};

export function LandingNavLinks({
    links,
    className,
}: {
    links: LandingNavLink[];
    className?: string;
}) {
    return (
        <ul className={cn('items-center gap-1', className)}>
            {links.map((link) => (
                <li key={link.label}>
                    <Link
                        href={link.to}
                        className={cn(
                            'inline-flex h-11 items-center rounded-lg px-3 text-sm leading-5 font-medium text-ink-soft hover:bg-canvas hover:text-ink',
                            focusRing,
                        )}
                    >
                        {link.label}
                    </Link>
                </li>
            ))}
        </ul>
    );
}
