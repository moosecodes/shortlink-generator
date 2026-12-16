<script setup>
import LinkForm from '@/Components/Link/LinkForm.vue';
import PageHeaderComponent from '@/Components/PageHeaderComponent.vue';
import { fetchShortlinkByShortCode } from '@/utils/requests';
import { router } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { VBtn, VProgressCircular } from 'vuetify/components';

const props = defineProps({
    linkShortCode: { type: String, required: true },
});

const link = ref(null);
const notFound = ref(false);

onMounted(async () => {
    link.value = await fetchShortlinkByShortCode(props.linkShortCode);
    notFound.value = !link.value?.id;
});

const save = async (payload) => {
    await axios.patch('/api/link/edit/byShortCode', payload);
    router.visit(route('manage.links'));
};
</script>

<template>
    <PageHeaderComponent title="Edit link" :subtitle="`/${linkShortCode}`">
        <template v-if="link?.id" #actions>
            <v-btn variant="outlined" prepend-icon="mdi-chart-line" :href="route('link.analytics', { shortlink_id: link.id })">
                Analytics
            </v-btn>
        </template>
    </PageHeaderComponent>

    <div v-if="notFound" class="app-panel rounded-xl pa-10 text-center text-muted">This link doesn't exist.</div>
    <div v-else-if="!link" class="d-flex justify-center py-16">
        <v-progress-circular indeterminate color="primary" />
    </div>
    <LinkForm v-else :link="link" submit-label="Save changes" :on-submit="save" />
</template>
