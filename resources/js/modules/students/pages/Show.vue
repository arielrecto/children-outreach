<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ConfirmButton from '@/components/ConfirmButton.vue';
import PageHeader from '@/components/PageHeader.vue';
import StudentPhoto from '@/modules/students/components/StudentPhoto.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import { formatDate } from '@/lib/dates';
import { destroy, edit, idCards, index, qrCode } from '@/routes/students';
import type { StudentDetails } from '@/modules/students/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Students', href: index() }] },
});

type EventRef = { id: number; name: string } | null;

defineProps<{
    student: StudentDetails & {
        age: number | null;
        qr: string | null;
        balance: number;
    };
    year: number;
    yearTotals: { year: number; earned: number; spent: number }[];
    attendances: { id: number; event: EventRef; at: string }[];
    transactions: {
        id: number;
        event: EventRef;
        booth: string | null;
        points: number;
        by: string | null;
        at: string;
        voided: boolean;
        expired: boolean;
    }[];
}>();

const { can } = usePermissions();
</script>

<template>
    <Head :title="student.full_name" />

    <div class="flex flex-col gap-6 p-4">
        <PageHeader
            :title="student.full_name"
            :description="student.student_number"
        >
            <Button v-if="can('students.print-ids')" as-child variant="outline">
                <a
                    :href="idCards({ query: { ids: [student.id] } }).url"
                    target="_blank"
                    >Print ID</a
                >
            </Button>
            <template v-if="can('students.manage')">
                <Button as-child variant="outline">
                    <Link :href="edit(student.id)">Edit</Link>
                </Button>
                <ConfirmButton
                    :action="qrCode(student.id)"
                    title="Replace this QR code?"
                    description="Use this when an ID is lost. The old ID stops working and you need to print a new one. Points stay the same."
                    confirm="Replace QR code"
                    >Replace QR code</ConfirmButton
                >
                <ConfirmButton
                    v-if="!attendances.length && !transactions.length"
                    :action="destroy(student.id)"
                    title="Delete this student?"
                    description="This cannot be undone."
                    confirm="Delete student"
                    >Delete</ConfirmButton
                >
            </template>
        </PageHeader>

        <div class="grid items-start gap-6 lg:grid-cols-3">
            <section class="flex flex-col gap-4 rounded-xl border bg-card p-4">
                <div class="flex gap-4">
                    <StudentPhoto :src="student.photo_url" class="size-28" />
                    <!-- eslint-disable-next-line vue/no-v-html -- SVG made by our server -->
                    <div
                        v-if="student.qr"
                        class="size-28 overflow-hidden rounded-lg border bg-white [&>svg]:size-full"
                        role="img"
                        aria-label="Student QR code"
                        v-html="student.qr"
                    />
                </div>
                <Badge v-if="!student.is_active" variant="destructive"
                    >Inactive</Badge
                >
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                    <template v-if="student.birthdate">
                        <dt class="text-muted-foreground">Birthdate</dt>
                        <dd>
                            {{ formatDate(student.birthdate) }} (age
                            {{ student.age }})
                        </dd>
                    </template>
                    <template v-if="student.gender">
                        <dt class="text-muted-foreground">Gender</dt>
                        <dd class="capitalize">{{ student.gender }}</dd>
                    </template>
                    <template v-if="student.guardian_name">
                        <dt class="text-muted-foreground">Guardian</dt>
                        <dd>{{ student.guardian_name }}</dd>
                    </template>
                    <template v-if="student.guardian_phone">
                        <dt class="text-muted-foreground">Phone</dt>
                        <dd>
                            <a
                                :href="`tel:${student.guardian_phone}`"
                                class="underline"
                                >{{ student.guardian_phone }}</a
                            >
                        </dd>
                    </template>
                    <template v-if="student.address">
                        <dt class="text-muted-foreground">Address</dt>
                        <dd>{{ student.address }}</dd>
                    </template>
                </dl>
            </section>

            <section class="rounded-xl border bg-card lg:col-span-2">
                <div class="border-b p-4">
                    <p class="text-sm text-muted-foreground">
                        Points to spend in {{ year }}
                    </p>
                    <p class="text-3xl font-semibold tabular-nums">
                        {{ student.balance }}
                    </p>
                    <p
                        v-for="total in yearTotals"
                        :key="total.year"
                        class="text-sm text-muted-foreground"
                    >
                        {{ total.year }}: earned {{ total.earned }}, spent
                        {{ total.spent
                        }}<template v-if="total.year < year"
                            >,
                            {{ total.earned - total.spent }} expired</template
                        >
                    </p>
                </div>
                <h2 class="px-4 pt-4 font-medium">Latest points</h2>
                <ul class="divide-y">
                    <li
                        v-for="item in transactions"
                        :key="item.id"
                        class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                        :class="
                            (item.voided || item.expired) &&
                            'text-muted-foreground'
                        "
                    >
                        <div>
                            <p>{{ item.event?.name }}</p>
                            <p v-if="item.booth">{{ item.booth }}</p>
                            <p class="text-muted-foreground">
                                {{ item.at
                                }}<template v-if="item.by">
                                    · {{ item.by }}</template
                                >
                            </p>
                        </div>
                        <span
                            class="font-medium tabular-nums"
                            :class="item.voided && 'line-through'"
                            >{{ item.points > 0 ? '+' : ''
                            }}{{ item.points }}</span
                        >
                    </li>
                    <li
                        v-if="!transactions.length"
                        class="px-4 py-4 text-sm text-muted-foreground"
                    >
                        No points yet.
                    </li>
                </ul>
                <h2 class="border-t px-4 pt-4 font-medium">
                    Latest attendance
                </h2>
                <ul class="divide-y">
                    <li
                        v-for="item in attendances"
                        :key="item.id"
                        class="flex justify-between gap-3 px-4 py-3 text-sm"
                    >
                        <span>{{ item.event?.name }}</span>
                        <span class="text-muted-foreground">{{ item.at }}</span>
                    </li>
                    <li
                        v-if="!attendances.length"
                        class="px-4 py-4 text-sm text-muted-foreground"
                    >
                        No attendance yet.
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
