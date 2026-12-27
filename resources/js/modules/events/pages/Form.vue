<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { index, show, store, update } from '@/routes/events';
import type { OutreachEvent } from '@/modules/events/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Events', href: index() }] },
});

const props = defineProps<{
    event: OutreachEvent | null;
    today: string;
    date?: string | null;
}>();

const { can } = usePermissions();

const form = useForm({
    type: (props.event?.type ?? 'outreach') as string,
    name: props.event?.name ?? '',
    event_date: props.event?.event_date ?? props.date ?? props.today,
    location: props.event?.location ?? '',
    description: props.event?.description ?? '',
    status: props.event?.is_open === false ? 'closed' : 'open',
});

function submit() {
    form.transform(({ status, ...data }) => ({
        ...data,
        is_open: status === 'open',
    })).submit(props.event ? update(props.event.id) : store());
}
</script>

<template>
    <Head :title="event ? 'Edit event' : 'Add event'" />

    <form
        class="flex w-full max-w-xl flex-col gap-5 p-4"
        @submit.prevent="submit"
    >
        <PageHeader :title="event ? `Edit ${event.name}` : 'Add event'" />

        <div class="grid gap-2">
            <Label for="type">Type</Label>
            <NativeSelect id="type" v-model="form.type">
                <option value="outreach">
                    Outreach (attendance and earning points)
                </option>
                <option value="bazaar">Bazaar (spending points)</option>
            </NativeSelect>
            <InputError :message="form.errors.type" />
        </div>
        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input id="name" v-model="form.name" required />
            <InputError :message="form.errors.name" />
        </div>
        <div class="grid gap-2">
            <Label for="event_date">Date</Label>
            <Input
                id="event_date"
                v-model="form.event_date"
                type="date"
                :min="can('events.manage') ? undefined : today"
                required
            />
            <p class="text-sm text-muted-foreground">
                Scanning is possible from this date until the event is closed.
            </p>
            <InputError :message="form.errors.event_date" />
        </div>
        <div class="grid gap-2">
            <Label for="location">Location</Label>
            <Input id="location" v-model="form.location" />
            <InputError :message="form.errors.location" />
        </div>
        <div class="grid gap-2">
            <Label for="description">Notes</Label>
            <textarea
                id="description"
                v-model="form.description"
                rows="3"
                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
            />
            <InputError :message="form.errors.description" />
        </div>
        <div v-if="event" class="grid gap-2">
            <Label for="status">Status</Label>
            <NativeSelect id="status" v-model="form.status">
                <option value="open">Open</option>
                <option value="closed">Closed (no more scanning)</option>
            </NativeSelect>
        </div>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">Save</Button>
            <Button as-child variant="outline">
                <Link :href="event ? show(event.id) : index()">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
