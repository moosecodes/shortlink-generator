<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center rounded-lg border border-transparent bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white transition duration-150 ease-in-out hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 active:bg-brand-700 disabled:opacity-50 dark:focus:ring-offset-gray-800"
    >
        <slot />
    </button>
</template>
