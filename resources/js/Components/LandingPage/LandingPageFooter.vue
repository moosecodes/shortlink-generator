<script setup>
import ApplicationMark from '@/Components/ApplicationMark.vue';
import { Link } from '@inertiajs/vue3';
import { VFooter } from 'vuetify/components';

const links = [
    { label: 'Pricing', route: 'pricing' },
    { label: 'Privacy', route: 'policy.show' },
    { label: 'Terms', route: 'terms.show' },
    { label: 'Log in', route: 'login' },
];
</script>

<template>
    <v-footer class="public-footer py-8">
        <div class="d-flex flex-wrap align-center justify-space-between ga-4 w-100 mx-auto px-4" style="max-width: 1200px">
            <div class="d-flex align-center ga-2">
                <ApplicationMark style="height: 22px; width: 22px" />
                <span class="text-body-2 text-muted">&copy; {{ new Date().getFullYear() }} FreedomFace, LLC</span>
            </div>
            <nav class="d-flex flex-wrap ga-6">
                <Link
                    v-for="link in links"
                    :key="link.route"
                    :href="route(link.route)"
                    class="text-body-2 text-muted text-decoration-none footer-link"
                >
                    {{ link.label }}
                </Link>
            </nav>
        </div>
    </v-footer>
</template>

<style scoped>
.public-footer {
    border-top: 1px solid rgb(var(--v-theme-border));
    background: transparent !important;
    flex: 0 0 auto;
}

.footer-link:hover {
    color: rgb(var(--v-theme-on-surface)) !important;
}
</style>
