<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ConfirmButton from '@/components/ConfirmButton.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, destroy, edit, index } from '@/routes/users';
import type { Paginated } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Users', href: index() }] },
});

defineProps<{
    users: Paginated<{
        id: number;
        name: string;
        email: string;
        roles: string[];
        can_edit: boolean;
        is_self: boolean;
    }>;
}>();
</script>

<template>
    <Head title="Users" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeader
            title="Users"
            description="People who can log in, such as teachers."
        >
            <Button as-child><Link :href="create()">Add user</Link></Button>
        </PageHeader>

        <ul class="divide-y rounded-xl border bg-card">
            <li
                v-for="user in users.data"
                :key="user.id"
                class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
            >
                <div>
                    <p class="font-medium">{{ user.name }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ user.email }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Badge
                        v-for="role in user.roles"
                        :key="role"
                        variant="secondary"
                        class="capitalize"
                        >{{ role }}</Badge
                    >
                    <template v-if="user.can_edit">
                        <Button as-child variant="outline" size="sm">
                            <Link :href="edit(user.id)">Edit</Link>
                        </Button>
                        <ConfirmButton
                            v-if="!user.is_self"
                            size="sm"
                            :action="destroy(user.id)"
                            :title="`Delete ${user.name}?`"
                            description="They can no longer log in. Their past scans stay, without their name."
                            confirm="Delete user"
                            >Delete</ConfirmButton
                        >
                    </template>
                </div>
            </li>
        </ul>
        <Pagination :page="users" />
    </div>
</template>
