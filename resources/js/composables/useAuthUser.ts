import { usePage } from '@inertiajs/vue3';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import type { AuthUser } from '@/types';

/**
 * The signed-in user summary for components rendered inside authenticated
 * layouts. Throws when used on a guest page, where `auth.user` is null.
 */
export function useAuthUser(): ComputedRef<AuthUser> {
    const page = usePage();

    return computed(() => {
        const user = page.props.auth.user;

        if (user === null) {
            throw new Error('useAuthUser() requires an authenticated page.');
        }

        return user;
    });
}
