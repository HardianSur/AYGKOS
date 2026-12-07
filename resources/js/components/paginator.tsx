import { Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
} from 'lucide-react';
import { type FormEvent, type ReactNode, useId, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/pagination';

const numberFormat = new Intl.NumberFormat('id-ID');

type PageItem = number | 'start-gap' | 'end-gap';

function buildPageItems(currentPage: number, lastPage: number): PageItem[] {
    if (lastPage <= 7) {
        return Array.from({ length: lastPage }, (_, index) => index + 1);
    }

    if (currentPage <= 4) {
        return [1, 2, 3, 4, 5, 'end-gap', lastPage];
    }

    if (currentPage >= lastPage - 3) {
        return [
            1,
            'start-gap',
            lastPage - 4,
            lastPage - 3,
            lastPage - 2,
            lastPage - 1,
            lastPage,
        ];
    }

    return [
        1,
        'start-gap',
        currentPage - 1,
        currentPage,
        currentPage + 1,
        'end-gap',
        lastPage,
    ];
}

/**
 * URL halaman dibuat dari `first_page_url` supaya filter aktif tetap terbawa.
 * `first_page_url` berasal dari paginator Laravel yang memakai `withQueryString`.
 */
function pageUrl(firstPageUrl: string, page: number): string {
    const url = new URL(firstPageUrl, 'http://localhost');
    url.searchParams.set('page', String(page));

    return `${url.pathname}${url.search}`;
}

function PaginationArrow({
    href,
    label,
    disabled = false,
    children,
}: {
    href: string;
    label: string;
    disabled?: boolean;
    children: ReactNode;
}) {
    if (disabled) {
        return (
            <Button
                type="button"
                variant="ghost"
                size="icon"
                disabled
                aria-label={label}
                className="size-11 rounded-lg text-ink"
            >
                {children}
            </Button>
        );
    }

    return (
        <Button
            variant="ghost"
            size="icon"
            asChild
            className="size-11 rounded-lg text-ink hover:bg-ember-wash hover:text-ink"
        >
            <Link href={href} preserveScroll aria-label={label}>
                {children}
            </Link>
        </Button>
    );
}

function PageNumber({
    page,
    href,
    active,
}: {
    page: number;
    href: string;
    active: boolean;
}) {
    const className =
        'inline-flex size-11 items-center justify-center rounded-lg text-sm font-bold tabular-nums focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

    if (active) {
        return (
            <span
                aria-current="page"
                className={cn(className, 'bg-ink text-canvas')}
            >
                {page}
            </span>
        );
    }

    return (
        <Link
            href={href}
            preserveScroll
            aria-label={`Halaman ${page}`}
            className={cn(
                className,
                'text-ink transition-colors hover:bg-ember-wash',
            )}
        >
            {page}
        </Link>
    );
}

export function Paginator({
    paginator,
    itemLabel,
    ariaLabel,
}: {
    paginator: Paginated<unknown>;
    itemLabel: string;
    ariaLabel: string;
}) {
    const [jumpTo, setJumpTo] = useState('');
    const inputId = useId();
    const hintId = useId();
    const currentPage = paginator.current_page;
    const lastPage = paginator.last_page;

    if (paginator.total === 0) {
        return null;
    }

    const from = paginator.from ?? (currentPage - 1) * paginator.per_page + 1;
    const to =
        paginator.to ??
        Math.min(currentPage * paginator.per_page, paginator.total);
    const pageItems = buildPageItems(currentPage, lastPage);

    function submitJump(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const page = Number.parseInt(jumpTo, 10);

        if (!Number.isInteger(page) || page < 1 || page > lastPage) {
            return;
        }

        router.visit(pageUrl(paginator.first_page_url, page), {
            preserveScroll: true,
        });
    }

    return (
        <nav
            aria-label={ariaLabel}
            className="rounded-xl border border-hairline bg-surface p-4"
        >
            <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <p className="text-sm leading-[22px] text-ink-soft">
                    Menampilkan{' '}
                    <span className="font-bold text-ink tabular-nums">
                        {numberFormat.format(from)}–{numberFormat.format(to)}
                    </span>{' '}
                    dari{' '}
                    <span className="font-bold text-ink tabular-nums">
                        {numberFormat.format(paginator.total)}
                    </span>{' '}
                    {itemLabel}
                    <span className="sr-only">
                        , halaman {currentPage} dari {lastPage}
                    </span>
                </p>

                {lastPage > 1 ? (
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <div className="flex w-full items-center justify-center gap-2 xl:hidden">
                            <PaginationArrow
                                href={pageUrl(
                                    paginator.first_page_url,
                                    currentPage - 1,
                                )}
                                label="Halaman sebelumnya"
                                disabled={currentPage === 1}
                            >
                                <ChevronLeft aria-hidden="true" />
                            </PaginationArrow>

                            <span className="min-w-24 text-center text-sm font-bold text-ink tabular-nums">
                                Halaman {currentPage} / {lastPage}
                            </span>

                            <PaginationArrow
                                href={pageUrl(
                                    paginator.first_page_url,
                                    currentPage + 1,
                                )}
                                label="Halaman berikutnya"
                                disabled={currentPage === lastPage}
                            >
                                <ChevronRight aria-hidden="true" />
                            </PaginationArrow>
                        </div>

                        <div className="hidden items-center gap-1 xl:flex">
                            <PaginationArrow
                                href={pageUrl(paginator.first_page_url, 1)}
                                label="Halaman pertama"
                                disabled={currentPage === 1}
                            >
                                <ChevronsLeft aria-hidden="true" />
                            </PaginationArrow>

                            <PaginationArrow
                                href={pageUrl(
                                    paginator.first_page_url,
                                    currentPage - 1,
                                )}
                                label="Halaman sebelumnya"
                                disabled={currentPage === 1}
                            >
                                <ChevronLeft aria-hidden="true" />
                            </PaginationArrow>

                            {pageItems.map((item) =>
                                typeof item === 'number' ? (
                                    <PageNumber
                                        key={item}
                                        page={item}
                                        href={pageUrl(
                                            paginator.first_page_url,
                                            item,
                                        )}
                                        active={item === currentPage}
                                    />
                                ) : (
                                    <span
                                        key={item}
                                        aria-hidden="true"
                                        className="px-1 text-sm text-ink-soft"
                                    >
                                        …
                                    </span>
                                ),
                            )}

                            <PaginationArrow
                                href={pageUrl(
                                    paginator.first_page_url,
                                    currentPage + 1,
                                )}
                                label="Halaman berikutnya"
                                disabled={currentPage === lastPage}
                            >
                                <ChevronRight aria-hidden="true" />
                            </PaginationArrow>

                            <PaginationArrow
                                href={pageUrl(
                                    paginator.first_page_url,
                                    lastPage,
                                )}
                                label="Halaman terakhir"
                                disabled={currentPage === lastPage}
                            >
                                <ChevronsRight aria-hidden="true" />
                            </PaginationArrow>
                        </div>

                        <form
                            onSubmit={submitJump}
                            className="flex w-full items-center gap-2 xl:w-auto"
                        >
                            <Label
                                htmlFor={inputId}
                                className="shrink-0 text-sm text-ink-soft"
                            >
                                Ke halaman
                            </Label>
                            <Input
                                id={inputId}
                                type="number"
                                inputMode="numeric"
                                min={1}
                                max={lastPage}
                                required
                                value={jumpTo}
                                onChange={(event) =>
                                    setJumpTo(event.target.value)
                                }
                                aria-describedby={hintId}
                                className="h-11 w-16 rounded-lg border-field bg-surface px-2 text-center text-sm text-ink tabular-nums focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface"
                            />
                            <span id={hintId} className="sr-only">
                                Masukkan nomor halaman 1 sampai {lastPage}.
                            </span>
                            <Button
                                type="submit"
                                variant="secondary"
                                className="h-11 rounded-lg text-ink"
                            >
                                Buka
                            </Button>
                        </form>
                    </div>
                ) : null}
            </div>
        </nav>
    );
}
