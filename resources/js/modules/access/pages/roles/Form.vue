<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/roles';
import type { PermissionOption } from '@/modules/access/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Roles', href: index() }] },
});

const props = defineProps<{
    role: { id: number; name: string; permissions: string[] } | null;
    permissions: PermissionOption[];
}>();

const form = useForm({
    name: props.role?.name ?? '',
    permissions: props.role?.permissions ?? [],
});

function submit() {
    form.transform((data) => ({
        ...data,
        name: data.name.trim().toLowerCase(),
    })).submit(props.role ? update(props.role.id) : store());
}
</script>

<template>
    <Head :title="role ? 'Edit role' : 'Add role'" />

    <form
        class="flex w-full max-w-xl flex-col gap-5 p-4"
        @submit.prevent="submit"
    >
        <PageHeader :title="role ? 'Edit role' : 'Add role'" />

        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input id="name" v-model="form.name" required />
            <InputError :message="form.errors.name" />
        </div>
        <fieldset class="grid gap-3">
            <legend class="mb-2 text-sm font-medium">Allowed to</legend>
            <label
                v-for="permission in permissions"
                :key="permission.name"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="form.permissions"
                    type="checkbox"
                    class="size-4 accent-primary"
                    :value="permission.name"
                />
                {{ permission.label }}
            </label>
            <InputError :message="form.errors.permissions" />
        </fieldset>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">Save</Button>
            <Button as-child variant="outline">
                <Link :href="index()">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
