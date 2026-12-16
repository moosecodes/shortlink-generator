<script setup>
import { VIcon } from 'vuetify/components';

defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    icon: String,
    hint: String,
    hintColor: { type: String, default: 'muted' },
});
</script>

<template>
    <div class="app-panel rounded-xl pa-5 h-100">
        <div class="d-flex align-center justify-space-between mb-3">
            <span class="text-body-2 text-muted">{{ label }}</span>
            <v-icon v-if="icon" :icon="icon" size="20" class="text-muted" />
        </div>
        <div class="text-h4 font-weight-bold tabular-nums">{{ value }}</div>
        <div v-if="hint" class="text-body-2 mt-1" :class="`text-${hintColor}`">{{ hint }}</div>
    </div>
</template>
