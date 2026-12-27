<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ConfirmButton from '@/components/ConfirmButton.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { create, destroy, edit, index } from '@/routes/roles';
import type { PermissionOption } from '@/modules/access/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Roles', href: index() }] },
});

defineProps<{
    roles: {
        id: number;
        name: string;
        permissions: string[];
        users_count: number;
        locked: boolean;
        can_edit: boolean;
    }[];
    permissions: PermissionOption[];
}>();
</script>

<template>
    <Head title="Roles" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeader
            title="Roles"
            description="What each kind of user is allowed to do."
        >
            <Button as-child><Link :href="create()">Add role</Link></Button>
        </PageHeader>

        <div class="grid items-start gap-4 md:grid-cols-2">
            <section
                v-for="role in roles"
                :key="role.id"
                class="flex flex-col gap-3 rounded-xl border bg-card p-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-medium capitalize">{{ role.name }}</h2>
                        <p class="text-sm text-muted-foreground">
                            {{ role.users_count }}
                            {{ role.users_count === 1 ? 'user' : 'users' }}
                        </p>
                    </div>
                    <div v-if="role.can_edit" class="flex gap-2">
                        <Button as-child variant="outline" size="sm">
                            <Link :href="edit(role.id)">Edit</Link>
                        </Button>
                        <ConfirmButton
                            v-if="!role.users_count"
                            size="sm"
                            :action="destroy(role.id)"
                            title="Delete this role?"
                            description="This cannot be undone."
                            confirm="Delete role"
                            >Delete</ConfirmButton
                        >
                    </div>
                </div>
                <p v-if="role.locked" class="text-sm">
                    Can do everything. This role cannot be changed.
                </p>
                <ul v-else class="list-disc pl-5 text-sm">
                    <li
                        v-for="permission in permissions.filter(({ name }) =>
                            role.permissions.includes(name),
                        )"
                        :key="permission.name"
                    >
                        {{ permission.label }}
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
