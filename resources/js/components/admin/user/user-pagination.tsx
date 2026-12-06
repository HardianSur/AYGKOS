import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/pagination';

export function UserPagination({ users }: { users: Paginated<unknown> }) {
    return (
        <nav
            aria-label="Navigasi halaman pengguna"
            className="flex flex-col items-center justify-between gap-3 sm:flex-row"
        >
            <p className="text-sm leading-[22px] text-ink-soft">
                Halaman {users.current_page} dari {users.last_page}
                <span className="sr-only">, {users.total} akun</span>
            </p>

            <div className="flex gap-2">
                {users.prev_page_url === null ? (
                    <Button variant="secondary" disabled>
                        Sebelumnya
                    </Button>
                ) : (
                    <Button variant="secondary" asChild>
                        <Link href={users.prev_page_url} preserveScroll>
                            Sebelumnya
                        </Link>
                    </Button>
                )}

                {users.next_page_url === null ? (
                    <Button variant="secondary" disabled>
                        Berikutnya
                    </Button>
                ) : (
                    <Button variant="secondary" asChild>
                        <Link href={users.next_page_url} preserveScroll>
                            Berikutnya
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}
