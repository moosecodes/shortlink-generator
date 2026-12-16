import '@mdi/font/css/materialdesignicons.css';
import { createVuetify } from 'vuetify';
import { aliases, mdi } from 'vuetify/iconsets/mdi';
import 'vuetify/styles';
import { applyDocumentTheme, initialTheme } from './utils/theme';

const defaultTheme = initialTheme();
applyDocumentTheme(defaultTheme);

const shared = {
    success: '#22c55e',
    warning: '#f59e0b',
    error: '#ef4444',
    info: '#38bdf8',
};

const vuetify = createVuetify({
    icons: {
        defaultSet: 'mdi',
        aliases,
        sets: { mdi },
    },
    theme: {
        defaultTheme,
        themes: {
            dark: {
                dark: true,
                colors: {
                    ...shared,
                    background: '#0e1117',
                    surface: '#161a22',
                    'surface-bright': '#1d222c',
                    'surface-variant': '#232937',
                    'on-surface-variant': '#c9cdd6',
                    border: '#262c38',
                    muted: '#8b93a7',
                    primary: '#fe2c55',
                    secondary: '#8b93a7',
                },
                variables: {
                    'border-color': '#ffffff',
                    'border-opacity': 0.08,
                    'high-emphasis-opacity': 0.94,
                    'medium-emphasis-opacity': 0.68,
                },
            },
            light: {
                dark: false,
                colors: {
                    ...shared,
                    background: '#f6f7fb',
                    surface: '#ffffff',
                    'surface-bright': '#ffffff',
                    'surface-variant': '#eef0f5',
                    'on-surface-variant': '#3b4250',
                    border: '#e4e7ee',
                    muted: '#6b7280',
                    primary: '#e11d48',
                    secondary: '#6b7280',
                },
                variables: {
                    'border-color': '#0f172a',
                    'border-opacity': 0.1,
                },
            },
        },
    },
    defaults: {
        VBtn: { rounded: 'lg', class: 'text-none font-weight-semibold', elevation: 0 },
        VCard: { rounded: 'xl', elevation: 0 },
        VChip: { rounded: 'lg', size: 'small' },
        VTextField: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VSelect: { variant: 'outlined', density: 'comfortable', color: 'primary' },
        VSwitch: { color: 'success', inset: true, density: 'compact', hideDetails: true },
        VBtnToggle: { rounded: 'lg', density: 'comfortable' },
        VTooltip: { location: 'top' },
    },
});

export default vuetify;
