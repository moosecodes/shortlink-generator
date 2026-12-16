import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Brand pink, used where Jetstream's components used indigo.
                brand: {
                    50: '#fff1f3',
                    100: '#ffe0e6',
                    200: '#ffc6d1',
                    300: '#ff9aad',
                    400: '#ff5f80',
                    500: '#fe2c55',
                    600: '#e11d48',
                    700: '#be123c',
                    800: '#9f1239',
                    900: '#881337',
                },
                // Dark surfaces matching the Vuetify dark theme.
                gray: {
                    700: '#262c38',
                    800: '#161a22',
                    900: '#0e1117',
                },
            },
        },
    },

    plugins: [forms, typography],
};
