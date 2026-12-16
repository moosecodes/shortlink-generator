<script setup>
defineProps({
    title: String,
    subtitle: String,
});
</script>

<template>
    <div class="d-flex flex-wrap align-center justify-space-between ga-4 mb-8">
        <div class="min-w-0">
            <slot name="eyebrow" />
            <h1 class="text-h4 font-weight-bold">{{ title ?? $page.props.title }}</h1>
            <p v-if="subtitle" class="text-body-1 text-muted mt-1">{{ subtitle }}</p>
        </div>
        <div class="d-flex flex-wrap align-center ga-2">
            <slot name="actions" />
        </div>
    </div>
</template>
