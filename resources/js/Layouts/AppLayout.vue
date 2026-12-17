<script setup>
import ApplicationMark from '@/Components/ApplicationMark.vue';
import Banner from '@/Components/Banner.vue';
import NavigationDrawer from '@/Components/Navigation/NavigationDrawer.vue';
import { useThemeToggle } from '@/utils/theme';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    VApp,
    VAppBar,
    VAvatar,
    VBtn,
    VDivider,
    VIcon,
    VImg,
    VList,
    VListItem,
    VMain,
    VMenu,
    VSpacer,
} from 'vuetify/components';

defineProps({
    title: String,
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const { theme, toggleTheme } = useThemeToggle();
const isDark = computed(() => theme.global.current.value.dark);

const logout = () => router.post(route('logout'));
</script>

<template>
    <v-app>
        <Head :title="title" />

        <Banner />

        <v-app-bar flat height="64" class="app-bar">
            <Link
                :href="route('dashboard')"
                class="d-flex align-center ga-2 text-decoration-none ml-4"
            >
                <ApplicationMark style="height: 30px; width: 30px" />
                <span class="text-h6 font-weight-bold text-high-emphasis">
                    Shortlinks
                </span>
            </Link>

            <v-spacer />

            <v-btn
                color="primary"
                variant="flat"
                prepend-icon="mdi-plus"
                class="mr-2"
                :href="route('link.create')"
            >
                New link
            </v-btn>

            <v-btn
                :icon="isDark ? 'mdi-weather-sunny' : 'mdi-weather-night'"
                variant="text"
                :aria-label="isDark ? 'Switch to light theme' : 'Switch to dark theme'"
                @click="toggleTheme"
            />

            <v-menu location="bottom end">
                <template #activator="{ props }">
                    <v-btn v-bind="props" variant="text" class="mr-2 px-2" height="44">
                        <v-avatar size="32" class="mr-2">
                            <v-img :src="user.profile_photo_url" :alt="user.name" />
                        </v-avatar>
                        <span class="d-none d-sm-inline text-body-2">{{ user.name }}</span>
                        <v-icon icon="mdi-chevron-down" size="18" class="ml-1" />
                    </v-btn>
                </template>

                <v-list density="compact" min-width="220" class="py-2">
                    <v-list-item :title="user.name" :subtitle="user.email" />
                    <v-divider class="my-2" />
                    <v-list-item
                        prepend-icon="mdi-account-outline"
                        title="Profile"
                        :href="route('profile.show')"
                    />
                    <v-list-item
                        v-if="$page.props.jetstream.hasApiFeatures"
                        prepend-icon="mdi-key-outline"
                        title="API tokens"
                        :href="route('api-tokens.index')"
                    />
                    <v-divider class="my-2" />
                    <v-list-item prepend-icon="mdi-logout" title="Log out" @click="logout" />
                </v-list>
            </v-menu>
        </v-app-bar>

        <NavigationDrawer />

        <v-main>
            <div class="mx-auto px-4 py-8 px-sm-6 px-lg-8" style="max-width: 1200px">
                <slot />
            </div>
        </v-main>
    </v-app>
</template>

<style scoped>
.app-bar {
    border-bottom: 1px solid rgb(var(--v-theme-border)) !important;
    background: rgb(var(--v-theme-background)) !important;
}
</style>
