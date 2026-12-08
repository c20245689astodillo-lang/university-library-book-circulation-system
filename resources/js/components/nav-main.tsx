import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/react';

// --------------------------------------------------------------------------
// ACTIVE LIBRARY NAVIGATION
// --------------------------------------------------------------------------

export function NavMain({ items = [] }: { items: NavItem[] }) {
    const page = usePage();
    return (
        <SidebarGroup className="px-4 py-0 group-data-[collapsible=icon]:px-2">
            <SidebarGroupLabel className="text-muted-foreground px-3 text-[10px] font-semibold tracking-[0.16em] uppercase">
                Library workspace
            </SidebarGroupLabel>
            <SidebarMenu className="gap-1.5">
                {items.map((item) => (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton
                            asChild
                            isActive={page.url === item.url || page.url.startsWith(`${item.url}/`)}
                            className="h-10 rounded-xl px-3 font-medium text-slate-600 transition-colors hover:bg-emerald-50 hover:text-emerald-950 data-[active=true]:bg-emerald-900 data-[active=true]:font-semibold data-[active=true]:text-white data-[active=true]:shadow-sm dark:text-slate-300 dark:hover:bg-emerald-950/60 dark:hover:text-emerald-100 dark:data-[active=true]:bg-emerald-300 dark:data-[active=true]:text-emerald-950"
                        >
                            <Link href={item.url} prefetch>
                                {item.icon && <item.icon className="size-4" />}
                                <span className="group-data-[collapsible=icon]:hidden">{item.title}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}
