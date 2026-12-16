<script setup>
import { formatNumber } from '@/utils/format';
import { computed } from 'vue';

const props = defineProps({
    // One row per unique visitor, with country_name.
    locations: { type: Array, default: () => [] },
    limit: { type: Number, default: 8 },
});

const countries = computed(() => {
    const counts = new Map();
    for (const location of props.locations) {
        const name = location.country_name || 'Unknown';
        counts.set(name, (counts.get(name) ?? 0) + 1);
    }
    return [...counts.entries()]
        .map(([name, count]) => ({ name, count }))
        .sort((a, b) => b.count - a.count);
});

const top = computed(() => countries.value.slice(0, props.limit));
const others = computed(() => countries.value.slice(props.limit));
const othersTotal = computed(() => others.value.reduce((sum, c) => sum + c.count, 0));
const max = computed(() => Math.max(1, ...top.value.map((c) => c.count)));
const total = computed(() => props.locations.length || 1);
</script>

<template>
    <section class="app-panel rounded-xl pa-6 h-100">
        <h2 class="text-h6 font-weight-bold">Top countries</h2>
        <p class="text-body-2 text-muted mb-5">Unique visitors by country</p>

        <p v-if="!top.length" class="text-muted">No visitor locations yet.</p>

        <ul v-else class="country-list">
            <li v-for="country in top" :key="country.name" class="country-row">
                <span class="country-name text-body-2 text-truncate" :title="country.name">{{ country.name }}</span>
                <span class="bar-track">
                    <span class="bar-fill" :style="{ width: `${(country.count / max) * 100}%` }" />
                </span>
                <span class="text-body-2 font-weight-bold tabular-nums text-right">{{ formatNumber(country.count) }}</span>
                <span class="text-caption text-muted tabular-nums text-right">
                    {{ Math.round((country.count / total) * 100) }}%
                </span>
            </li>
        </ul>

        <p v-if="others.length" class="text-body-2 text-muted mt-4">
            + {{ others.length }} more {{ others.length === 1 ? 'country' : 'countries' }}
            ({{ formatNumber(othersTotal) }} visitors)
        </p>
    </section>
</template>

<style scoped>
.country-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: grid;
    gap: 12px;
}

.country-row {
    display: grid;
    grid-template-columns: minmax(90px, 140px) 1fr 56px 40px;
    align-items: center;
    gap: 12px;
}

.bar-track {
    height: 10px;
    border-radius: 4px;
    background: rgba(var(--v-theme-on-surface), 0.06);
    overflow: hidden;
}

.bar-fill {
    display: block;
    height: 100%;
    border-radius: 0 4px 4px 0;
    background: rgb(var(--v-theme-primary));
}
</style>
