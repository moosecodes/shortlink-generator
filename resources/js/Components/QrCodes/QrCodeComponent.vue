<script setup>
import QRCode from 'qrcode';
import { ref, watch } from 'vue';
import { VBtn } from 'vuetify/components';

const props = defineProps({
    // The short URL to encode. "?qr=1" is added so scans are counted separately.
    url: { type: String, required: true },
    size: { type: Number, default: 192 },
    filename: { type: String, default: 'qr-code' },
});

const dataUrl = ref('');

const qrTarget = (url) => url + (url.includes('?') ? '&qr=1' : '?qr=1');

watch(
    () => props.url,
    async (url) => {
        if (!url) return;
        try {
            dataUrl.value = await QRCode.toDataURL(qrTarget(url), {
                errorCorrectionLevel: 'M',
                margin: 2,
                width: 512,
                color: { dark: '#111827', light: '#ffffff' },
            });
        } catch (error) {
            console.error('Error generating QR code:', error);
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="d-flex flex-column align-center ga-4">
        <div class="qr-frame">
            <img v-if="dataUrl" :src="dataUrl" :width="size" :height="size" :alt="`QR code for ${url}`" />
        </div>
        <v-btn
            v-if="dataUrl"
            variant="tonal"
            size="small"
            prepend-icon="mdi-download"
            :href="dataUrl"
            :download="`${filename}.png`"
        >
            Download PNG
        </v-btn>
    </div>
</template>

<style scoped>
.qr-frame {
    background: #ffffff;
    border-radius: 16px;
    padding: 12px;
    line-height: 0;
}
</style>
