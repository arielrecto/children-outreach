<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import type { Tint } from '@/lib/tints';
import { tints } from '@/lib/tints';

defineProps<{ tint: Tint }>();
</script>

<template>
    <Badge :class="tints[tint]"><slot /></Badge>
</template>
