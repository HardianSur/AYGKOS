import { Link } from '@inertiajs/react';
import type { Paginated } from '@/components/search/types';
import { Button } from '@/components/ui/button';

/**
 * Navigasi halaman hasil pencarian. URL dari paginator Laravel sudah membawa
 * seluruh query string filter (`withQueryString`), jadi filter tetap terpakai
 * saat berpindah halaman.
 */
export function SearchPagination<T>({
    results,
    label = 'Navigasi halaman hasil pencarian',
    totalLabel = 'kost',
}: {
    results: Paginated<T>;
    label?: string;
    totalLabel?: string;
}) {
    if (results.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={label}
            className="flex flex-col items-center justify-between gap-3 border-t border-hairline pt-4 sm:flex-row"
        >
            <p className="text-sm leading-[22px] text-ink-soft">
                Halaman {results.current_page} dari {results.last_page}
                <span className="sr-only">
                    , {results.total} {totalLabel}
                </span>
            </p>

            <div className="flex gap-2">
                {results.prev_page_url === null ? (
                    <Button
                        variant="secondary"
                        disabled
                        className="h-10 rounded-lg text-ink"
                    >
                        Sebelumnya
                    </Button>
                ) : (
                    <Button
                        variant="secondary"
                        asChild
                        className="h-10 rounded-lg text-ink"
                    >
                        <Link href={results.prev_page_url} preserveScroll>
                            Sebelumnya
                        </Link>
                    </Button>
                )}

                {results.next_page_url === null ? (
                    <Button
                        variant="secondary"
                        disabled
                        className="h-10 rounded-lg text-ink"
                    >
                        Berikutnya
                    </Button>
                ) : (
                    <Button
                        variant="secondary"
                        asChild
                        className="h-10 rounded-lg text-ink"
                    >
                        <Link href={results.next_page_url} preserveScroll>
                            Berikutnya
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}
