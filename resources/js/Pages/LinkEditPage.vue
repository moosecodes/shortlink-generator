<script setup>
import LinkEditComponent from '@/Components/Link/LinkEditComponent.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    linkShortCode: { type: String, required: true },
});
</script>

<template>
    <AppLayout title="Edit link">
        <LinkEditComponent :link-short-code="linkShortCode" />
    </AppLayout>
</template>
