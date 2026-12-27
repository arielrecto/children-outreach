<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    GraduationCap,
    LayoutGrid,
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
import { index as events } from '@/routes/events';
import { index as roles } from '@/routes/roles';
import { index as students } from '@/routes/students';
import { index as users } from '@/routes/users';
import type { NavItem } from '@/types';

const { can, canAny } = usePermissions();

const mainNavItems = computed<NavItem[]>(() => [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    ...(canAny('attendance.scan', 'points.award')
        ? [{ title: 'Scan', href: scan(), icon: ScanLine }]
        : []),
    ...(canAny('booths.run', 'events.manage')
        ? [{ title: 'Booths', href: booths(), icon: Store }]
        : []),
    ...(can('students.view')
        ? [{ title: 'Students', href: students(), icon: GraduationCap }]
        : []),
    ...(can('events.view')
        ? [{ title: 'Events', href: events(), icon: CalendarDays }]
        : []),
    ...(can('users.manage')
        ? [{ title: 'Users', href: users(), icon: Users }]
        : []),
    ...(can('roles.manage')
        ? [{ title: 'Roles', href: roles(), icon: ShieldCheck }]
        : []),
]);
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
