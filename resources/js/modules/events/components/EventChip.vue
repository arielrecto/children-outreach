<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { tints } from '@/lib/tints';
import { show } from '@/routes/events';
import type { CalendarEvent } from '@/modules/events/types';
import { eventTypeIcons, eventTypeTints } from '@/modules/events/types';

defineProps<{ event: CalendarEvent; detailed?: boolean }>();
</script>

<template>
    <Link
        :href="show(event.id)"
        :title="[event.name, event.location].filter(Boolean).join(' · ')"
        class="flex min-w-0 items-center rounded-md border outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"
        :class="[
            event.is_open
                ? ['border-transparent', tints[eventTypeTints[event.type]]]
                : 'border-dashed border-muted-foreground bg-card text-muted-foreground',
            detailed
                ? 'gap-2 px-3 py-2 text-sm'
                : 'gap-1 px-1.5 py-0.5 text-xs',
        ]"
    >
        <component
            :is="eventTypeIcons[event.type]"
            class="shrink-0"
            :class="detailed ? 'size-4' : 'size-3'"
            aria-hidden="true"
        />
        <span class="sr-only">{{ event.type }}: </span>
        <span
            class="min-w-0 flex-1 font-medium"
            :class="detailed ? 'wrap-anywhere' : 'truncate'"
            >{{ event.name
            }}<span
                v-if="detailed && event.location"
                class="block text-xs font-normal"
                >{{ event.location }}</span
            ></span
        >
        <template v-if="!event.is_open">
            <Lock
                class="shrink-0"
                :class="detailed ? 'size-4' : 'size-3'"
                aria-hidden="true"
            />
            <span class="sr-only">(closed)</span>
        </template>
    </Link>
</template>
