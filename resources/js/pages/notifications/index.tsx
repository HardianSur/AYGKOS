import { Form, Head, Link } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatRelativeTime } from '@/lib/format-relative-time';
import { cn } from '@/lib/utils';
import { index, read, readAll } from '@/routes/notifications';
import type { NotificationItem, Paginated } from '@/types';

export default function NotificationsIndex({
    notifications,
    unread_count,
}: {
    notifications: Paginated<NotificationItem>;
    unread_count: number;
}) {
    return (
        <>
            <Head title="Notifikasi" />

            <div className="flex flex-1 flex-col gap-6 p-4 font-brand md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="space-y-1">
                        <h1 className="text-2xl leading-[30px] font-bold text-ink">
                            Notifikasi
                        </h1>
                        <p className="max-w-[70ch] text-sm leading-[22px] text-ink-soft">
                            {unread_count > 0
                                ? `${unread_count} notifikasi belum dibaca.`
                                : 'Semua notifikasi sudah dibaca.'}
                        </p>
                    </div>

                    <Form
                        action={readAll.url()}
                        method="post"
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="secondary"
                                disabled={processing || unread_count === 0}
                                className="h-10 rounded-lg border border-hairline bg-surface text-ink hover:bg-canvas focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
                            >
                                <CheckCheck
                                    className="size-4"
                                    aria-hidden="true"
                                />
                                {processing
                                    ? 'Menandai…'
                                    : 'Tandai semua dibaca'}
                            </Button>
                        )}
                    </Form>
                </header>

                {notifications.total === 0 ? (
                    <EmptyState />
                ) : notifications.data.length === 0 ? (
                    <>
                        <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-10 text-center">
                            <p className="text-sm leading-[22px] text-ink-soft">
                                Halaman ini tidak berisi notifikasi.
                            </p>
                            <Button variant="secondary" asChild>
                                <Link href={notifications.first_page_url}>
                                    Kembali ke halaman pertama
                                </Link>
                            </Button>
                        </div>

                        <Pagination notifications={notifications} />
                    </>
                ) : (
                    <>
                        <ul className="overflow-hidden rounded-xl border border-hairline bg-surface">
                            {notifications.data.map((notification) => (
                                <li
                                    key={notification.id}
                                    className="border-b border-hairline last:border-0"
                                >
                                    <NotificationRow
                                        notification={notification}
                                    />
                                </li>
                            ))}
                        </ul>

                        <Pagination notifications={notifications} />
                    </>
                )}
            </div>
        </>
    );
}

function NotificationRow({ notification }: { notification: NotificationItem }) {
    const unread = notification.read_at === null;

    return (
        <Link
            href={read.url()}
            method="post"
            data={{ notification: notification.id }}
            preserveScroll
            className="flex gap-3 px-4 py-4 transition-colors hover:bg-canvas focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
        >
            <span
                className={cn(
                    'mt-1 size-2 shrink-0 rounded-full',
                    unread ? 'bg-ember' : 'bg-hairline',
                )}
                aria-hidden="true"
            />

            <span className="min-w-0 flex-1 space-y-1">
                <span className="block text-sm leading-[22px] text-ink">
                    {unread && <span className="sr-only">Belum dibaca: </span>}
                    <span className={unread ? 'font-bold' : undefined}>
                        {notification.message}
                    </span>
                </span>

                <span className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs leading-4 text-ink-soft">
                    <time dateTime={notification.created_at ?? undefined}>
                        {formatRelativeTime(notification.created_at)}
                    </time>
                    {unread && (
                        <span className="inline-flex rounded-full bg-ember-wash px-2 py-0.5 text-xs leading-4 font-bold text-ember-ink">
                            Belum dibaca
                        </span>
                    )}
                </span>
            </span>
        </Link>
    );
}

function EmptyState() {
    return (
        <div className="flex flex-col items-center gap-4 rounded-xl border border-dashed border-field bg-surface px-6 py-14 text-center">
            <span className="grid size-14 place-items-center rounded-full bg-ember-wash text-ember-ink">
                <Bell className="size-7" aria-hidden="true" />
            </span>
            <div className="space-y-1">
                <h2 className="text-lg leading-6 font-bold text-ink">
                    Belum ada notifikasi
                </h2>
                <p className="max-w-[46ch] text-sm leading-[22px] text-ink-soft">
                    Notifikasi tentang kost Anda akan muncul di sini.
                </p>
            </div>
        </div>
    );
}

function Pagination({
    notifications,
}: {
    notifications: Paginated<NotificationItem>;
}) {
    if (notifications.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman notifikasi"
            className="flex flex-col items-center justify-between gap-3 sm:flex-row"
        >
            <p className="text-sm leading-[22px] text-ink-soft">
                Halaman {notifications.current_page} dari{' '}
                {notifications.last_page}
                <span className="sr-only">
                    , {notifications.total} notifikasi
                </span>
            </p>

            <div className="flex gap-2">
                {notifications.prev_page_url === null ? (
                    <Button variant="secondary" disabled>
                        Sebelumnya
                    </Button>
                ) : (
                    <Button variant="secondary" asChild>
                        <Link href={notifications.prev_page_url} preserveScroll>
                            Sebelumnya
                        </Link>
                    </Button>
                )}

                {notifications.next_page_url === null ? (
                    <Button variant="secondary" disabled>
                        Berikutnya
                    </Button>
                ) : (
                    <Button variant="secondary" asChild>
                        <Link href={notifications.next_page_url} preserveScroll>
                            Berikutnya
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}

NotificationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Notifikasi',
            href: index.url(),
        },
    ],
};
