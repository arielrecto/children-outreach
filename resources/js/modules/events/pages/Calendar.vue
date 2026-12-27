<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Lock } from '@lucide/vue';
import { computed } from 'vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import { formatDate } from '@/lib/dates';
import { tints } from '@/lib/tints';
import { calendar, create, index } from '@/routes/events';
import EventChip from '@/modules/events/components/EventChip.vue';
import type { CalendarEvent } from '@/modules/events/types';
import { eventTypeIcons, eventTypeTints } from '@/modules/events/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Events', href: index() },
            { title: 'Calendar', href: calendar() },
        ],
    },
});

/** Dates are YYYY-MM-DD strings, so they compare correctly as text. */
const props = defineProps<{
    title: string;
    month: string;
    previous: string;
    next: string;
    today: string;
    days: string[];
    events: CalendarEvent[];
}>();

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const maxChips = 3;

const { can } = usePermissions();

const cells = computed(() =>
    props.days.map((date, position) => {
        const events = props.events.filter(
            (event) => event.event_date === date,
        );

        return {
            date,
            label: `${weekdays[position % 7]}, ${formatDate(date)}`,
            number: Number(date.slice(8)),
            inMonth: date.startsWith(props.month),
            isToday: date === props.today,
            canAdd:
                can('events.plan') &&
                (can('events.manage') || date >= props.today),
            events,
            shown: events.slice(0, maxChips),
            more: events.slice(maxChips),
        };
    }),
);
const daysWithEvents = computed(() =>
    cells.value.filter((cell) => cell.events.length),
);
</script>

<template>
    <Head :title="`Calendar · ${title}`" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeader
            title="Calendar"
            :description="
                can('events.plan') ? 'Choose a day to add an event.' : undefined
            "
        >
            <Button as-child variant="outline">
                <Link :href="index()">Event list</Link>
            </Button>
            <Button v-if="can('events.plan')" as-child>
                <Link :href="create()">Add event</Link>
            </Button>
        </PageHeader>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold" aria-live="polite">
                {{ title }}
            </h2>
            <nav class="flex gap-2" aria-label="Month">
                <Button as-child variant="outline" size="icon">
                    <Link
                        :href="calendar({ query: { month: previous } })"
                        aria-label="Previous month"
                        preserve-scroll
                    >
                        <ChevronLeft />
                    </Link>
                </Button>
                <Button as-child variant="outline">
                    <Link :href="calendar()" preserve-scroll>Today</Link>
                </Button>
                <Button as-child variant="outline" size="icon">
                    <Link
                        :href="calendar({ query: { month: next } })"
                        aria-label="Next month"
                        preserve-scroll
                    >
                        <ChevronRight />
                    </Link>
                </Button>
            </nav>
        </div>

        <div class="overflow-hidden rounded-xl border">
            <div
                class="grid grid-cols-7 border-b bg-card py-2 text-center text-xs font-medium text-muted-foreground"
                aria-hidden="true"
            >
                <span v-for="weekday in weekdays" :key="weekday">{{
                    weekday
                }}</span>
            </div>
            <ol class="grid grid-cols-7 gap-px bg-border">
                <li
                    v-for="cell in cells"
                    :key="cell.date"
                    class="relative flex min-h-14 min-w-0 flex-col items-center gap-1 p-1 lg:min-h-28 lg:items-stretch"
                    :class="[
                        cell.inMonth ? 'bg-card' : 'bg-muted',
                        cell.canAdd && 'hover:bg-accent',
                    ]"
                    :aria-current="cell.isToday ? 'date' : undefined"
                >
                    <!-- The link's ::after makes the whole day clickable. -->
                    <component
                        :is="cell.canAdd ? Link : 'span'"
                        :href="
                            cell.canAdd
                                ? create({ query: { date: cell.date } })
                                : undefined
                        "
                        class="flex size-6 items-center justify-center rounded-full text-sm outline-none"
                        :class="[
                            cell.isToday
                                ? 'bg-primary font-semibold text-primary-foreground'
                                : !cell.inMonth && 'text-muted-foreground',
                            cell.canAdd &&
                                'after:absolute after:inset-0 focus-visible:after:ring-2 focus-visible:after:ring-ring focus-visible:after:ring-inset',
                        ]"
                    >
                        <span aria-hidden="true">{{ cell.number }}</span>
                        <span class="sr-only"
                            >{{ cell.canAdd ? 'Add event on ' : ''
                            }}{{ cell.label }}</span
                        >
                    </component>

                    <div
                        v-if="cell.events.length"
                        class="flex gap-0.5 lg:hidden"
                        aria-hidden="true"
                    >
                        <component
                            :is="eventTypeIcons[event.type]"
                            v-for="event in cell.shown"
                            :key="event.id"
                            class="size-3 rounded-xs"
                            :class="
                                event.is_open
                                    ? tints[eventTypeTints[event.type]]
                                    : 'text-muted-foreground'
                            "
                        />
                    </div>

                    <ul
                        v-if="cell.events.length"
                        class="relative z-10 hidden flex-col gap-1 lg:flex"
                    >
                        <li v-for="event in cell.shown" :key="event.id">
                            <EventChip :event="event" />
                        </li>
                        <li v-if="cell.more.length">
                            <details>
                                <summary
                                    class="cursor-pointer rounded-md px-1.5 text-xs text-muted-foreground outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"
                                >
                                    {{ cell.more.length }} more
                                </summary>
                                <ul class="mt-1 flex flex-col gap-1">
                                    <li
                                        v-for="event in cell.more"
                                        :key="event.id"
                                    >
                                        <EventChip :event="event" />
                                    </li>
                                </ul>
                            </details>
                        </li>
                    </ul>
                </li>
            </ol>
        </div>

        <ul class="flex flex-wrap gap-x-4 gap-y-2 text-sm" aria-label="Legend">
            <li
                v-for="(icon, type) in eventTypeIcons"
                :key="type"
                class="flex items-center gap-1.5 capitalize"
            >
                <span
                    class="flex size-5 items-center justify-center rounded-md"
                    :class="tints[eventTypeTints[type]]"
                >
                    <component :is="icon" class="size-3" aria-hidden="true" />
                </span>
                {{ type }}
            </li>
            <li class="flex items-center gap-1.5">
                <span
                    class="flex size-5 items-center justify-center rounded-md border border-dashed border-muted-foreground bg-card text-muted-foreground"
                >
                    <Lock class="size-3" aria-hidden="true" />
                </span>
                Closed
            </li>
        </ul>

        <!-- Phones: the days above are too narrow for event names. -->
        <section
            class="flex flex-col gap-4 lg:hidden"
            aria-label="Events by day"
        >
            <div
                v-for="cell in daysWithEvents"
                :key="cell.date"
                class="flex flex-col gap-2"
            >
                <h3 class="text-sm font-medium">
                    {{ cell.label }}{{ cell.isToday ? ' · Today' : '' }}
                </h3>
                <ul class="flex flex-col gap-2">
                    <li v-for="event in cell.events" :key="event.id">
                        <EventChip :event="event" detailed />
                    </li>
                </ul>
            </div>
            <p
                v-if="!daysWithEvents.length"
                class="py-4 text-center text-sm text-muted-foreground"
            >
                No events this month.
            </p>
        </section>
    </div>
</template>
