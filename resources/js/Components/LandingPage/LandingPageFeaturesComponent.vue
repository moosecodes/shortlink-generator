<script setup>
import { VBtn, VCol, VIcon, VRow } from 'vuetify/components';

const features = [
    {
        icon: 'mdi-form-textbox',
        title: 'Custom short codes',
        text: 'Pick a memorable code like /spring-sale, or get a random one instantly.',
    },
    {
        icon: 'mdi-chart-areaspline',
        title: 'Click analytics',
        text: 'Daily clicks, unique visitors and week-over-week trends for every link.',
    },
    {
        icon: 'mdi-earth',
        title: 'Visitor locations',
        text: 'See which countries your traffic comes from, on a ranked list and a map.',
    },
    {
        icon: 'mdi-qrcode',
        title: 'QR codes',
        text: 'Download a QR code for any link. Scans are counted separately from clicks.',
    },
    {
        icon: 'mdi-tag-multiple-outline',
        title: 'UTM parameters',
        text: 'Attach UTM and custom parameters that are added to the destination URL.',
    },
    {
        icon: 'mdi-toggle-switch-outline',
        title: 'Link controls',
        text: 'Pause a link, change where it points, or delete it. Links in your account never expire.',
    },
];
</script>

<template>
    <section class="px-4 py-16">
        <div class="mx-auto" style="max-width: 1200px">
            <div class="mb-12 text-center">
                <h2 class="text-h4 font-weight-bold mb-3">
                    Everything you need to share links
                </h2>
                <p class="text-body-1 text-muted">
                    From one short link to a full campaign, with the numbers to
                    back it up.
                </p>
            </div>

            <v-row>
                <v-col
                    v-for="feature in features"
                    :key="feature.title"
                    cols="12"
                    sm="6"
                    md="4"
                >
                    <div class="app-panel pa-6 h-100 rounded-xl">
                        <div class="feature-icon mb-4">
                            <v-icon :icon="feature.icon" color="primary" />
                        </div>
                        <h3 class="text-subtitle-1 font-weight-bold mb-2">
                            {{ feature.title }}
                        </h3>
                        <p class="text-body-2 text-muted mb-0">
                            {{ feature.text }}
                        </p>
                    </div>
                </v-col>
            </v-row>
        </div>
    </section>

    <section class="px-4 pb-20">
        <div
            class="cta app-panel pa-10 mx-auto rounded-xl text-center"
            style="max-width: 1200px"
        >
            <h2 class="text-h4 font-weight-bold mb-3">
                Start tracking your links today
            </h2>
            <p class="text-body-1 text-muted mb-6">
                Free to start. No credit card required.
            </p>
            <v-btn color="primary" size="large" :href="route('register')"
                >Create a free account</v-btn
            >
        </div>
    </section>
</template>

<style scoped>
.feature-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    background: rgba(var(--v-theme-primary), 0.12);
}

.cta {
    background: radial-gradient(
            500px 200px at 50% 100%,
            rgba(var(--v-theme-primary), 0.14),
            transparent 70%
        ),
        rgb(var(--v-theme-surface));
}
</style>
