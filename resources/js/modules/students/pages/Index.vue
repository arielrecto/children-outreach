<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StudentPhoto from '@/modules/students/components/StudentPhoto.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermissions } from '@/composables/usePermissions';
import { create, idCards, index, show } from '@/routes/students';
import { create as importStudents } from '@/routes/students/import';
import type { StudentRef } from '@/modules/students/types';
import type { Paginated } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Students', href: index() }] },
});

const props = defineProps<{
    filters: { search: string; status: string };
    students: Paginated<
        StudentRef & {
            photo_url: string | null;
            guardian_name: string | null;
            balance: number;
        }
    >;
}>();

const { can } = usePermissions();
const search = ref(props.filters.search);
const status = ref(props.filters.status);
// Kept while changing pages, so IDs can be picked from several of them.
const selected = ref<number[]>([]);
const canPrint = computed(() => can('students.print-ids'));

function filter() {
    router.get(
        index().url,
        { search: search.value || undefined, status: status.value },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <Head title="Students" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeader title="Students" :description="`${students.total} found`">
            <template v-if="canPrint">
                <Button v-if="selected.length" as-child variant="outline">
                    <a
                        :href="idCards({ query: { ids: selected } }).url"
                        target="_blank"
                        >Print {{ selected.length }} selected</a
                    >
                </Button>
                <Button v-else as-child variant="outline">
                    <a :href="idCards().url" target="_blank"
                        >Print all active IDs</a
                    >
                </Button>
            </template>
            <template v-if="can('students.create')">
                <Button as-child variant="outline">
                    <Link :href="importStudents()">Import</Link>
                </Button>
                <Button as-child>
                    <Link :href="create()">Add student</Link>
                </Button>
            </template>
        </PageHeader>

        <form class="flex flex-wrap gap-2" @submit.prevent="filter">
            <Input
                v-model="search"
                type="search"
                class="max-w-sm min-w-40 flex-1"
                placeholder="Name or student ID"
                aria-label="Search students"
            />
            <div class="w-32">
                <NativeSelect
                    v-model="status"
                    aria-label="Status"
                    @change="filter"
                >
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </NativeSelect>
            </div>
            <Button type="submit" variant="outline">Search</Button>
        </form>

        <div class="overflow-x-auto rounded-xl border bg-card">
            <table class="w-full text-sm">
                <thead class="border-b text-left text-muted-foreground">
                    <tr>
                        <th v-if="canPrint" class="w-10 py-3 pl-4">
                            <span class="sr-only">Select to print</span>
                        </th>
                        <th class="px-4 py-3 font-medium">Student</th>
                        <th class="hidden px-4 py-3 font-medium md:table-cell">
                            Guardian
                        </th>
                        <th class="px-4 py-3 text-right font-medium">Points</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="student in students.data" :key="student.id">
                        <td v-if="canPrint" class="py-3 pl-4">
                            <input
                                v-model="selected"
                                type="checkbox"
                                class="size-4 accent-primary"
                                :value="student.id"
                                :aria-label="`Select ${student.full_name}`"
                            />
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <StudentPhoto
                                    :src="student.photo_url"
                                    class="size-10"
                                />
                                <div>
                                    <Link
                                        :href="show(student.id)"
                                        class="font-medium wrap-anywhere hover:underline"
                                        >{{ student.full_name }}</Link
                                    >
                                    <p class="text-muted-foreground">
                                        {{ student.student_number }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            {{ student.guardian_name }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ student.balance }}
                        </td>
                    </tr>
                    <tr v-if="!students.data.length">
                        <td
                            colspan="4"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            No students found.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :page="students" />
    </div>
</template>
