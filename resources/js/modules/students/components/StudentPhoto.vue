<script setup lang="ts">
import { UserRound } from '@lucide/vue';

defineProps<{ src: string | null }>();
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center overflow-hidden rounded-lg bg-tint-yellow text-tint-yellow-foreground"
    >
        <img v-if="src" :src="src" alt="" class="size-full object-cover" />
        <UserRound v-else class="size-1/2" aria-hidden="true" />
    </span>
</template>
