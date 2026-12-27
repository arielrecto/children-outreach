<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import TintBadge from '@/components/TintBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import { formatDate } from '@/lib/dates';
import { calendar, create, index, show } from '@/routes/events';
import type { OutreachEvent } from '@/modules/events/types';
import { eventTypeTints } from '@/modules/events/types';
import type { Paginated } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Events', href: index() }] },
});

defineProps<{ events: Paginated<OutreachEvent> }>();

const { can } = usePermissions();
</script>

<template>
    <Head title="Events" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeader
            title="Events"
            description="Students earn points at an outreach and spend them at a bazaar."
        >
            <Button as-child variant="outline">
                <Link :href="calendar()">Calendar</Link>
            </Button>
            <Button v-if="can('events.plan')" as-child>
                <Link :href="create()">Add event</Link>
            </Button>
        </PageHeader>

        <ul class="divide-y rounded-xl border bg-card">
            <li
                v-for="event in events.data"
                :key="event.id"
                class="flex items-center justify-between gap-3 px-4 py-3"
            >
                <div>
                    <Link
                        :href="show(event.id)"
                        class="font-medium hover:underline"
                        >{{ event.name }}</Link
                    >
                    <p class="text-sm text-muted-foreground">
                        {{ formatDate(event.event_date)
                        }}<template v-if="event.location">
                            · {{ event.location }}</template
                        ><template v-if="event.type === 'outreach'">
                            · {{ event.attendances_count }} present</template
                        >
                    </p>
                </div>
                <div class="flex gap-2">
                    <Badge v-if="!event.is_open" variant="outline"
                        >Closed</Badge
                    >
                    <TintBadge
                        class="capitalize"
                        :tint="eventTypeTints[event.type]"
                        >{{ event.type }}</TintBadge
                    >
                </div>
            </li>
            <li
                v-if="!events.data.length"
                class="px-4 py-8 text-center text-sm text-muted-foreground"
            >
                No events yet.
            </li>
        </ul>
        <Pagination :page="events" />
    </div>
</template>
