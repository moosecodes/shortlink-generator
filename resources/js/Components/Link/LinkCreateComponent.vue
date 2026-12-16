<script setup>
import LinkForm from '@/Components/Link/LinkForm.vue';
import PageHeaderComponent from '@/Components/PageHeaderComponent.vue';
import { router } from '@inertiajs/vue3';

const create = async (payload) => {
    await axios.post('/api/manage/new', payload);
    router.visit(route('manage.links'));
};
</script>

<template>
    <PageHeaderComponent title="Create link" subtitle="Shorten a URL and start tracking every click." />
    <LinkForm submit-label="Create link" :on-submit="create" />
</template>
