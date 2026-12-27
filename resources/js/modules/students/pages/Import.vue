<script setup lang="ts">
import { Head, Link, useHttp } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import TintBadge from '@/components/TintBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import SkippedRows from '@/modules/students/components/SkippedRows.vue';
import { index } from '@/routes/students';
import { check, store, template } from '@/routes/students/import';
import type { SkippedRow } from '@/modules/students/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Students', href: index() }] },
});

const props = defineProps<{ maxBytes: number; maxRows: number }>();

type Skipped = {
    duplicates: SkippedRow[];
    problems: SkippedRow[];
    ignored: string[];
};
type Preview = Skipped & {
    ready: number;
    sample: { row: number; name: string; birthdate: string | null }[];
};
type Result = Skipped & { added: number };

const form = useHttp({ file: null as File | null });
const picker = ref<HTMLInputElement>();
const preview = ref<Preview | null>(null);
const result = ref<Result | null>(null);

const report = computed(() => result.value ?? preview.value);
const maxSize = `${Math.round((props.maxBytes / 1024 / 1024) * 10) / 10} MB`;
const tooBig = `This file is too big. The limit is ${maxSize}.`;
const students = (count: number) =>
    `${count} ${count === 1 ? 'student' : 'students'}`;

/** Send the file, and show any failure below the file button. */
async function send<T>(action: { url: string; method: 'post' }) {
    let message = 'Something went wrong. Please choose the file again.';

    try {
        return (await form.submit(action, {
            onHttpException: ({ status }) => {
                if (status === 413) {
                    message = tooBig;
                } else if (status === 401 || status === 419) {
                    message =
                        'You were logged out. Reload the page and log in.';
                } else if (status === 403) {
                    message = 'You are not allowed to import students.';
                }
            },
            onNetworkError: () => {
                // Also when the file was saved again after it was chosen.
                message =
                    'We could not send the file. Check your connection, then choose the file again. Students are never added twice.';
            },
        })) as T | undefined;
    } catch {
        form.setError('file', message);
    }
}

async function choose(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    // So the same file can be chosen again after a correction.
    input.value = '';

    if (!file || form.processing) {
        return;
    }

    form.clearErrors();
    form.file = file;
    preview.value = null;
    result.value = null;

    if (file.size > props.maxBytes) {
        form.setError('file', tooBig);

        return;
    }

    preview.value = (await send<Preview>(check())) ?? null;
}

async function save() {
    if (form.processing) {
        return;
    }

    result.value = (await send<Result>(store())) ?? null;
    // After an error too: the file must be checked again.
    preview.value = null;
}
</script>

<template>
    <Head title="Import students" />

    <div class="flex w-full max-w-3xl flex-col gap-4 p-4">
        <PageHeader
            title="Import students"
            description="Add many students at once from an Excel or CSV file."
        />

        <section class="grid gap-3 rounded-xl border bg-card p-4">
            <h2 class="font-medium">1. Fill in the file</h2>
            <p class="text-sm">
                Use our template, or your own list with the same column names.
                Put one student on each row.
            </p>
            <div>
                <Button as-child variant="outline">
                    <a :href="template().url">Download template</a>
                </Button>
            </div>
            <dl
                class="grid gap-x-4 text-sm sm:grid-cols-[auto_1fr] sm:gap-y-1 [&>dd]:mb-2 sm:[&>dd]:mb-0 [&>dt]:text-muted-foreground"
            >
                <dt>First name, Last name</dt>
                <dd>Needed for every student. The rest can be empty.</dd>
                <dt>Birthdate</dt>
                <dd>
                    An Excel date, 2018-03-25, or 3/25/2018 with the month first
                </dd>
                <dt>Gender</dt>
                <dd>Male or female, M or F, boy or girl</dd>
                <dt>Guardian phone</dt>
                <dd>For example 0917 123 4567</dd>
            </dl>
        </section>

        <section class="grid gap-3 rounded-xl border bg-card p-4">
            <h2 class="font-medium">2. Choose the file</h2>
            <p class="text-sm text-muted-foreground">
                Excel (.xlsx) or CSV, up to {{ maxRows }} students and
                {{ maxSize }}. Nothing is added yet.
            </p>
            <input
                ref="picker"
                type="file"
                accept=".xlsx,.csv"
                class="hidden"
                aria-label="Student file"
                @change="choose"
            />
            <div class="flex flex-wrap items-center gap-3">
                <Button
                    :variant="report ? 'outline' : 'default'"
                    :disabled="form.processing"
                    @click="picker?.click()"
                    >{{
                        form.file ? 'Choose another file' : 'Choose file'
                    }}</Button
                >
                <span v-if="form.file" class="text-sm wrap-anywhere">{{
                    form.file.name
                }}</span>
            </div>
            <p
                v-if="form.processing && !preview"
                class="text-sm text-muted-foreground"
                role="status"
            >
                Checking the file...
            </p>
            <InputError :message="form.errors.file" role="alert" />
        </section>

        <section
            v-if="report"
            class="grid gap-4 rounded-xl border bg-card p-4"
            aria-live="polite"
        >
            <div class="grid gap-3">
                <h2 class="font-medium">
                    {{
                        result
                            ? `Done. ${students(result.added)} added.`
                            : '3. Check and add'
                    }}
                </h2>
                <div class="flex flex-wrap gap-2">
                    <TintBadge v-if="result" tint="green"
                        >{{ result.added }} added</TintBadge
                    >
                    <TintBadge v-else-if="preview" tint="green"
                        >{{ preview.ready }} ready to add</TintBadge
                    >
                    <TintBadge v-if="report.duplicates.length" tint="yellow"
                        >{{ report.duplicates.length }} already in the system or
                        repeated</TintBadge
                    >
                    <TintBadge v-if="report.problems.length" tint="coral"
                        >{{ report.problems.length }} with problems</TintBadge
                    >
                </div>
                <p v-if="report.ignored.length" class="text-sm wrap-anywhere">
                    Columns we did not use: {{ report.ignored.join(', ') }}
                </p>
            </div>

            <div v-if="preview?.sample.length" class="grid gap-2 text-sm">
                <p>
                    Please check that the names and birthdates look right. These
                    are the first {{ preview.sample.length }}:
                </p>
                <ul class="divide-y rounded-lg border">
                    <li
                        v-for="item in preview.sample"
                        :key="item.row"
                        class="flex justify-between gap-4 px-3 py-2"
                    >
                        <span class="font-medium wrap-anywhere">{{
                            item.name
                        }}</span>
                        <span class="shrink-0 text-muted-foreground">{{
                            item.birthdate
                                ? formatDate(item.birthdate)
                                : 'No birthdate'
                        }}</span>
                    </li>
                </ul>
            </div>

            <div v-if="preview" class="grid gap-2">
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="preview.ready"
                        :disabled="form.processing"
                        @click="save"
                        >{{
                            form.processing
                                ? 'Adding...'
                                : `Add ${students(preview.ready)}`
                        }}</Button
                    >
                    <Button as-child variant="outline">
                        <Link :href="index()">Cancel</Link>
                    </Button>
                </div>
                <p v-if="!preview.ready" class="text-sm text-muted-foreground">
                    There is no new student to add.
                </p>
                <p
                    v-else-if="
                        preview.problems.length || preview.duplicates.length
                    "
                    class="text-sm text-muted-foreground"
                >
                    The rows listed below are skipped.
                </p>
            </div>
            <div v-else>
                <Button as-child>
                    <Link :href="index()">See all students</Link>
                </Button>
            </div>

            <SkippedRows
                title="With problems"
                hint="Fix these rows in your file, save it, and choose it again. Students who were added are not added twice."
                :rows="report.problems"
            />
            <SkippedRows
                title="Already in the system or repeated"
                hint="These students are not added again."
                :rows="report.duplicates"
            />
        </section>
    </div>
</template>
