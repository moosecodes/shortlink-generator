<script setup>
import { compactNumber, formatNumber } from '@/utils/format';
import {
    CategoryScale,
    Chart as ChartJS,
    Filler,
    LinearScale,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import dayjs from 'dayjs';
import { computed, ref } from 'vue';
import { Line } from 'vue-chartjs';
import { useTheme } from 'vuetify';
import { VBtn, VBtnToggle, VTable } from 'vuetify/components';

// Vertical guide line at the hovered day.
const crosshair = {
    id: 'crosshair',
    afterDatasetsDraw(chart, _args, options) {
        const active = chart.tooltip?.getActiveElements?.() ?? [];
        if (!active.length) return;
        const { ctx, chartArea } = chart;
        const x = active[0].element.x;
        ctx.save();
        ctx.strokeStyle = options.color;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(x, chartArea.top);
        ctx.lineTo(x, chartArea.bottom);
        ctx.stroke();
        ctx.restore();
    },
};

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Filler, Tooltip, crosshair);

const props = defineProps({
    // Daily totals: { 'YYYY-MM-DD': count }, with every day present.
    series: { type: Array, required: true },
});

const range = ref('90');
const view = ref('chart');
const theme = useTheme();

const visible = computed(() =>
    range.value === 'all' ? props.series : props.series.slice(-Number(range.value)),
);

const total = computed(() => visible.value.reduce((sum, day) => sum + day.count, 0));

const colors = computed(() => {
    const c = theme.current.value.colors;
    return {
        primary: c.primary,
        muted: c.muted,
        grid: c.border,
        surface: c['surface-bright'],
        text: theme.current.value.dark ? '#e6e8ee' : '#1f2937',
    };
});

const chartData = computed(() => ({
    labels: visible.value.map((day) => day.date),
    datasets: [
        {
            label: 'Clicks',
            data: visible.value.map((day) => day.count),
            borderColor: colors.value.primary,
            backgroundColor: `${colors.value.primary}1a`, // ~10% wash
            borderWidth: 2,
            fill: 'origin',
            tension: 0.25,
            pointRadius: 0,
            pointHoverRadius: 5,
            pointHoverBackgroundColor: colors.value.primary,
            pointHoverBorderColor: colors.value.surface,
            pointHoverBorderWidth: 2,
            borderJoinStyle: 'round',
            borderCapStyle: 'round',
        },
    ],
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
        legend: { display: false },
        crosshair: { color: colors.value.grid },
        tooltip: {
            backgroundColor: colors.value.surface,
            borderColor: colors.value.grid,
            borderWidth: 1,
            titleColor: colors.value.muted,
            bodyColor: colors.value.text,
            bodyFont: { weight: '600', size: 13 },
            padding: 10,
            displayColors: false,
            callbacks: {
                title: (items) => dayjs(items[0].label).format('ddd, MMM D, YYYY'),
                label: (item) => `${formatNumber(item.parsed.y)} clicks`,
            },
        },
    },
    scales: {
        x: {
            grid: { display: false },
            border: { color: colors.value.grid },
            ticks: {
                color: colors.value.muted,
                maxRotation: 0,
                autoSkip: true,
                maxTicksLimit: 7,
                callback(value) {
                    return dayjs(this.getLabelForValue(value)).format('MMM D');
                },
            },
        },
        y: {
            beginAtZero: true,
            border: { display: false },
            grid: { color: colors.value.grid, lineWidth: 1 },
            ticks: {
                color: colors.value.muted,
                maxTicksLimit: 5,
                precision: 0,
                callback: (value) => compactNumber(value),
            },
        },
    },
}));

const tableRows = computed(() => [...visible.value].reverse());
</script>

<template>
    <section class="app-panel rounded-xl pa-6">
        <div class="d-flex flex-wrap align-start justify-space-between ga-3 mb-4">
            <div>
                <h2 class="text-h6 font-weight-bold">Clicks over time</h2>
                <p class="text-body-2 text-muted">
                    <span class="font-weight-bold text-high-emphasis tabular-nums">{{ formatNumber(total) }}</span>
                    clicks in this period
                </p>
            </div>
            <div class="d-flex flex-wrap ga-2">
                <v-btn-toggle v-model="range" mandatory variant="outlined" divided density="compact" color="primary">
                    <v-btn value="30">30D</v-btn>
                    <v-btn value="90">90D</v-btn>
                    <v-btn value="all">All</v-btn>
                </v-btn-toggle>
                <v-btn-toggle v-model="view" mandatory variant="outlined" divided density="compact">
                    <v-btn value="chart" icon="mdi-chart-areaspline" aria-label="Show chart" />
                    <v-btn value="table" icon="mdi-table" aria-label="Show table" />
                </v-btn-toggle>
            </div>
        </div>

        <div v-if="view === 'chart'" style="height: 300px">
            <Line :data="chartData" :options="chartOptions" aria-label="Daily clicks line chart" role="img" />
        </div>

        <div v-else class="data-table">
            <v-table density="compact" fixed-header height="300">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="text-right">Clicks</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="day in tableRows" :key="day.date">
                        <td>{{ dayjs(day.date).format('ddd, MMM D, YYYY') }}</td>
                        <td class="text-right tabular-nums">{{ formatNumber(day.count) }}</td>
                    </tr>
                </tbody>
            </v-table>
        </div>
    </section>
</template>

<style scoped>
.data-table :deep(.v-table) {
    background: transparent;
}
</style>
