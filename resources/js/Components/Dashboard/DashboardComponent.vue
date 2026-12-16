<script setup>
import CopyButton from '@/Components/CopyButton.vue';
import PageHeaderComponent from '@/Components/PageHeaderComponent.vue';
import StatTile from '@/Components/StatTile.vue';
import { compactNumber, displayUrl, engagements, formatNumber } from '@/utils/format';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { VBtn, VChip, VCol, VIcon, VRow } from 'vuetify/components';

const props = defineProps({
    links: { type: Array, default: () => [] },
});

const page = usePage();
const firstName = computed(() => (page.props.auth.user?.name ?? '').split(' ')[0]);

const sum = (field) => props.links.reduce((total, link) => total + (link[field] ?? 0), 0);

const tiles = computed(() => [
    { label: 'Links', value: formatNumber(props.links.length), icon: 'mdi-link-variant', hint: `${props.links.filter((l) => l.is_active).length} active` },
    { label: 'Total clicks', value: compactNumber(sum('total_clicks')), icon: 'mdi-cursor-default-click-outline' },
    { label: 'Unique visitors', value: compactNumber(sum('unique_clicks')), icon: 'mdi-account-multiple-outline' },
    { label: 'QR scans', value: compactNumber(sum('qr_scans')), icon: 'mdi-qrcode-scan' },
]);

const topLinks = computed(() =>
    [...props.links].sort((a, b) => engagements(b) - engagements(a)).slice(0, 5),
);

const maxEngagements = computed(() => Math.max(1, ...topLinks.value.map(engagements)));
</script>

<template>
    <PageHeaderComponent
        :title="firstName ? `Welcome back, ${firstName}` : 'Dashboard'"
        subtitle="Here's how your links are performing."
    >
        <template #actions>
            <v-btn variant="outlined" prepend-icon="mdi-link-variant" :href="route('manage.links')">All links</v-btn>
            <v-btn color="primary" prepend-icon="mdi-plus" :href="route('link.create')">New link</v-btn>
        </template>
    </PageHeaderComponent>

    <v-row class="mb-2">
        <v-col v-for="tile in tiles" :key="tile.label" cols="12" sm="6" lg="3">
            <StatTile v-bind="tile" />
        </v-col>
    </v-row>

    <section class="app-panel rounded-xl">
        <div class="d-flex align-center justify-space-between px-6 pt-5 pb-3">
            <div>
                <h2 class="text-h6 font-weight-bold">Top links</h2>
                <p class="text-body-2 text-muted">By clicks and QR scans</p>
            </div>
        </div>

        <div v-if="!links.length" class="px-6 pb-10 pt-4 text-center">
            <v-icon icon="mdi-link-variant-plus" size="40" class="text-muted mb-3" />
            <p class="text-muted mb-4">You haven't created any links yet.</p>
            <v-btn color="primary" prepend-icon="mdi-plus" :href="route('link.create')">Create your first link</v-btn>
        </div>

        <ul v-else class="top-links">
            <li v-for="link in topLinks" :key="link.id" class="top-links__row d-flex align-center ga-4 px-6 py-4">
                <div class="min-w-0" style="flex: 1 1 40%">
                    <div class="d-flex align-center ga-2">
                        <span class="font-weight-semibold text-truncate">{{ link.title || `/${link.short_code}` }}</span>
                        <v-chip v-if="!link.is_active" variant="tonal" color="secondary" size="x-small">Paused</v-chip>
                    </div>
                    <div class="d-flex align-center ga-1">
                        <a :href="link.short_url" target="_blank" rel="noopener" class="text-body-2 text-primary text-decoration-none">
                            {{ displayUrl(link.short_url) }}
                        </a>
                        <CopyButton :text="link.short_url" size="x-small" />
                    </div>
                </div>

                <div class="d-none d-md-flex align-center ga-3" style="flex: 1 1 35%">
                    <div class="bar-track flex-grow-1">
                        <div class="bar-fill" :style="{ width: `${(engagements(link) / maxEngagements) * 100}%` }" />
                    </div>
                </div>

                <div class="text-right tabular-nums" style="min-width: 88px">
                    <div class="font-weight-bold">{{ compactNumber(engagements(link)) }}</div>
                    <div class="text-caption text-muted">{{ compactNumber(link.unique_clicks) }} unique</div>
                </div>

                <v-btn
                    icon="mdi-chart-line"
                    variant="text"
                    size="small"
                    :aria-label="`Analytics for ${link.short_code}`"
                    :href="route('link.analytics', { shortlink_id: link.id })"
                />
            </li>
        </ul>
    </section>
</template>

<style scoped>
.top-links {
    list-style: none;
    padding: 0;
    margin: 0;
}

.top-links__row {
    border-top: 1px solid rgb(var(--v-theme-border));
}

.bar-track {
    height: 8px;
    border-radius: 4px;
    background: rgba(var(--v-theme-on-surface), 0.06);
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    border-radius: 0 4px 4px 0;
    background: rgb(var(--v-theme-primary));
}
</style>
