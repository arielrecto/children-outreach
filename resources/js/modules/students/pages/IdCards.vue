<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import StudentPhoto from '@/modules/students/components/StudentPhoto.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import type { StudentRef } from '@/modules/students/types';
import type { Paginated } from '@/types';

defineProps<{
    cards: Paginated<StudentRef & { photo_url: string | null; qr: string }>;
}>();

const page = usePage();
const print = () => window.print();
</script>

<template>
    <Head title="Student IDs" />

    <div class="toolbar">
        <p>
            {{ cards.total }} {{ cards.total === 1 ? 'ID' : 'IDs' }} · A4 paper,
            10 per page. Print at 100% scale.
        </p>
        <Button :disabled="!cards.total" @click="print">Print</Button>
    </div>

    <div v-if="cards.last_page > 1" class="toolbar">
        <p>Print each batch of 100 separately.</p>
        <Pagination :page="cards" />
    </div>

    <main class="sheet">
        <article v-for="card in cards.data" :key="card.id" class="id-card">
            <header>{{ page.props.name }}</header>
            <div class="body">
                <div class="who">
                    <StudentPhoto :src="card.photo_url" class="photo" />
                    <p
                        class="name"
                        :class="{ long: card.full_name.length > 28 }"
                    >
                        {{ card.full_name }}
                    </p>
                    <p class="number">{{ card.student_number }}</p>
                </div>
                <!-- eslint-disable-next-line vue/no-v-html -- SVG made by our server -->
                <div class="qr" v-html="card.qr" />
            </div>
        </article>
    </main>
</template>

<style scoped>
.toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    max-width: 200mm;
    margin: 0 auto;
    padding: 1rem;
    font-size: 0.875rem;
}

.sheet {
    display: grid;
    grid-template-columns: repeat(auto-fill, 85.6mm);
    justify-content: center;
    gap: 3mm 6mm;
    max-width: 190mm;
    margin: 0 auto;
    padding-bottom: 2rem;
}

/* The size of a bank card, so IDs fit standard holders. */
.id-card {
    display: flex;
    flex-direction: column;
    width: 85.6mm;
    height: 54mm;
    overflow: hidden;
    border: 0.3mm solid #8fb4e8;
    border-radius: 3mm;
    background: #fff;
    color: #0f172a;
    break-inside: avoid;
    print-color-adjust: exact;
    -webkit-print-color-adjust: exact;
}

.id-card header {
    flex: none;
    padding: 1.8mm 4mm;
    background: #1d5fc4;
    color: #fff;
    font-size: 3.6mm;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.body {
    display: flex;
    flex: 1;
    align-items: center;
    justify-content: space-between;
    gap: 2mm;
    min-height: 0;
    padding: 2mm 2mm 2mm 4mm;
}

.who {
    min-width: 0;
}

.photo {
    width: 19mm;
    height: 19mm;
    background: #fdeeb5;
    color: #7a5200;
}

.name {
    display: -webkit-box;
    margin-top: 1.5mm;
    overflow: hidden;
    font-size: 4mm;
    font-weight: 600;
    line-height: 1.15;
    overflow-wrap: anywhere;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
}

.name.long {
    font-size: 3.2mm;
    -webkit-line-clamp: 4;
}

.number {
    margin-top: 1mm;
    font-size: 3.2mm;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

.qr {
    flex: none;
    width: 40mm;
    height: 40mm;
}

.qr :deep(svg) {
    width: 100%;
    height: 100%;
}

@media print {
    .toolbar {
        display: none;
    }

    .sheet {
        grid-template-columns: repeat(2, 85.6mm);
        padding: 0;
    }
}
</style>

<style>
@page {
    size: A4;
    margin: 6mm;
}

@media print {
    html,
    body {
        background: #fff !important;
    }
}
</style>
