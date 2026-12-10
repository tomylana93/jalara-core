import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import AccountLayout from '@/layouts/account/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

// VITE_APP_NAME mirrors APP_NAME, the single application identity.
const appName = import.meta.env.VITE_APP_NAME ?? '';

void createInertiaApp({
    title: (title) => [title, appName].filter(Boolean).join(' - '),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome' || name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('account/'):
                return [AppLayout, AccountLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: 'var(--primary)',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
