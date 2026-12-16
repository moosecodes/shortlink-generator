<script setup>
import CopyButton from '@/Components/CopyButton.vue';
import { deleteShortlink, toggleActivation } from '@/utils/requests';
import { compactNumber, displayUrl, formatDate, isExpired, isNew } from '@/utils/format';
import { computed, ref } from 'vue';
import {
    VBtn,
    VChip,
    VIcon,
    VList,
    VListItem,
    VMenu,
    VSwitch,
    VTooltip,
} from 'vuetify/components';

const props = defineProps({
    link: { type: Object, required: true },
});

const emit = defineEmits(['deleted', 'updated']);

const saving = ref(false);
const expired = computed(() => isExpired(props.link));

const status = computed(() => {
    if (expired.value) return { label: 'Expired', color: 'warning', icon: 'mdi-clock-alert-outline' };
    if (props.link.is_active) return { label: 'Active', color: 'success', icon: 'mdi-circle-medium' };
    return { label: 'Paused', color: 'secondary', icon: 'mdi-pause' };
});

const stats = computed(() => [
    { label: 'Clicks', value: props.link.total_clicks, icon: 'mdi-cursor-default-click-outline' },
    { label: 'Unique', value: props.link.unique_clicks, icon: 'mdi-account-outline' },
    { label: 'QR scans', value: props.link.qr_scans, icon: 'mdi-qrcode' },
]);

const toggle = async () => {
    saving.value = true;
    const result = await toggleActivation(props.link.id, props.link.is_active);
    saving.value = false;

    // Only reflect the change when the server confirmed it.
    if (result?.shortlink) {
        emit('updated', { ...props.link, is_active: !!result.shortlink.is_active });
    }
};

const remove = async () => {
    if (await deleteShortlink(props.link.short_code)) {
        emit('deleted', props.link);
    }
};
</script>

<template>
    <article class="app-panel rounded-xl pa-5" :class="{ 'link-card--paused': !link.is_active }">
        <div class="d-flex flex-wrap align-start justify-space-between ga-3">
            <div class="min-w-0 flex-grow-1">
                <div class="d-flex align-center flex-wrap ga-2 mb-1">
                    <h3 class="text-subtitle-1 font-weight-bold text-truncate">
                        {{ link.title || `/${link.short_code}` }}
                    </h3>
                    <v-chip :color="status.color" variant="tonal" :prepend-icon="status.icon">
                        {{ status.label }}
                    </v-chip>
                    <v-chip v-if="isNew(link)" color="primary" variant="tonal">New</v-chip>
                </div>

                <div class="d-flex align-center ga-1">
                    <a
                        :href="link.short_url"
                        target="_blank"
                        rel="noopener"
                        class="text-primary font-weight-semibold text-decoration-none text-truncate"
                    >
                        {{ displayUrl(link.short_url) }}
                    </a>
                    <CopyButton :text="link.short_url" size="x-small" />
                </div>

                <div class="d-flex align-center ga-1 text-body-2 text-muted min-w-0">
                    <v-icon icon="mdi-subdirectory-arrow-right" size="16" />
                    <span class="text-truncate" :title="link.target_url">{{ displayUrl(link.target_url) }}</span>
                </div>
            </div>

            <div class="d-flex align-center ga-1">
                <v-tooltip :text="link.is_active ? 'Pause link' : 'Activate link'">
                    <template #activator="{ props: tooltip }">
                        <div v-bind="tooltip">
                            <v-switch
                                :model-value="!!link.is_active"
                                :loading="saving"
                                :disabled="saving"
                                :aria-label="link.is_active ? 'Pause link' : 'Activate link'"
                                @update:model-value="toggle"
                            />
                        </div>
                    </template>
                </v-tooltip>

                <v-menu location="bottom end">
                    <template #activator="{ props: menu }">
                        <v-btn v-bind="menu" icon="mdi-dots-vertical" variant="text" size="small" aria-label="More actions" />
                    </template>
                    <v-list density="compact" min-width="180">
                        <v-list-item
                            prepend-icon="mdi-open-in-new"
                            title="Open link"
                            :href="link.short_url"
                            target="_blank"
                        />
                        <v-list-item
                            prepend-icon="mdi-pencil-outline"
                            title="Edit"
                            :href="route('link.update', { linkShortCode: link.short_code })"
                        />
                        <v-list-item
                            prepend-icon="mdi-delete-outline"
                            title="Delete"
                            base-color="error"
                            @click="remove"
                        />
                    </v-list>
                </v-menu>
            </div>
        </div>

        <div class="link-card__footer d-flex flex-wrap align-center justify-space-between ga-4 mt-4 pt-4">
            <div class="d-flex flex-wrap ga-6">
                <div v-for="stat in stats" :key="stat.label" class="d-flex align-center ga-2">
                    <v-icon :icon="stat.icon" size="18" class="text-muted" />
                    <span class="font-weight-bold tabular-nums">{{ compactNumber(stat.value) }}</span>
                    <span class="text-body-2 text-muted">{{ stat.label }}</span>
                </div>
            </div>

            <div class="d-flex align-center ga-4">
                <span class="text-body-2 text-muted">
                    {{ formatDate(link.created_at) }}
                    &middot;
                    {{ link.expires_at ? `${expired ? 'Expired' : 'Expires'} ${formatDate(link.expires_at)}` : 'No expiry' }}
                </span>
                <v-btn
                    variant="tonal"
                    size="small"
                    prepend-icon="mdi-chart-line"
                    :href="route('link.analytics', { shortlink_id: link.id })"
                >
                    Analytics
                </v-btn>
            </div>
        </div>
    </article>
</template>

<style scoped>
.link-card__footer {
    border-top: 1px solid rgb(var(--v-theme-border));
}

.link-card--paused {
    opacity: 0.72;
}
</style>
