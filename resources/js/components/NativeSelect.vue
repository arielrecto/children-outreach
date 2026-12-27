<script setup lang="ts">
const model = defineModel<string>({ required: true });
</script>

<template>
    <select
        v-model="model"
        class="h-9 w-full rounded-md border border-input bg-background px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
    >
        <slot />
    </select>
</template>
