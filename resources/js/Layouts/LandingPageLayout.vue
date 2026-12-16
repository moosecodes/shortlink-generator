<script setup>
import Banner from '@/Components/Banner.vue';
import AppBarComponent from '@/Components/LandingPage/AppBarComponent.vue';
import LandingPageFooter from '@/Components/LandingPage/LandingPageFooter.vue';
import { Head } from '@inertiajs/vue3';
import { VApp, VMain } from 'vuetify/components';

defineProps({
    title: String,
});
</script>

<template>
    <v-app>
        <Head :title="title" />
        <Banner />
        <AppBarComponent />
        <v-main>
            <slot />
        </v-main>
        <LandingPageFooter />
    </v-app>
</template>
