<script setup lang="ts">
import type { SkippedRow } from '@/modules/students/types';

defineProps<{ title: string; hint: string; rows: SkippedRow[] }>();
</script>

<template>
    <div v-if="rows.length" class="grid gap-2">
        <div>
            <h3 class="font-medium">{{ title }} ({{ rows.length }})</h3>
            <p class="text-sm text-muted-foreground">{{ hint }}</p>
        </div>
        <!-- Can be focused, so a long list also scrolls with the keyboard. -->
        <ul
            class="max-h-80 divide-y overflow-y-auto rounded-lg border text-sm"
            tabindex="0"
            :aria-label="title"
        >
            <li
                v-for="item in rows"
                :key="item.row"
                class="grid gap-x-4 px-3 py-2 sm:grid-cols-[4.5rem_1fr_2fr]"
            >
                <span class="text-muted-foreground tabular-nums"
                    >Row {{ item.row }}</span
                >
                <span class="font-medium wrap-anywhere">{{
                    item.name || 'No name'
                }}</span>
                <span class="wrap-anywhere">{{ item.message }}</span>
            </li>
        </ul>
    </div>
</template>
