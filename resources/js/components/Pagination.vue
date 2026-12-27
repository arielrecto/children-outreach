<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

defineProps<{ page: Paginated<unknown> }>();
</script>

<template>
    <nav
        v-if="page.last_page > 1"
        class="flex items-center justify-between gap-2 text-sm"
        aria-label="Pages"
    >
        <span class="text-muted-foreground"
            >Page {{ page.current_page }} of {{ page.last_page }}</span
        >
        <div class="flex gap-2">
            <Button v-if="page.prev_page_url" as-child variant="outline">
                <Link :href="page.prev_page_url" preserve-scroll>Previous</Link>
            </Button>
            <Button v-if="page.next_page_url" as-child variant="outline">
                <Link :href="page.next_page_url" preserve-scroll>Next</Link>
            </Button>
        </div>
    </nav>
</template>
