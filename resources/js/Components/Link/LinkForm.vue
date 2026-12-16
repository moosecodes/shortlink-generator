<script setup>
import { computed, reactive, ref } from 'vue';
import {
    VAlert,
    VBtn,
    VCol,
    VIcon,
    VRow,
    VTextField,
} from 'vuetify/components';

const props = defineProps({
    // Existing link when editing; omitted when creating.
    link: { type: Object, default: null },
    submitLabel: { type: String, default: 'Create link' },
    // async (payload) => void; throws axios errors on failure.
    onSubmit: { type: Function, required: true },
});

const editing = computed(() => !!props.link);
const UTM_KEYS = [
    'utm_source',
    'utm_medium',
    'utm_campaign',
    'utm_term',
    'utm_content',
];

const form = reactive({
    title: props.link?.title ?? '',
    target_url: props.link?.target_url ?? '',
    short_code: props.link?.short_code ?? '',
    params: (props.link?.metadatas ?? []).map(({ meta_key, meta_value }) => ({
        key: meta_key,
        value: meta_value,
    })),
});

const errors = ref({});
const generalError = ref('');
const submitting = ref(false);

const shortBase = computed(() => {
    try {
        return `${new URL(window.location.origin).host}/`;
    } catch {
        return '/';
    }
});

const rules = {
    required: (v) => !!(v ?? '').trim() || 'Required',
    url: (v) => {
        try {
            const url = new URL(v);
            return (
                ['http:', 'https:'].includes(url.protocol) ||
                'Must start with http:// or https://'
            );
        } catch {
            return 'Enter a full URL, e.g. https://example.com';
        }
    },
    code: (v) =>
        !v ||
        /^[A-Za-z0-9_-]{3,64}$/.test(v) ||
        '3–64 letters, numbers, - or _',
};

const filledParams = computed(() =>
    form.params.filter((p) => p.key.trim() && p.value !== ''),
);

const previewUrl = computed(() => {
    try {
        const url = new URL(form.target_url);
        filledParams.value.forEach((p) =>
            url.searchParams.set(p.key.trim(), p.value),
        );
        return url.toString();
    } catch {
        return '';
    }
});

const hasUtm = computed(() =>
    UTM_KEYS.every((key) => form.params.some((p) => p.key === key)),
);

const addUtm = () => {
    UTM_KEYS.filter((key) => !form.params.some((p) => p.key === key)).forEach(
        (key) => form.params.push({ key, value: '' }),
    );
};

const addParam = () => form.params.push({ key: '', value: '' });
const removeParam = (index) => form.params.splice(index, 1);

const fieldError = (...names) =>
    names.map((n) => errors.value[n]?.[0]).find(Boolean);

const submit = async () => {
    errors.value = {};
    generalError.value = '';
    submitting.value = true;

    const payload = {
        title: form.title || null,
        target_url: form.target_url,
        metadatas: form.params.map((p) => ({
            meta_key: p.key.trim(),
            meta_value: p.value,
        })),
        ...(editing.value
            ? { id: props.link.id, short_code: form.short_code }
            : { custom_short_code: form.short_code || null }),
    };

    try {
        await props.onSubmit(payload);
    } catch (error) {
        if (error?.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};
            generalError.value = fieldError('metadatas') ?? '';
        } else {
            // 403: Laravel's "verified" middleware, e.g. an unconfirmed email address.
            generalError.value =
                error?.response?.data?.error ??
                (error?.response?.status === 403
                    ? error.response.data?.message
                    : null) ??
                'Something went wrong. Please try again.';
        }
    } finally {
        submitting.value = false;
    }
};
</script>

<template>
    <v-row>
        <v-col cols="12" lg="8">
            <form class="d-flex flex-column ga-6" @submit.prevent="submit">
                <section class="app-panel pa-6 rounded-xl">
                    <h2 class="text-h6 font-weight-bold mb-1">Destination</h2>
                    <p class="text-body-2 text-muted mb-5">
                        Where people go when they open your link.
                    </p>

                    <v-text-field
                        v-model="form.target_url"
                        label="Destination URL"
                        placeholder="https://example.com/landing-page"
                        prepend-inner-icon="mdi-web"
                        :rules="[rules.required, rules.url]"
                        :error-messages="fieldError('target_url')"
                        autofocus
                        class="mb-2"
                    />
                    <v-text-field
                        v-model="form.title"
                        label="Title (optional)"
                        placeholder="Spring newsletter"
                        :error-messages="fieldError('title')"
                    />
                </section>

                <section class="app-panel pa-6 rounded-xl">
                    <h2 class="text-h6 font-weight-bold mb-1">Short link</h2>
                    <p class="text-body-2 text-muted mb-5">
                        {{
                            editing
                                ? 'Change the code people type or click.'
                                : 'Choose a code, or leave it blank for a random one.'
                        }}
                    </p>

                    <v-text-field
                        v-model="form.short_code"
                        :label="
                            editing
                                ? 'Short code'
                                : 'Custom short code (optional)'
                        "
                        placeholder="spring-sale"
                        :prefix="shortBase"
                        :rules="
                            editing
                                ? [rules.required, rules.code]
                                : [rules.code]
                        "
                        :error-messages="
                            fieldError('custom_short_code', 'short_code')
                        "
                    />
                </section>

                <section class="app-panel pa-6 rounded-xl">
                    <div
                        class="d-flex align-start justify-space-between ga-3 mb-5 flex-wrap"
                    >
                        <div>
                            <h2 class="text-h6 font-weight-bold mb-1">
                                Parameters
                            </h2>
                            <p class="text-body-2 text-muted">
                                Added to the destination URL, e.g. for UTM
                                tracking.
                            </p>
                        </div>
                        <div class="d-flex ga-2">
                            <v-btn
                                v-if="!hasUtm"
                                variant="tonal"
                                size="small"
                                prepend-icon="mdi-tag-outline"
                                @click="addUtm"
                            >
                                Add UTM fields
                            </v-btn>
                            <v-btn
                                variant="tonal"
                                size="small"
                                prepend-icon="mdi-plus"
                                @click="addParam"
                                >Add parameter</v-btn
                            >
                        </div>
                    </div>

                    <p
                        v-if="!form.params.length"
                        class="text-body-2 text-muted"
                    >
                        No parameters.
                    </p>

                    <div
                        v-for="(param, index) in form.params"
                        :key="index"
                        class="d-flex align-start ga-3"
                    >
                        <v-text-field
                            v-model="param.key"
                            label="Key"
                            placeholder="utm_source"
                            density="compact"
                        />
                        <v-text-field
                            v-model="param.value"
                            label="Value"
                            placeholder="newsletter"
                            density="compact"
                        />
                        <v-btn
                            icon="mdi-close"
                            variant="text"
                            size="small"
                            class="mt-1"
                            :aria-label="`Remove ${param.key || 'parameter'}`"
                            @click="removeParam(index)"
                        />
                    </div>
                    <p
                        v-if="form.params.length"
                        class="text-caption text-muted"
                    >
                        Rows with an empty key or value are skipped.
                    </p>
                </section>

                <v-alert
                    v-if="generalError"
                    type="error"
                    variant="tonal"
                    density="compact"
                    >{{ generalError }}</v-alert
                >

                <div class="d-flex ga-3">
                    <v-btn
                        type="submit"
                        color="primary"
                        size="large"
                        :loading="submitting"
                        >{{ submitLabel }}</v-btn
                    >
                    <v-btn
                        variant="text"
                        size="large"
                        :href="route('manage.links')"
                        >Cancel</v-btn
                    >
                </div>
            </form>
        </v-col>

        <v-col cols="12" lg="4">
            <aside class="app-panel pa-6 preview rounded-xl">
                <h2 class="text-subtitle-1 font-weight-bold mb-4">Preview</h2>

                <div class="text-caption text-muted mb-1">Short link</div>
                <div class="font-weight-semibold text-primary text-break mb-5">
                    {{ shortBase
                    }}{{ form.short_code || (editing ? '' : '••••••••') }}
                </div>

                <div class="d-flex mb-5 justify-center">
                    <v-icon icon="mdi-arrow-down" class="text-muted" />
                </div>

                <div class="text-caption text-muted mb-1">Redirects to</div>
                <div v-if="previewUrl" class="text-body-2 text-break font-mono">
                    {{ previewUrl }}
                </div>
                <div v-else class="text-body-2 text-muted">
                    Enter a destination URL
                </div>
            </aside>
        </v-col>
    </v-row>
</template>

<style scoped>
.preview {
    position: sticky;
    top: 88px;
}
</style>
