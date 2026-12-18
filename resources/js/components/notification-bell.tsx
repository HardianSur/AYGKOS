import { Link, router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { cn } from '@/lib/utils';
import { index, unread } from '@/routes/notifications';
import type { NotificationItem, UnreadNotifications } from '@/types';

const POLL_INTERVAL = 30_000;

export function NotificationBell({ className }: { className?: string }) {
    const userId = usePage().props.auth.user?.id ?? null;
    const [count, setCount] = useState(0);
    const [latest, setLatest] = useState<NotificationItem[]>([]);

    useEffect(() => {
        if (userId === null) {
            return;
        }

        const seenIdKey = `notifications:seen-id:${userId}`;
        const seenAtKey = `notifications:seen-at:${userId}`;

        let lastSeenId = sessionStorage.getItem(seenIdKey);
        let lastSeenAt = sessionStorage.getItem(seenAtKey);
        let initialized = false;
        let cancelled = false;
        let timer: number | undefined;

        const remember = (item: NotificationItem | null): void => {
            if (item === null) {
                lastSeenId = null;
                lastSeenAt = null;
                sessionStorage.removeItem(seenIdKey);
                sessionStorage.removeItem(seenAtKey);

                return;
            }

            lastSeenId = item.id;
            lastSeenAt = item.created_at;
            sessionStorage.setItem(seenIdKey, item.id);

            if (item.created_at !== null) {
                sessionStorage.setItem(seenAtKey, item.created_at);
            }
        };

        const check = async (): Promise<void> => {
            if (document.hidden) {
                return;
            }

            try {
                const response = await fetch(unread.url(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok || cancelled) {
                    return;
                }

                const data = (await response.json()) as UnreadNotifications;

                if (cancelled) {
                    return;
                }

                setCount(data.count);
                setLatest(data.latest);

                if (!initialized) {
                    initialized = true;
                    remember(data.latest[0] ?? null);

                    return;
                }

                const markerIndex =
                    lastSeenId === null
                        ? -1
                        : data.latest.findIndex(
                              (item) => item.id === lastSeenId,
                          );

                const seenAt = lastSeenAt;

                const newItems =
                    markerIndex >= 0
                        ? data.latest.slice(0, markerIndex)
                        : seenAt === null
                          ? data.latest
                          : data.latest.filter(
                                (item) =>
                                    item.created_at !== null &&
                                    item.created_at > seenAt,
                            );

                for (const item of [...newItems].reverse()) {
                    toast(item.message);
                }

                remember(data.latest[0] ?? null);
            } catch {
                // A failed poll must not break the page; the next tick retries.
            }
        };

        const start = (): void => {
            if (timer !== undefined) {
                return;
            }

            timer = window.setInterval(() => {
                void check();
            }, POLL_INTERVAL);
        };

        const stop = (): void => {
            if (timer === undefined) {
                return;
            }

            window.clearInterval(timer);
            timer = undefined;
        };

        const handleVisibilityChange = (): void => {
            if (document.hidden) {
                stop();

                return;
            }

            void check();
            start();
        };

        void check().then(() => {
            if (!document.hidden) {
                start();
            }
        });

        const unsubscribe = router.on('finish', () => {
            void check();
        });

        document.addEventListener('visibilitychange', handleVisibilityChange);

        return () => {
            cancelled = true;
            stop();
            unsubscribe();
            document.removeEventListener(
                'visibilitychange',
                handleVisibilityChange,
            );
        };
    }, [userId]);

    const label =
        count > 0 ? `Notifikasi, ${count} belum dibaca` : 'Notifikasi';

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={label}
                    className={cn(
                        'relative h-9 w-9 cursor-pointer focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas',
                        className,
                    )}
                >
                    <Bell className="!size-5 opacity-80" aria-hidden="true" />
                    {count > 0 && (
                        <span
                            aria-hidden="true"
                            className="absolute -top-0.5 -right-0.5 grid min-w-4 place-items-center rounded-full bg-ember px-1 text-xs leading-4 font-bold text-ink dark:text-canvas"
                        >
                            {count > 99 ? '99+' : count}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent
                align="end"
                className="w-80 border-hairline bg-surface-raised text-ink shadow-floating"
            >
                <DropdownMenuLabel className="text-sm leading-5 font-bold">
                    Notifikasi
                </DropdownMenuLabel>
                <DropdownMenuSeparator className="bg-hairline" />

                {latest.length === 0 ? (
                    <p className="px-2 py-6 text-center text-sm leading-[22px] text-ink-soft">
                        Belum ada notifikasi baru.
                    </p>
                ) : (
                    <ul className="divide-y divide-hairline">
                        {latest.map((notification) => (
                            <li
                                key={notification.id}
                                className="space-y-1 px-2 py-3"
                            >
                                <p className="text-sm leading-[22px] font-medium text-ink">
                                    {notification.message}
                                </p>
                                <p className="text-xs leading-4 text-ink-soft">
                                    <time
                                        dateTime={
                                            notification.created_at ?? undefined
                                        }
                                    >
                                        {formatRelativeTime(
                                            notification.created_at,
                                        )}
                                    </time>
                                </p>
                            </li>
                        ))}
                    </ul>
                )}

                <DropdownMenuSeparator className="bg-hairline" />
                <DropdownMenuItem asChild>
                    <Link
                        href={index()}
                        className="block w-full cursor-pointer text-center text-sm leading-[22px] font-medium text-ember-ink focus:text-ember-ink"
                    >
                        Lihat semua notifikasi
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
