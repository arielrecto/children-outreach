<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { tints } from '@/lib/tints';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

const props = defineProps<{
    items: NavItem[];
}>();

const { isCurrentOrParentUrl } = useCurrentUrl();

// Only the closest match: /events/calendar is also below /events.
const activeItem = computed(
    () =>
        props.items
            .filter((item) => isCurrentOrParentUrl(item.href))
            .sort((a, b) => toUrl(b.href).length - toUrl(a.href).length)[0],
);
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="item === activeItem"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <span
                            class="-ml-1 flex size-6 shrink-0 items-center justify-center rounded-md"
                            :class="item.tint && tints[item.tint]"
                        >
                            <component :is="item.icon" class="size-4" />
                        </span>
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
