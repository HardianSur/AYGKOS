import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    ClipboardCheck,
    LayoutGrid,
    MessagesSquare,
    ScrollText,
    UsersRound,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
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

export function AppSidebar() {
    const isAdmin = isAdminRole(usePage().props.auth.user?.role);
    const isOwner = usePage().props.auth.user?.role === 'pemilik_kost';
    const dashboardHref = isAdmin
        ? adminDashboard()
        : isOwner
          ? ownerDashboard()
          : dashboard();

    const dashboardItem: NavItem = {
        title: 'Dashboard',
        href: dashboardHref,
        icon: LayoutGrid,
    };

    const ownerNavItems: NavItem[] = isOwner
        ? [
              dashboardItem,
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
        : [dashboardItem];

    const operationalNavItems: NavItem[] = [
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
    ];

    const managementNavItems: NavItem[] = [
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
                {isAdmin ? (
                    <>
                        <NavMain items={[dashboardItem]} />
                        <NavMain
                            label="Operasional"
                            items={operationalNavItems}
                        />
                        <NavMain label="Manajemen" items={managementNavItems} />
                    </>
                ) : (
                    <NavMain items={ownerNavItems} />
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
