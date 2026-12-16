<script setup>
import LandingPageFeaturesComponent from '@/Components/LandingPage/LandingPageFeaturesComponent.vue';
import LandingPageGeneratorsComponent from '@/Components/LandingPage/LandingPageGeneratorsComponent.vue';
import LandingPageLayout from '@/Layouts/LandingPageLayout.vue';
</script>

<template>
    <LandingPageLayout title="Short links with analytics">
        <LandingPageGeneratorsComponent />
        <LandingPageFeaturesComponent />
    </LandingPageLayout>
</template>
