import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import AccountLayout from '@/layouts/account/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import type { SharedPageProps } from '@/types/shared';

// VITE_APP_NAME mirrors APP_NAME, the single application identity.
const appName = import.meta.env.VITE_APP_NAME ?? '';

void createInertiaApp({
    nonce:
        typeof document === 'undefined'
            ? undefined
            : document.querySelector<HTMLMetaElement>('meta[name="csp-nonce"]')
                  ?.content,
    title: (title) => [title, appName].filter(Boolean).join(' - '),
    layout: (name, page) => {
        const auth = page.props.auth as SharedPageProps['auth'] | undefined;
        switch (true) {
            case name === 'Error':
                return (page.props.status === 403 ||
                    page.props.status === 404) &&
                    auth?.user
                    ? AppLayout
                    : AuthLayout;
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
