import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/pagination';

export function ComplaintPagination({
    complaints,
    label,
}: {
    complaints: Paginated<unknown>;
    label: string;
}) {
    if (complaints.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={label}
            className="flex flex-col items-center justify-between gap-3 border-t border-hairline pt-4 sm:flex-row"
        >
            <p className="text-sm leading-[22px] text-ink-soft">
                Halaman {complaints.current_page} dari {complaints.last_page}
                <span className="sr-only">, {complaints.total} aduan</span>
            </p>

            <div className="flex gap-2">
                {complaints.prev_page_url === null ? (
                    <Button
                        variant="secondary"
                        disabled
                        className="h-10 rounded-lg"
                    >
                        Sebelumnya
                    </Button>
                ) : (
                    <Button
                        variant="secondary"
                        asChild
                        className="h-10 rounded-lg"
                    >
                        <Link href={complaints.prev_page_url} preserveScroll>
                            Sebelumnya
                        </Link>
                    </Button>
                )}

                {complaints.next_page_url === null ? (
                    <Button
                        variant="secondary"
                        disabled
                        className="h-10 rounded-lg"
                    >
                        Berikutnya
                    </Button>
                ) : (
                    <Button
                        variant="secondary"
                        asChild
                        className="h-10 rounded-lg"
                    >
                        <Link href={complaints.next_page_url} preserveScroll>
                            Berikutnya
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}
