import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/pagination';

export function IndexPagination({ kosts }: { kosts: Paginated<unknown> }) {
    return (
        <nav
            aria-label="Navigasi halaman verifikasi kost"
            className="flex flex-col items-center justify-between gap-3 sm:flex-row"
        >
            <p className="text-sm leading-[22px] text-ink-soft">
                Halaman {kosts.current_page} dari {kosts.last_page}
                <span className="sr-only">, {kosts.total} kost</span>
            </p>

            <div className="flex gap-2">
                {kosts.prev_page_url === null ? (
                    <Button variant="secondary" disabled>
                        Sebelumnya
                    </Button>
                ) : (
                    <Button variant="secondary" asChild>
                        <Link href={kosts.prev_page_url} preserveScroll>
                            Sebelumnya
                        </Link>
                    </Button>
                )}

                {kosts.next_page_url === null ? (
                    <Button variant="secondary" disabled>
                        Berikutnya
                    </Button>
                ) : (
                    <Button variant="secondary" asChild>
                        <Link href={kosts.next_page_url} preserveScroll>
                            Berikutnya
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}
