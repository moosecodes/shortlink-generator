<script setup>
import DashboardComponent from '@/Components/Dashboard/DashboardComponent.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    shortlinks: { type: Array, default: () => [] },
});
</script>

<template>
    <AppLayout title="Dashboard">
        <DashboardComponent :links="shortlinks" />
    </AppLayout>
</template>
