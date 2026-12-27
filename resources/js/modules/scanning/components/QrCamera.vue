<script setup lang="ts">
import QrScanner from 'qr-scanner';
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';

const props = defineProps<{ paused: boolean }>();
const emit = defineEmits<{ scan: [code: string] }>();

// A card held in front of the camera is read many times a second. Report it
// once, and again only after it has been out of view this long.
const REPEAT_AFTER_MS = 2500;

const video = useTemplateRef<HTMLVideoElement>('video');
const problem = ref('');
let scanner: QrScanner | undefined;
let lastCode = '';
let lastSeen = 0;

function onDecode({ data }: QrScanner.ScanResult) {
    // Leave the card unread, so it is picked up once the last scan is saved.
    if (props.paused && data !== lastCode) {
        return;
    }

    const now = Date.now();
    const isRepeat = data === lastCode && now - lastSeen < REPEAT_AFTER_MS;
    lastCode = data;
    lastSeen = now;

    if (!isRepeat && data !== '') {
        emit('scan', data);
    }
}

onMounted(async () => {
    if (!window.isSecureContext) {
        problem.value =
            'The camera only works on a secure (https) address. Type the student ID below instead.';

        return;
    }

    if (!video.value) {
        return;
    }

    scanner = new QrScanner(video.value, onDecode, {
        preferredCamera: 'environment',
        maxScansPerSecond: 8,
        highlightScanRegion: true,
        returnDetailedScanResult: true,
        onDecodeError: () => {},
    });

    try {
        await scanner.start();
    } catch {
        problem.value =
            'The camera could not start. Allow camera access in your browser, or type the student ID below.';
    }
});

onBeforeUnmount(() => scanner?.destroy());
</script>

<template>
    <div class="relative overflow-hidden rounded-xl bg-black">
        <video
            ref="video"
            class="aspect-[4/3] max-h-[45vh] w-full object-cover"
            muted
            playsinline
        />
        <p
            v-if="problem"
            role="alert"
            class="absolute inset-0 flex items-center justify-center bg-black p-6 text-center text-sm text-white"
        >
            {{ problem }}
        </p>
    </div>
</template>
