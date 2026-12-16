<script setup>
import LinkCard from '@/Components/Link/LinkCard.vue';
import PageHeaderComponent from '@/Components/PageHeaderComponent.vue';
import { engagements, isExpired } from '@/utils/format';
import { fetchUserShortlinks } from '@/utils/requests';
import { computed, onMounted, ref } from 'vue';
import { VBtn, VBtnToggle, VIcon, VProgressCircular, VSelect, VTextField } from 'vuetify/components';

const links = ref([]);
const loading = ref(true);
const status = ref('all');
const sort = ref('newest');
const search = ref('');

const sortOptions = [
    { title: 'Newest first', value: 'newest' },
    { title: 'Oldest first', value: 'oldest' },
    { title: 'Most clicks', value: 'most' },
    { title: 'Fewest clicks', value: 'fewest' },
];

const matchesStatus = (link) => {
    switch (status.value) {
        case 'active':
            return link.is_active && !isExpired(link);
        case 'paused':
            return !link.is_active;
        case 'expired':
            return isExpired(link);
        default:
            return true;
    }
};

const matchesSearch = (link) => {
    const term = search.value.trim().toLowerCase();
    if (!term) return true;
    return [link.title, link.short_code, link.target_url].some((field) =>
        (field ?? '').toLowerCase().includes(term),
    );
};

const sorters = {
    newest: (a, b) => new Date(b.created_at) - new Date(a.created_at),
    oldest: (a, b) => new Date(a.created_at) - new Date(b.created_at),
    most: (a, b) => engagements(b) - engagements(a),
    fewest: (a, b) => engagements(a) - engagements(b),
};

const visibleLinks = computed(() =>
    links.value.filter((link) => matchesStatus(link) && matchesSearch(link)).sort(sorters[sort.value]),
);

const replaceLink = (updated) => {
    links.value = links.value.map((link) => (link.id === updated.id ? updated : link));
};

const removeLink = (removed) => {
    links.value = links.value.filter((link) => link.id !== removed.id);
};

onMounted(async () => {
    links.value = (await fetchUserShortlinks()) ?? [];
    loading.value = false;
});
</script>

<template>
    <PageHeaderComponent title="Links" :subtitle="`${links.length} short ${links.length === 1 ? 'link' : 'links'}`">
        <template #actions>
            <v-btn color="primary" prepend-icon="mdi-plus" :href="route('link.create')">New link</v-btn>
        </template>
    </PageHeaderComponent>

    <div class="d-flex flex-wrap align-center ga-3 mb-6">
        <v-text-field
            v-model="search"
            prepend-inner-icon="mdi-magnify"
            placeholder="Search by title, code or URL"
            hide-details
            clearable
            density="compact"
            style="max-width: 340px; min-width: 220px"
        />
        <v-btn-toggle v-model="status" mandatory variant="outlined" divided density="compact" color="primary">
            <v-btn value="all">All</v-btn>
            <v-btn value="active">Active</v-btn>
            <v-btn value="paused">Paused</v-btn>
            <v-btn value="expired">Expired</v-btn>
        </v-btn-toggle>
        <v-select
            v-model="sort"
            :items="sortOptions"
            hide-details
            density="compact"
            style="max-width: 200px; min-width: 170px"
            class="ml-auto"
        />
    </div>

    <div v-if="loading" class="d-flex justify-center py-16">
        <v-progress-circular indeterminate color="primary" />
    </div>

    <div v-else-if="!links.length" class="app-panel rounded-xl pa-12 text-center">
        <v-icon icon="mdi-link-variant-plus" size="48" class="text-muted mb-4" />
        <h2 class="text-h6 font-weight-bold mb-1">No links yet</h2>
        <p class="text-muted mb-6">Create your first short link to start tracking clicks.</p>
        <v-btn color="primary" prepend-icon="mdi-plus" :href="route('link.create')">Create a link</v-btn>
    </div>

    <div v-else-if="!visibleLinks.length" class="app-panel rounded-xl pa-10 text-center text-muted">
        No links match these filters.
    </div>

    <div v-else class="d-flex flex-column ga-4">
        <LinkCard
            v-for="link in visibleLinks"
            :key="link.id"
            :link="link"
            @updated="replaceLink"
            @deleted="removeLink"
        />
    </div>
</template>
