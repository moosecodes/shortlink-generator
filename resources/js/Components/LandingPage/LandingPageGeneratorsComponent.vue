<script setup>
import CopyButton from '@/Components/CopyButton.vue';
import QrCodeComponent from '@/Components/QrCodes/QrCodeComponent.vue';
import { displayUrl } from '@/utils/format';
import { ref } from 'vue';
import {
    VAlert,
    VBtn,
    VBtnToggle,
    VIcon,
    VTextField,
} from 'vuetify/components';

const mode = ref('link');
const targetUrl = ref('');
const shortUrl = ref('');
const error = ref('');
const loading = ref(false);

const create = async () => {
    error.value = '';
    shortUrl.value = '';
    if (!targetUrl.value.trim()) {
        error.value = 'Paste a URL to shorten.';
        return;
    }
    loading.value = true;
    try {
        const response = await axios.post('/api/shortlinks/free', {
            target_url: targetUrl.value,
        });
        shortUrl.value = response.data.short_url;
    } catch (e) {
        error.value =
            e?.response?.data?.errors?.target_url?.[0] ??
            (e?.response?.status === 429
                ? 'Too many requests. Please wait a minute.'
                : 'Could not create the link. Please try again.');
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <section class="hero px-4">
        <div class="mx-auto text-center" style="max-width: 760px">
            <div class="eyebrow mb-6">
                <v-icon icon="mdi-chart-line" size="16" /> Short links with
                built-in analytics
            </div>
            <h1 class="hero-title font-weight-bold mb-5">
                Short links that tell you
                <span class="text-primary">who clicks</span>
            </h1>
            <p class="text-h6 font-weight-regular text-muted mb-10">
                Shorten a URL, share it as a link or QR code, and see clicks,
                unique visitors and locations in one dashboard.
            </p>
        </div>

        <div
            class="app-panel pa-6 generator mx-auto rounded-xl"
            style="max-width: 680px"
        >
            <v-btn-toggle
                v-model="mode"
                mandatory
                color="primary"
                variant="outlined"
                divided
                class="mb-5"
            >
                <v-btn value="link" prepend-icon="mdi-link-variant"
                    >Short link</v-btn
                >
                <v-btn value="qr" prepend-icon="mdi-qrcode">QR code</v-btn>
            </v-btn-toggle>

            <form
                class="d-flex flex-column flex-sm-row ga-3"
                @submit.prevent="create"
            >
                <v-text-field
                    v-model="targetUrl"
                    placeholder="Paste a long URL, e.g. https://example.com/…"
                    prepend-inner-icon="mdi-web"
                    hide-details
                    aria-label="URL to shorten"
                />
                <v-btn
                    type="submit"
                    color="primary"
                    size="x-large"
                    :loading="loading"
                    height="48"
                >
                    {{ mode === 'qr' ? 'Get QR code' : 'Shorten' }}
                </v-btn>
            </form>

            <v-alert
                v-if="error"
                type="error"
                variant="tonal"
                density="compact"
                class="mt-4 text-left"
                >{{ error }}</v-alert
            >

            <div v-if="shortUrl" class="result pa-4 mt-5 rounded-lg">
                <div class="d-flex align-center justify-space-between ga-2">
                    <div class="min-w-0 text-left">
                        <div class="text-caption text-muted">
                            Your short link
                        </div>
                        <a
                            :href="shortUrl"
                            target="_blank"
                            rel="noopener"
                            class="text-h6 font-weight-bold text-primary text-decoration-none"
                        >
                            {{ displayUrl(shortUrl) }}
                        </a>
                    </div>
                    <div class="d-flex align-center">
                        <CopyButton :text="shortUrl" />
                        <v-btn
                            icon="mdi-open-in-new"
                            variant="text"
                            size="small"
                            :href="shortUrl"
                            target="_blank"
                            aria-label="Open link"
                        />
                    </div>
                </div>
                <div v-if="mode === 'qr'" class="mt-4">
                    <QrCodeComponent :url="shortUrl" filename="shortlink-qr" />
                </div>
                <p class="text-body-2 text-muted mb-0 mt-3 text-left">
                    <a :href="route('register')" class="text-primary"
                        >Create a free account</a
                    >
                    to customize codes and track analytics.
                </p>
            </div>
        </div>
    </section>
</template>

<style scoped>
.hero {
    padding-top: 96px;
    padding-bottom: 72px;
    background: radial-gradient(
        600px 300px at 50% 0%,
        rgba(var(--v-theme-primary), 0.16),
        transparent 70%
    );
}

.hero-title {
    font-size: clamp(2.4rem, 5vw, 3.75rem);
    line-height: 1.08;
    letter-spacing: -0.02em;
}

.eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 0.85rem;
    border: 1px solid rgb(var(--v-theme-border));
    color: rgb(var(--v-theme-muted));
}

.generator {
    box-shadow: 0 24px 60px -24px rgba(0, 0, 0, 0.45);
}

.result {
    background: rgba(var(--v-theme-primary), 0.06);
    border: 1px solid rgba(var(--v-theme-primary), 0.25);
}
</style>
