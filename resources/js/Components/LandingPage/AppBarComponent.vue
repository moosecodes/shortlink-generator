<script setup>
import ApplicationMark from '@/Components/ApplicationMark.vue';
import { useThemeToggle } from '@/utils/theme';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { VAppBar, VBtn, VSpacer } from 'vuetify/components';

const { theme, toggleTheme } = useThemeToggle();
const isDark = computed(() => theme.global.current.value.dark);
</script>

<template>
    <v-app-bar flat height="68" class="public-bar">
        <div class="d-flex align-center w-100 mx-auto px-4" style="max-width: 1200px">
            <Link :href="route('landingPage')" class="d-flex align-center ga-2 text-decoration-none">
                <ApplicationMark style="height: 30px; width: 30px" />
                <span class="text-h6 font-weight-bold text-high-emphasis">Shortlinks</span>
            </Link>

            <v-btn variant="text" class="ml-6 d-none d-sm-flex" :href="route('pricing')">Pricing</v-btn>

            <v-spacer />

            <v-btn
                :icon="isDark ? 'mdi-weather-sunny' : 'mdi-weather-night'"
                variant="text"
                :aria-label="isDark ? 'Switch to light theme' : 'Switch to dark theme'"
                @click="toggleTheme"
            />

            <template v-if="$page.props.auth.user">
                <v-btn color="primary" variant="flat" class="ml-2" :href="route('dashboard')">Dashboard</v-btn>
            </template>
            <template v-else>
                <v-btn variant="text" class="ml-2" :href="route('login')">Log in</v-btn>
                <v-btn color="primary" variant="flat" class="ml-2" :href="route('register')">Sign up free</v-btn>
            </template>
        </div>
    </v-app-bar>
</template>

<style scoped>
.public-bar {
    border-bottom: 1px solid rgb(var(--v-theme-border)) !important;
    background: rgba(var(--v-theme-background), 0.85) !important;
    backdrop-filter: blur(8px);
}
</style>
