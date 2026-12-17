<script setup>
import ApplicationMark from '@/Components/ApplicationMark.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <Link :href="'/'" class="flex items-center gap-3">
        <ApplicationMark class="size-11" />
        <span class="text-2xl font-bold text-gray-900 dark:text-gray-100">Shortlinks</span>
    </Link>
</template>
