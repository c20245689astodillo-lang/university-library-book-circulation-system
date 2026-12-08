import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/react';
import { ArrowLeftRight, BookOpen, GraduationCap, LayoutGrid } from 'lucide-react';
import AppLogo from './app-logo';

// --------------------------------------------------------------------------
// LIBRARY NAVIGATION ITEMS
// --------------------------------------------------------------------------

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        url: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Students',
        url: '/students',
        icon: GraduationCap,
    },
    {
        title: 'Books',
        url: '/books',
        icon: BookOpen,
    },
    { title: 'Loans', url: '/loans', icon: ArrowLeftRight },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            {/* Library branding */}
            <SidebarHeader className="border-sidebar-border/70 h-16 shrink-0 justify-center border-b px-4 py-2 group-data-[collapsible=icon]:px-2">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild className="px-3 group-data-[collapsible=icon]:p-0!">
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            {/* Main destinations */}
            <SidebarContent className="pt-3">
                <NavMain items={mainNavItems} />
            </SidebarContent>

            {/* Signed-in user menu */}
            <SidebarFooter className="border-sidebar-border/70 border-t px-4 py-3 group-data-[collapsible=icon]:px-2">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
