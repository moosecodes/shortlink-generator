<script setup>
import { ref } from 'vue';
import { VBtn, VChip, VCol, VIcon, VRow } from 'vuetify/components';

const plans = ref([
    {
        name: 'Free',
        price: 0.0,
        route: 'register',
        features: [
            '5 short links/month',
            '5 vanity urls/month',
            '5 QR codes/month',
            'Shortlink click tracking',
            'Unique clicks tracking',
        ],
        recommended: false,
    },
    {
        name: 'Core',
        price: 11.99,
        route: 'https://buy.stripe.com/test_9AQ9AK4QO3mn7YY6oo',
        features: [
            '500 short links/month',
            '500 vanity urls/month',
            '500 QR codes/month',
            'Shortlink click tracking',
            'Unique clicks tracking',
            'QR code scan tracking',
            'Vanity back-half',
            'UTM Metadata parameters',
            'No link expiration',
        ],
        recommended: true,
    },
    {
        name: 'Pro',
        price: 19.99,
        route: 'https://buy.stripe.com/test_dR67sC2IG2ij5QQfYZ',
        features: [
            '1500 short links/month',
            '1500 vanity urls/month',
            '1500 QR codes/month',
            'Shortlink click tracking',
            'Unique clicks tracking',
            'QR code scan tracking',
            'Vanity back-half',
            'Location metrics',
            'UTM Metadata parameters',
            'Custom metadata parameters',
            'Password protected short links',
            'Link activation toggles',
            'No link expiration',
        ],
        recommended: false,
    },
]);
</script>

<template>
    <v-row justify="center" class="align-stretch">
        <v-col v-for="plan in plans" :key="plan.name" cols="12" sm="6" md="4">
            <div class="plan app-panel rounded-xl pa-7 h-100 d-flex flex-column" :class="{ 'plan--featured': plan.recommended }">
                <div class="d-flex align-center justify-space-between mb-4">
                    <h3 class="text-h6 font-weight-bold">{{ plan.name }}</h3>
                    <v-chip v-if="plan.recommended" color="primary" variant="flat" size="small">Most popular</v-chip>
                </div>

                <div class="d-flex align-baseline ga-1 mb-6">
                    <span class="text-h3 font-weight-bold tabular-nums">${{ plan.price === 0 ? '0' : plan.price.toFixed(2) }}</span>
                    <span class="text-body-2 text-muted">/ month</span>
                </div>

                <ul class="features mb-8">
                    <li v-for="feature in plan.features" :key="feature" class="d-flex align-start ga-2 text-body-2">
                        <v-icon icon="mdi-check" size="18" color="success" class="mt-0" />
                        <span>{{ feature }}</span>
                    </li>
                </ul>

                <v-btn
                    class="mt-auto"
                    style="flex: 0 0 auto"
                    size="large"
                    block
                    :color="plan.recommended ? 'primary' : undefined"
                    :variant="plan.recommended ? 'flat' : 'outlined'"
                    :href="plan.route.startsWith('http') ? plan.route : route(plan.route)"
                >
                    {{ plan.price === 0 ? 'Start for free' : `Choose ${plan.name}` }}
                </v-btn>
            </div>
        </v-col>
    </v-row>
</template>

<style scoped>
.plan--featured {
    border-color: rgb(var(--v-theme-primary)) !important;
    box-shadow: 0 24px 60px -30px rgba(var(--v-theme-primary), 0.5);
}

.features {
    list-style: none;
    padding: 0;
    margin: 0;
    display: grid;
    gap: 10px;
}
</style>
