<script setup>
// Creating links needs an account with a verified email address, so the hero
// sends visitors to sign up or sign in instead of shortening links for guests.
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { VBtn, VIcon } from 'vuetify/components';

const page = usePage();
const user = computed(() => page.props.auth?.user);

const features = [
    { icon: 'mdi-link-variant', text: 'Custom short codes and UTM parameters' },
    {
        icon: 'mdi-qrcode',
        text: 'A QR code for every link, with scans counted',
    },
    { icon: 'mdi-earth', text: 'Clicks, unique visitors and locations' },
];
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
            <ul class="features mb-6">
                <li
                    v-for="f in features"
                    :key="f.icon"
                    class="d-flex align-center ga-3"
                >
                    <v-icon :icon="f.icon" color="primary" size="20" />
                    <span>{{ f.text }}</span>
                </li>
            </ul>

            <div
                v-if="user"
                class="d-flex flex-column flex-sm-row ga-3 justify-center"
            >
                <v-btn
                    :href="route('link.create')"
                    color="primary"
                    size="x-large"
                    prepend-icon="mdi-plus"
                    >Create a link</v-btn
                >
                <v-btn
                    :href="route('dashboard')"
                    variant="outlined"
                    size="x-large"
                    >Dashboard</v-btn
                >
            </div>
            <template v-else>
                <div class="d-flex flex-column flex-sm-row ga-3 justify-center">
                    <v-btn
                        :href="route('register')"
                        color="primary"
                        size="x-large"
                        >Create a free account</v-btn
                    >
                    <v-btn
                        :href="route('login')"
                        variant="outlined"
                        size="x-large"
                        >Sign in</v-btn
                    >
                </div>
                <p class="text-body-2 text-muted mb-0 mt-4 text-center">
                    Confirm your email address, then start creating links.
                </p>
            </template>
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

.features {
    display: grid;
    gap: 12px;
    padding: 0;
    list-style: none;
    text-align: left;
}
</style>
