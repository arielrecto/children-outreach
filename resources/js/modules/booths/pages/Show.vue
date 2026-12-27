<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, useTemplateRef } from 'vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import TintBadge from '@/components/TintBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { BoothType } from '@/modules/booths/types';
import { boothTypeLabels, boothTypeTints } from '@/modules/booths/types';
import ScanPanel from '@/modules/scanning/components/ScanPanel.vue';
import { balance, index, scan } from '@/routes/booths';
import { destroy as removeItem, store as addItem } from '@/routes/booths/items';
import { destroy as undoPoints } from '@/routes/point-transactions';
import type { Paginated } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Booths', href: index() }] },
});

const props = defineProps<{
    booth: {
        id: number;
        name: string;
        type: BoothType;
        gives_points: boolean;
        can_scan: boolean;
        event: { id: number; name: string; event_date: string };
    };
    items: { id: number; name: string; points: number }[];
    maxPoints: number;
    totals: { points: number; scans: number };
    transactions: Paginated<{
        id: number;
        student: string | null;
        item: string | null;
        points: number;
        by: string | null;
        at: string;
        voided: boolean;
        can_undo: boolean;
    }>;
}>();

const scanner = useTemplateRef('scanner');
const mode = ref<'points' | 'balance'>('points');
const endpoint = computed(() =>
    mode.value === 'points' ? scan(props.booth.id) : balance(props.booth.id),
);
const verb = computed(() => (props.booth.gives_points ? 'Give' : 'Take'));
const choices = computed(() =>
    props.items.map(({ id, name, points }) => ({
        itemId: id,
        label: name,
        points,
    })),
);

const form = useForm({ name: '', points: '' });

function add() {
    form.submit(addItem(props.booth.id), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function refresh() {
    router.reload({ only: ['totals', 'transactions'] });
}
</script>

<template>
    <Head :title="booth.name" />

    <div class="mx-auto flex w-full max-w-xl flex-col gap-6 p-4">
        <PageHeader :title="booth.name" :description="booth.event.name">
            <TintBadge :tint="boothTypeTints[booth.type]">{{
                boothTypeLabels[booth.type]
            }}</TintBadge>
        </PageHeader>

        <template v-if="booth.can_scan">
            <div
                class="grid grid-cols-2 gap-2"
                role="group"
                aria-label="What to do"
            >
                <Button
                    size="lg"
                    :variant="mode === 'points' ? 'default' : 'outline'"
                    :aria-pressed="mode === 'points'"
                    @click="mode = 'points'"
                    >{{ verb }} points</Button
                >
                <Button
                    size="lg"
                    :variant="mode === 'balance' ? 'default' : 'outline'"
                    :aria-pressed="mode === 'balance'"
                    @click="mode = 'balance'"
                    >Check balance</Button
                >
            </div>
            <ScanPanel
                ref="scanner"
                :endpoint="endpoint"
                :task="mode === 'points' ? verb : 'Check balance'"
                :choices="mode === 'points' ? choices : undefined"
                :max-points="maxPoints"
                :show-log="false"
                @recorded="refresh"
            />
        </template>
        <p
            v-else
            class="rounded-xl border bg-card p-4 text-center text-sm text-muted-foreground"
        >
            Scanning is off: the bazaar has not started, or this booth or the
            bazaar is closed. You can still set up the list below.
        </p>

        <section class="grid gap-3">
            <h2 class="font-medium">
                {{ booth.gives_points ? 'Prizes' : 'Prices' }}
            </h2>
            <ul v-if="items.length" class="divide-y rounded-xl border bg-card">
                <li
                    v-for="item in items"
                    :key="item.id"
                    class="flex items-center justify-between gap-3 px-4 py-2 text-sm"
                >
                    <span class="wrap-anywhere">{{ item.name }}</span>
                    <span class="flex shrink-0 items-center gap-2">
                        <span class="tabular-nums"
                            >{{ item.points }} points</span
                        >
                        <ConfirmButton
                            variant="ghost"
                            size="sm"
                            :action="
                                removeItem({
                                    booth: booth.id,
                                    item: item.id,
                                })
                            "
                            :title="`Remove ${item.name}?`"
                            description="To change the points, remove it and add it again. Past scans stay as they are."
                            confirm="Remove"
                            >Remove</ConfirmButton
                        >
                    </span>
                </li>
            </ul>
            <form class="grid gap-2" @submit.prevent="add">
                <div class="flex gap-2">
                    <Input
                        v-model="form.name"
                        required
                        maxlength="100"
                        :aria-label="
                            booth.gives_points ? 'Prize name' : 'Item name'
                        "
                        :placeholder="
                            booth.gives_points
                                ? 'Prize, such as First place'
                                : 'Item, such as Burger'
                        "
                    />
                    <Input
                        v-model="form.points"
                        type="number"
                        inputmode="numeric"
                        min="1"
                        :max="maxPoints"
                        step="1"
                        required
                        class="w-24 shrink-0"
                        aria-label="Points"
                        placeholder="Points"
                    />
                    <Button
                        type="submit"
                        variant="outline"
                        :disabled="form.processing"
                        >Add</Button
                    >
                </div>
                <InputError :message="form.errors.name" />
                <InputError :message="form.errors.points" />
            </form>
        </section>

        <section class="grid gap-3">
            <div class="flex items-baseline justify-between gap-2">
                <h2 class="font-medium">Latest scans</h2>
                <p class="text-sm text-muted-foreground">
                    {{ totals.points }} points
                    {{ booth.gives_points ? 'given' : 'taken' }} in
                    {{ totals.scans }}
                    {{ totals.scans === 1 ? 'scan' : 'scans' }}
                </p>
            </div>
            <ul class="divide-y rounded-xl border bg-card">
                <li
                    v-for="row in transactions.data"
                    :key="row.id"
                    class="flex items-center justify-between gap-3 px-4 py-2 text-sm"
                >
                    <div>
                        <p class="font-medium">{{ row.student }}</p>
                        <p class="text-muted-foreground">
                            {{
                                [row.item, row.at, row.by]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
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
                            :action="undoPoints(row.id)"
                            title="Undo this scan?"
                            :description="
                                row.points > 0
                                    ? `${row.student} will lose these ${row.points} points.`
                                    : `${row.student} will get ${-row.points} points back.`
                            "
                            confirm="Undo scan"
                            @done="scanner?.clearResult()"
                            >Undo</ConfirmButton
                        >
                    </div>
                </li>
                <li
                    v-if="!transactions.data.length"
                    class="px-4 py-6 text-sm text-muted-foreground"
                >
                    No scans yet.
                </li>
            </ul>
            <Pagination :page="transactions" />
        </section>
    </div>
</template>
