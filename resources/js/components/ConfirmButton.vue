<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { ButtonVariants } from '@/components/ui/button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { toast } from 'vue-sonner';

const props = withDefaults(
    defineProps<{
        action: { url: string; method: 'post' | 'delete' };
        title: string;
        description: string;
        confirm: string;
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
        // A prop, not an event: the button may be gone by the time the page
        // has updated, and a removed component cannot emit.
        onDone?: () => void;
    }>(),
    { variant: 'outline', size: 'default', onDone: undefined },
);

const open = ref(false);
const processing = ref(false);

function submit() {
    router.visit(props.action.url, {
        method: props.action.method,
        preserveScroll: true,
        // Keeps an open scanner open when a scan is undone below it.
        preserveState: true,
        onStart: () => (processing.value = true),
        onSuccess: () => props.onDone?.(),
        onError: (errors) => {
            toast.error(Object.values(errors)[0] ?? 'That did not work.');
        },
        onFinish: () => {
            processing.value = false;
            open.value = false;
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button :variant="variant" :size="size"><slot /></Button>
        </DialogTrigger>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>{{ description }}</DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary">Cancel</Button>
                </DialogClose>
                <Button :disabled="processing" @click="submit">{{
                    confirm
                }}</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
