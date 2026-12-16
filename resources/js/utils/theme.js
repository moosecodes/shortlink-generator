import { useTheme } from 'vuetify';

const STORAGE_KEY = 'shortlink-theme';

export const initialTheme = () => {
    if (typeof window === 'undefined') return 'dark';
    const saved = window.localStorage.getItem(STORAGE_KEY);
    return saved === 'light' || saved === 'dark' ? saved : 'dark';
};

// Tailwind (Jetstream pages) follows the same choice via the `dark` class.
export const applyDocumentTheme = (name) => {
    if (typeof document === 'undefined') return;
    document.documentElement.classList.toggle('dark', name === 'dark');
    document.documentElement.style.colorScheme = name;
};

export const useThemeToggle = () => {
    const theme = useTheme();

    const toggleTheme = () => {
        const next = theme.global.current.value.dark ? 'light' : 'dark';
        theme.global.name.value = next;
        window.localStorage.setItem(STORAGE_KEY, next);
        applyDocumentTheme(next);
    };

    return { theme, toggleTheme };
};
