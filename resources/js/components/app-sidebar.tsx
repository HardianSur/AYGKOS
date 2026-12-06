import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    ClipboardCheck,
    FolderGit2,
    LayoutGrid,
    MessagesSquare,
    ScrollText,
    ShieldCheck,
    UsersRound,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as adminComplaints } from '@/routes/admin/complaints';
import { dashboard as ownerDashboard } from '@/routes/owner';
import { index as complaintsIndex } from '@/routes/complaints';
import { index as facilities } from '@/routes/admin/facilities';
import { index as adminKosts } from '@/routes/admin/kosts';
import { index as rules } from '@/routes/admin/rules';
import { index as users } from '@/routes/admin/users';
import { index as ownerKosts } from '@/routes/owner/kosts';
import { isAdminRole } from '@/lib/roles';
import type { NavItem } from '@/types';

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const isAdmin = isAdminRole(usePage().props.auth.user?.role);
    const isOwner = usePage().props.auth.user?.role === 'pemilik_kost';
    const dashboardHref = isAdmin
        ? adminDashboard()
        : isOwner
          ? ownerDashboard()
          : dashboard();

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboardHref,
            icon: LayoutGrid,
        },
        ...(isOwner
            ? [
                  {
                      title: 'Kost Saya',
                      href: ownerKosts(),
                      icon: Building2,
                  },
                  {
                      title: 'Aduan Saya',
                      href: complaintsIndex(),
                      icon: MessagesSquare,
                  },
              ]
            : []),
        ...(isAdmin
            ? [
                  {
                      title: 'Admin',
                      href: adminDashboard(),
                      icon: ShieldCheck,
                  },
                  {
                      title: 'Verifikasi Kost',
                      href: adminKosts(),
                      icon: ClipboardCheck,
                  },
                  {
                      title: 'Aduan',
                      href: adminComplaints(),
                      icon: MessagesSquare,
                  },
                  {
                      title: 'Pengguna',
                      href: users(),
                      icon: UsersRound,
                  },
                  {
                      title: 'Fasilitas',
                      href: facilities(),
                      icon: Building2,
                  },
                  {
                      title: 'Peraturan',
                      href: rules(),
                      icon: ScrollText,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
