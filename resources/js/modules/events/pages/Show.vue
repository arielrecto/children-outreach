<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import TintBadge from '@/components/TintBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import { formatDate } from '@/lib/dates';
import { scan } from '@/routes';
import { destroy as removeAttendance } from '@/routes/attendances';
import { edit as editBooth, show as showBooth } from '@/routes/booths';
import { destroy, edit, index } from '@/routes/events';
import { create as createBooth } from '@/routes/events/booths';
import { destroy as voidPoints } from '@/routes/point-transactions';
import { show as showStudent } from '@/routes/students';
import type { BoothType } from '@/modules/booths/types';
import { boothTypeLabels, boothTypeTints } from '@/modules/booths/types';
import type { OutreachEvent } from '@/modules/events/types';
import { eventTypeTints } from '@/modules/events/types';
import type { StudentRef } from '@/modules/students/types';
import type { Paginated } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Events', href: index() }] },
});

type Row = {
    id: number;
    student: StudentRef;
    by: string | null;
    at: string;
    can_undo: boolean;
};

const props = defineProps<{
    event: OutreachEvent;
    canScanNow: boolean;
    canChange: boolean;
    canDelete: boolean;
    totals: { present: number; given: number; spent: number };
    booths: {
        id: number;
        name: string;
        type: BoothType;
        is_open: boolean;
        merchants: string[];
        points: number;
    }[];
    attendances: Paginated<Row> | null;
    transactions: Paginated<
        Row & { booth: string | null; points: number; voided: boolean }
    > | null;
}>();

const { can, canAny } = usePermissions();
const isOutreach = computed(() => props.event.type === 'outreach');
const canScan = computed(
    () =>
        props.canScanNow &&
        isOutreach.value &&
        canAny('attendance.scan', 'points.award'),
);
</script>

<template>
    <Head :title="event.name" />

    <div class="flex flex-col gap-6 p-4">
        <PageHeader
            :title="event.name"
            :description="
                [formatDate(event.event_date), event.location]
                    .filter(Boolean)
                    .join(' · ')
            "
        >
            <Button v-if="canScan" as-child>
                <Link :href="scan({ query: { event: event.id } })">Scan</Link>
            </Button>
            <template v-if="canChange">
                <Button as-child variant="outline">
                    <Link :href="edit(event.id)">Edit</Link>
                </Button>
                <ConfirmButton
                    v-if="canDelete"
                    :action="destroy(event.id)"
                    title="Delete this event?"
                    description="This cannot be undone."
                    confirm="Delete event"
                    >Delete</ConfirmButton
                >
            </template>
        </PageHeader>

        <div class="flex flex-wrap items-center gap-2 text-sm">
            <TintBadge class="capitalize" :tint="eventTypeTints[event.type]">{{
                event.type
            }}</TintBadge>
            <Badge v-if="!event.is_open" variant="outline">Closed</Badge>
            <span v-if="isOutreach">{{ totals.present }} present</span>
            <span>{{ totals.given }} points given</span>
            <span v-if="!isOutreach">{{ totals.spent }} points spent</span>
        </div>
        <p
            v-if="event.description"
            class="max-w-prose text-sm whitespace-pre-line"
        >
            {{ event.description }}
        </p>

        <section v-if="!isOutreach" class="flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-medium">Booths</h2>
                <Button
                    v-if="can('events.manage')"
                    as-child
                    size="sm"
                    variant="outline"
                >
                    <Link :href="createBooth(event.id)">Add booth</Link>
                </Button>
            </div>
            <ul class="divide-y rounded-xl border bg-card">
                <li
                    v-for="booth in booths"
                    :key="booth.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm"
                >
                    <div>
                        <p class="font-medium wrap-anywhere">
                            {{ booth.name }}
                        </p>
                        <p class="text-muted-foreground">
                            {{
                                booth.merchants.join(', ') || 'No merchant yet'
                            }}
                            · {{ booth.points }} points
                            {{ booth.type === 'game' ? 'given' : 'taken' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge v-if="!booth.is_open" variant="outline"
                            >Closed</Badge
                        >
                        <TintBadge :tint="boothTypeTints[booth.type]">{{
                            boothTypeLabels[booth.type]
                        }}</TintBadge>
                        <template v-if="can('events.manage')">
                            <Button as-child size="sm" variant="outline">
                                <Link :href="showBooth(booth.id)">Open</Link>
                            </Button>
                            <Button as-child size="sm" variant="outline">
                                <Link :href="editBooth(booth.id)">Edit</Link>
                            </Button>
                        </template>
                    </div>
                </li>
                <li
                    v-if="!booths.length"
                    class="px-4 py-6 text-muted-foreground"
                >
                    No booths yet.
                </li>
            </ul>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <section
                v-if="isOutreach && attendances"
                class="flex flex-col gap-3"
            >
                <h2 class="font-medium">Attendance</h2>
                <ul class="divide-y rounded-xl border bg-card">
                    <li
                        v-for="row in attendances.data"
                        :key="row.id"
                        class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                    >
                        <div>
                            <Link
                                :href="showStudent(row.student.id)"
                                class="font-medium hover:underline"
                                >{{ row.student.full_name }}</Link
                            >
                            <p class="text-muted-foreground">
                                {{ row.at
                                }}<template v-if="row.by">
                                    · {{ row.by }}</template
                                >
                            </p>
                        </div>
                        <ConfirmButton
                            v-if="row.can_undo"
                            variant="ghost"
                            size="sm"
                            :action="removeAttendance(row.id)"
                            title="Remove this attendance?"
                            :description="`${row.student.full_name} will no longer be marked present.`"
                            confirm="Remove attendance"
                            >Undo</ConfirmButton
                        >
                    </li>
                    <li
                        v-if="!attendances.data.length"
                        class="px-4 py-6 text-sm text-muted-foreground"
                    >
                        Nobody has been marked present yet.
                    </li>
                </ul>
                <Pagination :page="attendances" />
            </section>

            <section v-if="transactions" class="flex flex-col gap-3">
                <h2 class="font-medium">
                    {{ isOutreach ? 'Points given' : 'Points' }}
                </h2>
                <ul class="divide-y rounded-xl border bg-card">
                    <li
                        v-for="row in transactions.data"
                        :key="row.id"
                        class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                    >
                        <div>
                            <Link
                                :href="showStudent(row.student.id)"
                                class="font-medium hover:underline"
                                >{{ row.student.full_name }}</Link
                            >
                            <p v-if="row.booth">{{ row.booth }}</p>
                            <p class="text-muted-foreground">
                                {{ row.at
                                }}<template v-if="row.by">
                                    · {{ row.by }}</template
                                >
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span
                                class="font-medium tabular-nums"
                                :class="
                                    row.voided &&
                                    'text-muted-foreground line-through'
                                "
                                >{{ row.points > 0 ? '+' : ''
                                }}{{ row.points }}</span
                            >
                            <ConfirmButton
                                v-if="row.can_undo"
                                variant="ghost"
                                size="sm"
                                :action="voidPoints(row.id)"
                                title="Undo these points?"
                                :description="`${row.points > 0 ? '+' : ''}${row.points} points for ${row.student.full_name} will be cancelled.`"
                                confirm="Undo points"
                                >Undo</ConfirmButton
                            >
                        </div>
                    </li>
                    <li
                        v-if="!transactions.data.length"
                        class="px-4 py-6 text-sm text-muted-foreground"
                    >
                        No points yet.
                    </li>
                </ul>
                <Pagination :page="transactions" />
            </section>
        </div>
    </div>
</template>
