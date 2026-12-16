<script setup>
import { ref } from 'vue';
import { VBtn, VTooltip } from 'vuetify/components';

const props = defineProps({
    text: { type: String, required: true },
    size: { type: String, default: 'small' },
});

const copied = ref(false);

const copy = async () => {
    try {
        await navigator.clipboard.writeText(props.text);
        copied.value = true;
        setTimeout(() => (copied.value = false), 1500);
    } catch (error) {
        console.error('Could not copy to clipboard:', error);
    }
};
</script>

<template>
    <v-tooltip :text="copied ? 'Copied!' : 'Copy link'">
        <template #activator="{ props: tooltip }">
            <v-btn
                v-bind="tooltip"
                :icon="copied ? 'mdi-check' : 'mdi-content-copy'"
                :color="copied ? 'success' : undefined"
                :size="size"
                variant="text"
                aria-label="Copy link"
                @click.prevent="copy"
            />
        </template>
    </v-tooltip>
</template>
