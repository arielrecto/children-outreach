<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { formatDate } from '@/lib/dates';
import type { OutreachEvent } from '@/modules/events/types';
import ScanPanel from '@/modules/scanning/components/ScanPanel.vue';
import { scan } from '@/routes';
import { attendance, award } from '@/routes/scan';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Scan', href: scan() }] },
});

const props = defineProps<{
    events: Pick<OutreachEvent, 'id' | 'name' | 'event_date'>[];
    selectedEventId: number | null;
    presets: number[];
    maxPoints: number;
}>();

const { can } = usePermissions();

const eventId = ref(
    String(
        (
            props.events.find(({ id }) => id === props.selectedEventId) ??
            props.events[0]
        )?.id ?? '',
    ),
);
const mode = ref<'attendance' | 'award'>(
    can('attendance.scan') ? 'attendance' : 'award',
);
const endpoint = computed(() =>
    mode.value === 'attendance'
        ? attendance(Number(eventId.value))
        : award(Number(eventId.value)),
);
</script>

<template>
    <Head title="Scan" />

    <div class="mx-auto flex w-full max-w-xl flex-col gap-5 p-4">
        <PageHeader title="Scan student IDs" />

        <p
            v-if="events.length === 0"
            class="rounded-xl border bg-card p-6 text-center text-sm text-muted-foreground"
        >
            No open outreach right now. An admin can add one under Events.
        </p>

        <template v-else>
            <div class="grid gap-2">
                <Label for="event">Outreach</Label>
                <NativeSelect id="event" v-model="eventId">
                    <option
                        v-for="item in events"
                        :key="item.id"
                        :value="String(item.id)"
                    >
                        {{ item.name }} ({{ formatDate(item.event_date) }})
                    </option>
                </NativeSelect>
            </div>

            <div
                v-if="can('attendance.scan') && can('points.award')"
                class="grid grid-cols-2 gap-2"
                role="group"
                aria-label="What to record"
            >
                <Button
                    size="lg"
                    :variant="mode === 'attendance' ? 'default' : 'outline'"
                    :aria-pressed="mode === 'attendance'"
                    @click="mode = 'attendance'"
                    >Attendance</Button
                >
                <Button
                    size="lg"
                    :variant="mode === 'award' ? 'default' : 'outline'"
                    :aria-pressed="mode === 'award'"
                    @click="mode = 'award'"
                    >Give points</Button
                >
            </div>

            <ScanPanel
                :endpoint="endpoint"
                :task="mode === 'attendance' ? 'Mark present' : 'Give'"
                :choices="
                    mode === 'award'
                        ? presets.map((points) => ({ points }))
                        : undefined
                "
                :max-points="maxPoints"
            />
        </template>
    </div>
</template>
