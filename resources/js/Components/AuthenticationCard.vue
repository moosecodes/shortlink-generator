<template>
    <div
        class="flex min-h-screen flex-col items-center bg-gray-50 px-4 pt-6 dark:bg-gray-900 sm:justify-center sm:pt-0"
        style="background-image: radial-gradient(600px 300px at 50% 0%, rgba(254, 44, 85, 0.14), transparent 70%)"
    >
        <div>
            <slot name="logo" />
        </div>

        <div
            class="mt-8 w-full overflow-hidden border border-gray-200 bg-[#ffffff] px-8 py-7 shadow-xl shadow-black/5 dark:border-gray-700 dark:bg-gray-800 sm:max-w-md sm:rounded-2xl"
        >
            <slot />
        </div>
    </div>
</template>
