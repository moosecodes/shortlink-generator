<script setup>
import ClicksChart from '@/Components/Analytics/ClicksChart.vue';
import TopCountries from '@/Components/Analytics/TopCountries.vue';
import CopyButton from '@/Components/CopyButton.vue';
import PageHeaderComponent from '@/Components/PageHeaderComponent.vue';
import QrCodeComponent from '@/Components/QrCodes/QrCodeComponent.vue';
import StatTile from '@/Components/StatTile.vue';
import WorldTrafficComponent from '@/Components/Traffic/WorldTrafficComponent.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { compactNumber, displayUrl, formatDate, formatNumber, isExpired } from '@/utils/format';
import { Link } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import { computed } from 'vue';
import { VBtn, VChip, VCol, VIcon, VRow } from 'vuetify/components';

const props = defineProps({
    graphs: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
    shortlink: { type: Object, required: true },
});

// The API returns only days that had clicks; fill the gaps with zeros
// from the link's creation (or first click) up to today.
const dailySeries = computed(() => {
    const graph = props.graphs[0];
    const counts = new Map((graph?.labels ?? []).map((date, i) => [date, graph.datasets[0].data[i]]));
    const firstClick = graph?.labels?.[0];
    const created = dayjs(props.shortlink.created_at).format('YYYY-MM-DD');
    let day = dayjs(firstClick && firstClick < created ? firstClick : created);
    const today = dayjs();
    const series = [];
    while (!day.isAfter(today, 'day')) {
        const date = day.format('YYYY-MM-DD');
        series.push({ date, count: counts.get(date) ?? 0 });
        day = day.add(1, 'day');
    }
    return series;
});

const lastWeek = computed(() => dailySeries.value.slice(-7).reduce((s, d) => s + d.count, 0));
const previousWeek = computed(() => dailySeries.value.slice(-14, -7).reduce((s, d) => s + d.count, 0));

const weekChange = computed(() => {
    if (!previousWeek.value) return null;
    return Math.round(((lastWeek.value - previousWeek.value) / previousWeek.value) * 100);
});

const tiles = computed(() => [
    { label: 'Total clicks', value: compactNumber(props.shortlink.total_clicks), icon: 'mdi-cursor-default-click-outline' },
    { label: 'Unique visitors', value: compactNumber(props.shortlink.unique_clicks), icon: 'mdi-account-multiple-outline' },
    { label: 'QR scans', value: compactNumber(props.shortlink.qr_scans), icon: 'mdi-qrcode-scan' },
    {
        label: 'Last 7 days',
        value: formatNumber(lastWeek.value),
        icon: 'mdi-calendar-week',
        hint: weekChange.value === null
            ? 'No data for the week before'
            : `${weekChange.value >= 0 ? '▲' : '▼'} ${Math.abs(weekChange.value)}% vs previous 7 days`,
        hintColor: weekChange.value === null ? 'muted' : weekChange.value >= 0 ? 'success' : 'error',
    },
]);

const status = computed(() => {
    if (isExpired(props.shortlink)) return { label: 'Expired', color: 'warning' };
    return props.shortlink.is_active
        ? { label: 'Active', color: 'success' }
        : { label: 'Paused', color: 'secondary' };
});

const mapLocations = computed(() =>
    props.locations.filter(
        (location, index, all) => index === all.findIndex((other) => other.country_name === location.country_name),
    ),
);
</script>

<template>
    <AppLayout :title="`Analytics · /${shortlink.short_code}`">
        <PageHeaderComponent :title="shortlink.title || `/${shortlink.short_code}`">
            <template #eyebrow>
                <Link :href="route('manage.links')" class="d-inline-flex align-center ga-1 text-body-2 text-muted text-decoration-none mb-2">
                    <v-icon icon="mdi-arrow-left" size="16" /> All links
                </Link>
            </template>
            <template #actions>
                <v-chip :color="status.color" variant="tonal" size="default">{{ status.label }}</v-chip>
                <v-btn variant="outlined" prepend-icon="mdi-pencil-outline" :href="route('link.update', { linkShortCode: shortlink.short_code })">
                    Edit
                </v-btn>
                <v-btn color="primary" prepend-icon="mdi-open-in-new" :href="shortlink.short_url" target="_blank">Open</v-btn>
            </template>
        </PageHeaderComponent>

        <div class="d-flex flex-wrap align-center gc-6 gr-1 mb-8 mt-n6 text-body-2">
            <span class="d-flex align-center ga-1">
                <a :href="shortlink.short_url" target="_blank" rel="noopener" class="text-primary font-weight-semibold text-decoration-none">
                    {{ displayUrl(shortlink.short_url) }}
                </a>
                <CopyButton :text="shortlink.short_url" size="x-small" />
            </span>
            <span class="d-flex align-center ga-1 text-muted min-w-0">
                <v-icon icon="mdi-subdirectory-arrow-right" size="16" />
                <span class="text-truncate" style="max-width: 520px" :title="shortlink.target_url">{{ displayUrl(shortlink.target_url) }}</span>
            </span>
            <span class="text-muted">
                Created {{ formatDate(shortlink.created_at) }} ·
                {{ shortlink.expires_at ? `Expires ${formatDate(shortlink.expires_at)}` : 'No expiry' }}
            </span>
        </div>

        <v-row class="mb-2">
            <v-col v-for="tile in tiles" :key="tile.label" cols="12" sm="6" lg="3">
                <StatTile v-bind="tile" />
            </v-col>
        </v-row>

        <ClicksChart :series="dailySeries" class="mb-6" />

        <v-row class="mb-2">
            <v-col cols="12" md="7">
                <TopCountries :locations="locations" />
            </v-col>
            <v-col cols="12" md="5">
                <section class="app-panel rounded-xl pa-6 h-100">
                    <h2 class="text-h6 font-weight-bold">QR code</h2>
                    <p class="text-body-2 text-muted mb-5">
                        Scans are counted separately:
                        <span class="font-weight-bold text-high-emphasis">{{ formatNumber(shortlink.qr_scans) }}</span> so far
                    </p>
                    <QrCodeComponent :url="shortlink.short_url" :filename="`qr-${shortlink.short_code}`" />
                </section>
            </v-col>
        </v-row>

        <section v-if="locations.length" class="app-panel rounded-xl pa-6">
            <h2 class="text-h6 font-weight-bold">Visitor map</h2>
            <p class="text-body-2 text-muted mb-4">One marker per country with visitors</p>
            <div class="rounded-lg overflow-hidden">
                <WorldTrafficComponent :locations="mapLocations" />
            </div>
        </section>
    </AppLayout>
</template>
