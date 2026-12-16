<script setup>
import PricingTableComponent from '@/Components/Pricing/PricingTableComponent.vue';
import LandingPageLayout from '@/Layouts/LandingPageLayout.vue';
</script>

<template>
    <LandingPageLayout title="Pricing">
        <section class="px-4 pt-16 pb-20">
            <div class="mx-auto text-center mb-12" style="max-width: 680px">
                <h1 class="text-h3 font-weight-bold mb-4">Simple, transparent pricing</h1>
                <p class="text-h6 font-weight-regular text-muted">
                    Start free. Upgrade when you need more links, QR codes and analytics.
                </p>
            </div>
            <div class="mx-auto" style="max-width: 1100px">
                <PricingTableComponent />
            </div>
        </section>
    </LandingPageLayout>
</template>
