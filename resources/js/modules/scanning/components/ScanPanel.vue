<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { newRequestId, sendJson, UnconfirmedError } from '@/lib/http';
import QrCamera from '@/modules/scanning/components/QrCamera.vue';

export type ScanChoice = { itemId?: number; label?: string; points: number };

type ScanResult = {
    status: 'success' | 'info';
    message: string;
    undo_url: string | null;
    student: { full_name: string; student_number: string; balance: number };
};

type LogEntry = ScanResult & { key: number; undone: boolean };

const props = withDefaults(
    defineProps<{
        endpoint: { url: string; method: string };
        /** Shown above the camera, or put before the points: "Give". */
        task: string;
        /** Leave out when the scan has no points, such as attendance. */
        choices?: ScanChoice[];
        maxPoints?: number;
        /** Turn off where the page has its own list with undo buttons. */
        showLog?: boolean;
    }>(),
    { choices: undefined, maxPoints: 1, showLog: true },
);

const emit = defineEmits<{ recorded: [] }>();

const choice = ref<ScanChoice>();
const customPoints = ref('');
const cameraOpen = ref(false);
const busy = ref(false);
const typedId = ref('');
const latest = ref<{ ok: boolean; title: string; detail: string }>();
const log = ref<LogEntry[]>([]);
let nextKey = 0;

// Scans whose reply was lost. Sending one again with the same id is safe: the
// server records it only once.
const unconfirmed = new Map<string, string>();

const customIsValid = computed(() => {
    const value = Number(customPoints.value);

    return Number.isInteger(value) && value >= 1 && value <= props.maxPoints;
});

const heading = computed(() => {
    if (!choice.value) {
        return props.task;
    }

    const points = `${props.task} ${choice.value.points} points`;

    return choice.value.label ? `${choice.value.label}: ${points}` : points;
});

watch(
    () => props.endpoint.url,
    () => {
        cameraOpen.value = false;
        latest.value = undefined;
    },
);

// The chosen item was removed from the list while the camera was open.
watch(
    () => props.choices,
    (choices) => {
        const itemId = choice.value?.itemId;

        if (itemId && !choices?.some((item) => item.itemId === itemId)) {
            cameraOpen.value = false;
        }
    },
);

// After an undo elsewhere on the page, the balance shown here is out of date.
defineExpose({ clearResult: () => (latest.value = undefined) });

function openCamera(selected?: ScanChoice) {
    choice.value = selected;
    latest.value = undefined;
    cameraOpen.value = true;
}

async function submit(id: { code: string } | { student_number: string }) {
    if (busy.value) {
        return false;
    }

    busy.value = true;
    latest.value = undefined;
    const data = {
        ...id,
        ...(choice.value
            ? { item_id: choice.value.itemId, points: choice.value.points }
            : {}),
    };
    const scanKey = JSON.stringify([props.endpoint.url, data]);
    const requestId = unconfirmed.get(scanKey) ?? newRequestId();

    try {
        const result = await sendJson<ScanResult>(props.endpoint, {
            ...data,
            ...(choice.value ? { request_id: requestId } : {}),
        });
        unconfirmed.delete(scanKey);
        latest.value = {
            ok: true,
            title: result.student.full_name,
            detail: `${result.message} · Balance: ${result.student.balance}`,
        };

        if (result.undo_url) {
            log.value.unshift({ ...result, key: nextKey++, undone: false });
            emit('recorded');
        }

        navigator.vibrate?.(100);

        return true;
    } catch (error) {
        const isUnconfirmed = error instanceof UnconfirmedError;

        if (isUnconfirmed) {
            unconfirmed.set(scanKey, requestId);
        } else {
            unconfirmed.delete(scanKey);
        }

        latest.value = {
            ok: false,
            title: isUnconfirmed ? 'Not confirmed' : 'Not recorded',
            detail: (error as Error).message,
        };
        navigator.vibrate?.([100, 80, 100]);

        return false;
    } finally {
        busy.value = false;
    }
}

async function submitTyped() {
    if (await submit({ student_number: typedId.value })) {
        typedId.value = '';
    }
}

async function undo(entry: LogEntry) {
    if (!entry.undo_url || busy.value) {
        return;
    }

    busy.value = true;

    try {
        await sendJson({ url: entry.undo_url, method: 'delete' });
        entry.undone = true;
        latest.value = {
            ok: true,
            title: entry.student.full_name,
            detail: `Undone: ${entry.message}`,
        };
    } catch (error) {
        latest.value = {
            ok: false,
            title: 'Not undone',
            detail: (error as Error).message,
        };
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <template v-if="!cameraOpen">
            <div v-if="choices" class="grid gap-3">
                <p class="text-sm font-medium">
                    {{
                        choices.some(({ label }) => label)
                            ? 'Choose one, or type the points.'
                            : 'How many points?'
                    }}
                    The camera opens next.
                </p>
                <div class="grid grid-cols-3 gap-2">
                    <Button
                        v-for="item in choices"
                        :key="item.itemId ?? item.points"
                        variant="outline"
                        class="h-auto min-h-16 flex-col gap-0 border-transparent bg-tint-yellow text-xl whitespace-normal text-tint-yellow-foreground hover:bg-tint-yellow/70 hover:text-tint-yellow-foreground dark:bg-tint-yellow dark:hover:bg-tint-yellow/70"
                        @click="openCamera(item)"
                    >
                        <span v-if="item.label" class="text-sm wrap-anywhere">{{
                            item.label
                        }}</span>
                        <span>{{ item.points }}</span>
                    </Button>
                </div>
                <form
                    class="flex gap-2"
                    @submit.prevent="
                        customIsValid &&
                        openCamera({ points: Number(customPoints) })
                    "
                >
                    <Input
                        v-model="customPoints"
                        type="number"
                        inputmode="numeric"
                        min="1"
                        :max="maxPoints"
                        step="1"
                        aria-label="Other amount"
                        placeholder="Other amount"
                    />
                    <Button type="submit" :disabled="!customIsValid"
                        >Open camera</Button
                    >
                </form>
            </div>
            <Button v-else size="lg" @click="openCamera()">Open camera</Button>
        </template>

        <div v-else class="flex items-center justify-between gap-2">
            <p class="text-lg font-semibold wrap-anywhere">{{ heading }}</p>
            <Button variant="outline" @click="cameraOpen = false">{{
                choices ? 'Change points' : 'Close camera'
            }}</Button>
        </div>

        <div aria-live="polite" class="empty:hidden">
            <div
                v-if="latest"
                data-test="scan-result"
                class="rounded-xl p-4 text-white"
                :class="latest.ok ? 'bg-green-700' : 'bg-red-700'"
            >
                <p class="text-xl font-semibold">{{ latest.title }}</p>
                <p>{{ latest.detail }}</p>
            </div>
            <p
                v-else-if="cameraOpen"
                class="rounded-xl border bg-card p-4 text-center text-sm text-muted-foreground"
            >
                {{
                    busy
                        ? 'Saving…'
                        : "Point the camera at the QR code on the student's ID."
                }}
            </p>
        </div>

        <template v-if="cameraOpen">
            <QrCamera :paused="busy" @scan="(code) => submit({ code })" />

            <form class="flex gap-2" @submit.prevent="submitTyped">
                <Input
                    v-model="typedId"
                    aria-label="Student ID"
                    placeholder="Or type the student ID"
                    autocomplete="off"
                />
                <Button
                    type="submit"
                    variant="outline"
                    :disabled="busy || !String(typedId).trim()"
                    >Submit</Button
                >
            </form>
        </template>

        <section v-if="showLog && log.length" class="grid gap-2">
            <h2 class="text-sm font-medium">Your recent scans</h2>
            <ul class="divide-y rounded-xl border bg-card">
                <li
                    v-for="entry in log.slice(0, 20)"
                    :key="entry.key"
                    class="flex items-center justify-between gap-3 px-4 py-2 text-sm"
                >
                    <span
                        :class="
                            entry.undone && 'text-muted-foreground line-through'
                        "
                    >
                        <span class="font-medium">{{
                            entry.student.full_name
                        }}</span>
                        · {{ entry.message }}
                    </span>
                    <Button
                        v-if="!entry.undone"
                        variant="ghost"
                        size="sm"
                        :disabled="busy"
                        @click="undo(entry)"
                        >Undo</Button
                    >
                </li>
            </ul>
        </section>
    </div>
</template>
