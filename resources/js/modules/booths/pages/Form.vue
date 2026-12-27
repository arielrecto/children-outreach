<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import ConfirmButton from '@/components/ConfirmButton.vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { BoothType } from '@/modules/booths/types';
import { destroy, index, update } from '@/routes/booths';
import { show as showEvent } from '@/routes/events';
import { store } from '@/routes/events/booths';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Booths', href: index() }] },
});

const props = defineProps<{
    event: { id: number; name: string };
    booth: {
        id: number;
        name: string;
        type: BoothType;
        is_open: boolean;
        merchants: number[];
        can_delete: boolean;
    } | null;
    merchants: { id: number; name: string }[];
}>();

const form = useForm({
    type: (props.booth?.type ?? 'food') as string,
    name: props.booth?.name ?? '',
    status: props.booth?.is_open === false ? 'closed' : 'open',
    merchants: props.booth?.merchants ?? [],
});

const merchantError = () =>
    Object.entries(form.errors).find(([key]) =>
        key.startsWith('merchants'),
    )?.[1];

function submit() {
    form.transform(({ status, ...data }) => ({
        ...data,
        is_open: status === 'open',
    })).submit(props.booth ? update(props.booth.id) : store(props.event.id));
}
</script>

<template>
    <Head :title="booth ? 'Edit booth' : 'Add booth'" />

    <form
        class="flex w-full max-w-xl flex-col gap-5 p-4"
        @submit.prevent="submit"
    >
        <PageHeader
            :title="booth ? `Edit ${booth.name}` : 'Add booth'"
            :description="event.name"
        >
            <ConfirmButton
                v-if="booth?.can_delete"
                :action="destroy(booth.id)"
                title="Delete this booth?"
                description="This cannot be undone."
                confirm="Delete booth"
                >Delete</ConfirmButton
            >
        </PageHeader>

        <div class="grid gap-2">
            <Label for="type">Type</Label>
            <NativeSelect id="type" v-model="form.type">
                <option value="food">Food (students spend points)</option>
                <option value="items">Items (students spend points)</option>
                <option value="game">Game (students win points)</option>
            </NativeSelect>
            <InputError :message="form.errors.type" />
        </div>
        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input id="name" v-model="form.name" required />
            <InputError :message="form.errors.name" />
        </div>
        <fieldset class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">Merchants</legend>
            <label
                v-for="merchant in merchants"
                :key="merchant.id"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="form.merchants"
                    type="checkbox"
                    class="size-4 accent-primary"
                    :value="merchant.id"
                />
                {{ merchant.name }}
            </label>
            <p v-if="!merchants.length" class="text-sm text-muted-foreground">
                No user has a role that can run booths yet. Give someone the
                merchant role on the Users page, then choose them here.
            </p>
            <InputError :message="merchantError()" />
        </fieldset>
        <div v-if="booth" class="grid gap-2">
            <Label for="status">Status</Label>
            <NativeSelect id="status" v-model="form.status">
                <option value="open">Open</option>
                <option value="closed">Closed (no more scanning)</option>
            </NativeSelect>
        </div>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">Save</Button>
            <Button as-child variant="outline">
                <Link :href="showEvent(event.id)">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
