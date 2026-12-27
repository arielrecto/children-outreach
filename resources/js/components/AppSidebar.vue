<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    GraduationCap,
    LayoutGrid,
    PartyPopper,
    ScanLine,
    Store,
    ShieldCheck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard, scan } from '@/routes';
import { index as booths } from '@/routes/booths';
import { calendar, index as events } from '@/routes/events';
import { index as roles } from '@/routes/roles';
import { index as students } from '@/routes/students';
import { index as users } from '@/routes/users';
import type { NavItem } from '@/types';

const { can, canAny } = usePermissions();

const allItems: (NavItem & { show: () => boolean })[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
        tint: 'blue',
        show: () => true,
    },
    {
        title: 'Scan',
        href: scan(),
        icon: ScanLine,
        tint: 'green',
        show: () => canAny('attendance.scan', 'points.award'),
    },
    {
        title: 'Booths',
        href: booths(),
        icon: Store,
        tint: 'coral',
        show: () => canAny('booths.run', 'events.manage'),
    },
    {
        title: 'Students',
        href: students(),
        icon: GraduationCap,
        tint: 'yellow',
        show: () => can('students.view'),
    },
    {
        title: 'Events',
        href: events(),
        icon: PartyPopper,
        tint: 'purple',
        show: () => can('events.view'),
    },
    {
        title: 'Calendar',
        href: calendar(),
        icon: CalendarDays,
        tint: 'coral',
        show: () => can('events.view'),
    },
    {
        title: 'Users',
        href: users(),
        icon: Users,
        tint: 'blue',
        show: () => can('users.manage'),
    },
    {
        title: 'Roles',
        href: roles(),
        icon: ShieldCheck,
        tint: 'green',
        show: () => can('roles.manage'),
    },
];

const mainNavItems = computed(() => allItems.filter((item) => item.show()));
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
