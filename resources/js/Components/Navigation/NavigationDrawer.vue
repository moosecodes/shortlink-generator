<script setup>
import { Link } from '@inertiajs/vue3';
import { VChip, VList, VListItem, VListSubheader, VNavigationDrawer } from 'vuetify/components';

const items = [
    { title: 'Dashboard', icon: 'mdi-view-dashboard-outline', route: 'dashboard' },
    { title: 'Links', icon: 'mdi-link-variant', route: 'manage.links', also: ['link.analytics', 'link.update'] },
    { title: 'Create link', icon: 'mdi-plus-circle-outline', route: 'link.create' },
];

const upcoming = [
    { title: 'QR codes', icon: 'mdi-qrcode' },
    { title: 'Pages', icon: 'mdi-file-document-outline' },
    { title: 'Campaigns', icon: 'mdi-folder-outline' },
    { title: 'Custom domains', icon: 'mdi-web' },
];

const isActive = (item) => [item.route, ...(item.also ?? [])].some((name) => route().current(name));
</script>

<template>
    <v-navigation-drawer permanent width="232" class="app-drawer">
        <v-list nav density="comfortable" class="px-3 pt-4">
            <Link
                v-for="item in items"
                :key="item.route"
                :href="route(item.route)"
                class="text-decoration-none"
            >
                <v-list-item
                    :prepend-icon="item.icon"
                    :title="item.title"
                    :active="isActive(item)"
                    color="primary"
                    rounded="lg"
                />
            </Link>

            <v-list-subheader class="mt-4 text-uppercase text-caption">Coming soon</v-list-subheader>

            <v-list-item
                v-for="item in upcoming"
                :key="item.title"
                :prepend-icon="item.icon"
                :title="item.title"
                rounded="lg"
                disabled
            >
                <template #append>
                    <v-chip size="x-small" variant="tonal">Soon</v-chip>
                </template>
            </v-list-item>
        </v-list>
    </v-navigation-drawer>
</template>

<style scoped>
.app-drawer {
    border-right: 1px solid rgb(var(--v-theme-border)) !important;
    background: rgb(var(--v-theme-background)) !important;
}
</style>
