<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import TintBadge from '@/components/TintBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import type { BoothType } from '@/modules/booths/types';
import { boothTypeLabels, boothTypeTints } from '@/modules/booths/types';
import { index, show } from '@/routes/booths';
import type { Paginated } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Booths', href: index() }] },
});

defineProps<{
    booths: Paginated<{
        id: number;
        name: string;
        type: BoothType;
        can_scan: boolean;
        event: { id: number; name: string; event_date: string };
        merchants: string[];
    }>;
}>();
</script>

<template>
    <Head title="Booths" />

    <div class="flex flex-col gap-4 p-4">
        <PageHeader
            title="Booths"
            description="Food and item booths take points. Game booths give points."
        />

        <ul class="divide-y rounded-xl border bg-card">
            <li
                v-for="booth in booths.data"
                :key="booth.id"
                class="flex items-center justify-between gap-3 px-4 py-3"
            >
                <div>
                    <p class="font-medium wrap-anywhere">{{ booth.name }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ booth.event.name }},
                        {{ formatDate(booth.event.event_date)
                        }}<template v-if="booth.merchants.length">
                            · {{ booth.merchants.join(', ') }}</template
                        >
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <Badge v-if="!booth.can_scan" variant="outline"
                        >Not open</Badge
                    >
                    <TintBadge :tint="boothTypeTints[booth.type]">{{
                        boothTypeLabels[booth.type]
                    }}</TintBadge>
                    <Button as-child size="sm" variant="outline">
                        <Link :href="show(booth.id)">Open</Link>
                    </Button>
                </div>
            </li>
            <li
                v-if="!booths.data.length"
                class="px-4 py-8 text-center text-sm text-muted-foreground"
            >
                No booths yet. An admin adds booths on the bazaar's page and
                chooses who runs them.
            </li>
        </ul>
        <Pagination :page="booths" />
    </div>
</template>
