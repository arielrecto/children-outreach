<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import { formatDate } from '@/lib/dates';
import { tints } from '@/lib/tints';
import { dashboard, scan } from '@/routes';
import { show as showBooth } from '@/routes/booths';
import { create as createEvent, show as showEvent } from '@/routes/events';
import {
    create as createStudent,
    show as showStudent,
} from '@/routes/students';
import type { BoothType } from '@/modules/booths/types';
import { boothTypeLabels } from '@/modules/booths/types';
import type { OutreachEvent } from '@/modules/events/types';
import type { StudentRef } from '@/modules/students/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] },
});

defineProps<{
    year: number;
    stats: { students: number; earned: number; spent: number } | null;
    booths: { id: number; name: string; type: BoothType; event: string }[];
    openEvents: OutreachEvent[];
    upcomingEvents: OutreachEvent[];
    topStudents: (StudentRef & { balance: number })[];
}>();

const { can, canAny } = usePermissions();
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-6 p-4">
        <PageHeader title="Dashboard" :description="`Points for ${year}`">
            <Button v-if="can('students.manage')" as-child variant="outline">
                <Link :href="createStudent()">Add student</Link>
            </Button>
            <Button v-if="can('events.manage')" as-child variant="outline">
                <Link :href="createEvent()">Add event</Link>
            </Button>
        </PageHeader>

        <dl v-if="stats" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div
                v-for="{ label, value, tint } in [
                    {
                        label: 'Active students',
                        value: stats.students,
                        tint: tints.yellow,
                    },
                    {
                        label: 'Points earned',
                        value: stats.earned,
                        tint: tints.green,
                    },
                    {
                        label: 'Points spent',
                        value: stats.spent,
                        tint: tints.coral,
                    },
                    {
                        label: 'Points left to spend',
                        value: stats.earned - stats.spent,
                        tint: tints.blue,
                    },
                ]"
                :key="label"
                class="rounded-2xl p-4"
                :class="tint"
            >
                <dt class="text-sm font-medium">{{ label }}</dt>
                <dd class="text-3xl font-semibold tabular-nums">
                    {{ value.toLocaleString() }}
                </dd>
            </div>
        </dl>

        <section
            v-if="booths.length || (can('booths.run') && !can('events.view'))"
            class="rounded-xl border bg-card"
        >
            <h2 class="border-b px-4 py-3 font-medium">Open booths</h2>
            <ul class="divide-y">
                <li
                    v-for="booth in booths"
                    :key="booth.id"
                    class="flex items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0">
                        <p class="font-medium wrap-anywhere">
                            {{ booth.name }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ boothTypeLabels[booth.type] }} ·
                            {{ booth.event }}
                        </p>
                    </div>
                    <Button as-child>
                        <Link :href="showBooth(booth.id)">Open</Link>
                    </Button>
                </li>
                <li
                    v-if="!booths.length"
                    class="px-4 py-6 text-sm text-muted-foreground"
                >
                    You have no open booth right now.
                </li>
            </ul>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <section
                v-if="can('events.view')"
                class="rounded-xl border bg-card"
            >
                <h2 class="border-b px-4 py-3 font-medium">Open events</h2>
                <ul class="divide-y">
                    <li
                        v-for="event in openEvents"
                        :key="event.id"
                        class="flex items-center justify-between gap-3 px-4 py-3"
                    >
                        <div class="min-w-0">
                            <Link
                                :href="showEvent(event.id)"
                                class="font-medium hover:underline"
                                >{{ event.name }}</Link
                            >
                            <p class="text-sm text-muted-foreground">
                                {{ formatDate(event.event_date)
                                }}<template v-if="event.type === 'outreach'">
                                    · {{ event.attendances_count }} present
                                </template>
                            </p>
                        </div>
                        <Button
                            v-if="
                                event.type === 'outreach' &&
                                canAny('attendance.scan', 'points.award')
                            "
                            as-child
                        >
                            <Link :href="scan({ query: { event: event.id } })"
                                >Scan</Link
                            >
                        </Button>
                    </li>
                    <li
                        v-if="!openEvents.length"
                        class="px-4 py-6 text-sm text-muted-foreground"
                    >
                        Nothing is open right now.
                    </li>
                </ul>
                <template v-if="upcomingEvents.length">
                    <h3 class="border-y px-4 py-3 text-sm font-medium">
                        Coming up
                    </h3>
                    <ul class="divide-y">
                        <li
                            v-for="event in upcomingEvents"
                            :key="event.id"
                            class="flex justify-between gap-3 px-4 py-3 text-sm"
                        >
                            <Link
                                :href="showEvent(event.id)"
                                class="hover:underline"
                                >{{ event.name }}</Link
                            >
                            <span class="text-muted-foreground">{{
                                formatDate(event.event_date)
                            }}</span>
                        </li>
                    </ul>
                </template>
            </section>

            <section
                v-if="can('students.view')"
                class="rounded-xl border bg-card"
            >
                <h2 class="border-b px-4 py-3 font-medium">Most points</h2>
                <ol class="divide-y">
                    <li
                        v-for="student in topStudents"
                        :key="student.id"
                        class="flex justify-between gap-3 px-4 py-3"
                    >
                        <Link
                            :href="showStudent(student.id)"
                            class="hover:underline"
                            >{{ student.full_name }}</Link
                        >
                        <span class="font-medium tabular-nums">{{
                            student.balance
                        }}</span>
                    </li>
                    <li
                        v-if="!topStudents.length"
                        class="px-4 py-6 text-sm text-muted-foreground"
                    >
                        No points given yet this year.
                    </li>
                </ol>
            </section>
        </div>
    </div>
</template>
