<script setup>
import LandingPageFeaturesComponent from '@/Components/LandingPage/LandingPageFeaturesComponent.vue';
import LandingHero from '@/Components/LandingPage/LandingHero.vue';
import LandingPageLayout from '@/Layouts/LandingPageLayout.vue';
</script>

<template>
    <LandingPageLayout title="Short links with analytics">
        <LandingHero />
        <LandingPageFeaturesComponent />
    </LandingPageLayout>
</template>
