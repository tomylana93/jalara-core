import type { Auth } from './auth';

/** Props shared with every Inertia page by `HandleInertiaRequests::share()`. */
export type SharedPageProps = {
    app: {
        name: string;
    };
    auth: Auth;
    preferences: {
        sidebarOpen: boolean;
    };
};
