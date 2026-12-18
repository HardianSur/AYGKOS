import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    ChevronDown,
    LayoutDashboard,
    LogOut,
    MessagesSquare,
    Moon,
    Sun,
    UserRound,
} from 'lucide-react';
import { useRef, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import {
    LandingNavLinks,
    type LandingNavLink,
} from '@/components/landing/landing-nav-links';
import { LogoutDialog } from '@/components/logout-dialog';
import { NotificationBell } from '@/components/notification-bell';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';
import { isAdminRole } from '@/lib/roles';
import { cn } from '@/lib/utils';
import { dashboard, home, login, register } from '@/routes';
import { index as complaintsIndex } from '@/routes/complaints';
import { edit as customerProfile } from '@/routes/customer/profile';
import { index as favorites } from '@/routes/favorites';
import { index } from '@/routes/kosts';
import { index as notificationsIndex } from '@/routes/notifications';
import type { User } from '@/types';

const focusRing =
    'focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-surface focus-visible:outline-none';

export function LandingBrand() {
    return (
        <Link
            href={home()}
            aria-label="AYGKOS, beranda"
            className={cn(
                'inline-flex items-center gap-2 rounded-lg',
                focusRing,
            )}
        >
            <span className="grid size-9 place-items-center rounded-lg bg-ember-wash text-ember-ink">
                <AppLogoIcon className="size-5 fill-current" />
            </span>
            <span className="hidden text-lg leading-6 font-bold text-ink min-[360px]:inline">
                AYGKOS
            </span>
        </Link>
    );
}

export function LandingNavbar() {
    const { auth } = usePage().props;
    const user: User | null = auth.user ?? null;
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const [logoutOpen, setLogoutOpen] = useState(false);
    const userMenuButtonRef = useRef<HTMLButtonElement>(null);

    const isDark = resolvedAppearance === 'dark';
    const canSeeDashboard =
        user?.role === 'pemilik_kost' || isAdminRole(user?.role);

    const navLinks: LandingNavLink[] = [
        { to: home.url(), label: 'Beranda' },
        { to: index.url(), label: 'Cari Kost' },
        // Favorit hanya untuk Guest (diarahkan login) dan Customer.
        ...(user === null || user.role === 'customer'
            ? [{ to: favorites.url(), label: 'Favorit' }]
            : []),
    ];

    return (
        <header id="beranda" className="border-b border-hairline bg-surface">
            <div className="mx-auto flex h-16 w-full max-w-[1200px] items-center justify-between gap-3 px-4 sm:px-6">
                <LandingBrand />

                <LandingNavLinks links={navLinks} className="hidden md:flex" />

                <nav
                    aria-label="Navigasi utama"
                    className="flex items-center gap-2"
                >
                    <button
                        type="button"
                        onClick={() =>
                            updateAppearance(isDark ? 'light' : 'dark')
                        }
                        aria-label={
                            isDark
                                ? 'Ganti ke mode terang'
                                : 'Ganti ke mode gelap'
                        }
                        className={cn(
                            'grid size-11 place-items-center rounded-lg border border-hairline bg-surface text-ink hover:bg-canvas',
                            focusRing,
                        )}
                    >
                        {isDark ? (
                            <Sun className="size-5" aria-hidden="true" />
                        ) : (
                            <Moon className="size-5" aria-hidden="true" />
                        )}
                    </button>

                    {user !== null && (
                        <NotificationBell className="h-11 w-11 focus-visible:ring-offset-surface" />
                    )}

                    {user === null ? (
                        <>
                            <Button
                                asChild
                                variant="ghost"
                                className={cn(
                                    'h-11 rounded-lg px-3 text-sm font-medium text-ink hover:bg-canvas hover:text-ink',
                                    focusRing,
                                )}
                            >
                                <Link href={login()}>Masuk</Link>
                            </Button>
                            <Button
                                asChild
                                className={cn(
                                    'h-11 rounded-lg bg-ember px-4 text-sm font-medium text-ink shadow-none hover:bg-ember/90 dark:text-canvas',
                                    focusRing,
                                )}
                            >
                                <Link href={register()}>Daftar</Link>
                            </Button>
                        </>
                    ) : (
                        <>
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <button
                                        ref={userMenuButtonRef}
                                        type="button"
                                        className={cn(
                                            'inline-flex h-11 max-w-[13rem] items-center gap-2 overflow-hidden rounded-lg border border-hairline bg-surface px-2 text-sm font-medium text-ink hover:bg-canvas',
                                            focusRing,
                                        )}
                                    >
                                        <UserInfo user={user} />
                                        <ChevronDown
                                            className="size-4 shrink-0 text-ink-soft"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    className="w-56 rounded-lg border-hairline bg-surface text-ink shadow-floating"
                                >
                                    <DropdownMenuLabel className="flex flex-col gap-0.5">
                                        <span className="truncate text-sm font-medium">
                                            {user.name}
                                        </span>
                                        <span className="truncate text-xs font-normal text-ink-soft">
                                            {user.email}
                                        </span>
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator className="bg-hairline" />
                                    <DropdownMenuGroup>
                                        {canSeeDashboard && (
                                            <DropdownMenuItem asChild>
                                                <Link href={dashboard()}>
                                                    <LayoutDashboard
                                                        className="size-4"
                                                        aria-hidden="true"
                                                    />
                                                    Dashboard
                                                </Link>
                                            </DropdownMenuItem>
                                        )}
                                        <DropdownMenuItem asChild>
                                            <Link href={notificationsIndex()}>
                                                <Bell
                                                    className="size-4"
                                                    aria-hidden="true"
                                                />
                                                Notifikasi
                                            </Link>
                                        </DropdownMenuItem>
                                        {user.role === 'customer' && (
                                            <>
                                                <DropdownMenuItem asChild>
                                                    <Link
                                                        href={complaintsIndex()}
                                                    >
                                                        <MessagesSquare
                                                            className="size-4"
                                                            aria-hidden="true"
                                                        />
                                                        Aduan Saya
                                                    </Link>
                                                </DropdownMenuItem>
                                                <DropdownMenuItem asChild>
                                                    <Link
                                                        href={customerProfile()}
                                                    >
                                                        <UserRound
                                                            className="size-4"
                                                            aria-hidden="true"
                                                        />
                                                        Profil
                                                    </Link>
                                                </DropdownMenuItem>
                                            </>
                                        )}
                                        <DropdownMenuItem asChild>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setLogoutOpen(true)
                                                }
                                            >
                                                <LogOut
                                                    className="size-4"
                                                    aria-hidden="true"
                                                />
                                                Keluar
                                            </button>
                                        </DropdownMenuItem>
                                    </DropdownMenuGroup>
                                </DropdownMenuContent>
                            </DropdownMenu>

                            <LogoutDialog
                                open={logoutOpen}
                                onOpenChange={setLogoutOpen}
                                returnFocusRef={userMenuButtonRef}
                            />
                        </>
                    )}
                </nav>
            </div>

            <div className="border-t border-hairline md:hidden">
                <LandingNavLinks
                    links={navLinks}
                    className="mx-auto flex w-full max-w-[1200px] justify-center px-4"
                />
            </div>
        </header>
    );
}
