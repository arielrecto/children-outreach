<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/users';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Users', href: index() }] },
});

const props = defineProps<{
    user: { id: number; name: string; email: string; roles: string[] } | null;
    roles: string[];
}>();

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    password: '',
    roles: props.user?.roles ?? [],
});

function submit() {
    form.submit(props.user ? update(props.user.id) : store());
}
</script>

<template>
    <Head :title="user ? 'Edit user' : 'Add user'" />

    <form
        class="flex w-full max-w-xl flex-col gap-5 p-4"
        @submit.prevent="submit"
    >
        <PageHeader :title="user ? `Edit ${user.name}` : 'Add user'" />

        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input id="name" v-model="form.name" required autocomplete="off" />
            <InputError :message="form.errors.name" />
        </div>
        <div class="grid gap-2">
            <Label for="email">Email address</Label>
            <Input
                id="email"
                v-model="form.email"
                type="email"
                required
                autocomplete="off"
            />
            <InputError :message="form.errors.email" />
        </div>
        <div class="grid gap-2">
            <Label for="password">{{
                user ? 'New password (leave empty to keep)' : 'Password'
            }}</Label>
            <PasswordInput
                id="password"
                v-model="form.password"
                :required="!user"
                autocomplete="new-password"
            />
            <p v-if="user" class="text-sm text-muted-foreground">
                A new password logs them out everywhere and removes their
                passkeys.
            </p>
            <InputError :message="form.errors.password" />
        </div>
        <fieldset class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">Roles</legend>
            <label
                v-for="role in roles"
                :key="role"
                class="flex items-center gap-2 text-sm capitalize"
            >
                <input
                    v-model="form.roles"
                    type="checkbox"
                    class="size-4 accent-primary"
                    :value="role"
                />
                {{ role }}
            </label>
            <InputError :message="form.errors.roles" />
        </fieldset>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">Save</Button>
            <Button as-child variant="outline">
                <Link :href="index()">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
