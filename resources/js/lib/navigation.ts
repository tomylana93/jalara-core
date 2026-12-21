import type { LucideIcon } from '@lucide/vue';
import { LayoutDashboard, Users } from '@lucide/vue';
import { index as usersIndex } from '@/actions/App/Http/Controllers/Identity/UserController';
import { dashboard } from '@/routes';
import type { RouteDefinition } from '@/wayfinder';

/** A navigable destination. `href` is a Wayfinder GET route definition. */
export type NavigationLink = {
    id: string;
    label: string;
    href: RouteDefinition<'get'>;
    permission?: string;
    icon?: LucideIcon;
};

/**
 * A disclosure that reveals one level of child links. It is not itself a
 * destination, and children cannot nest further.
 */
export type NavigationParent = {
    id: string;
    label: string;
    icon?: LucideIcon;
    children: NavigationLink[];
};

export type NavigationItem = NavigationLink | NavigationParent;

/** A non-clickable label that organizes items; it is not a nesting level. */
export type NavigationGroup = {
    id: string;
    label: string;
    items: NavigationItem[];
};

export type BreadcrumbItem = {
    title: string;
    href: RouteDefinition<'get'>;
};

/**
 * The authenticated sidebar navigation, in display order. Add a domain by
 * appending a group or items here.
 * Client visibility is presentation only: routes enforce authorization.
 */
export const navigation: NavigationGroup[] = [
    {
        id: 'workspace',
        label: 'Workspace',
        items: [
            {
                id: 'dashboard',
                label: 'Dashboard',
                href: dashboard(),
                icon: LayoutDashboard,
            },
        ],
    },
    {
        id: 'administration',
        label: 'Administration',
        items: [
            {
                id: 'users',
                label: 'Users',
                href: usersIndex(),
                permission: 'identity.users.view',
                icon: Users,
            },
        ],
    },
];

export function isNavigationParent(
    item: NavigationItem,
): item is NavigationParent {
    return 'children' in item;
}

export function filterNavigation(
    groups: NavigationGroup[],
    permissions: readonly string[],
): NavigationGroup[] {
    const canSee = (link: NavigationLink): boolean =>
        link.permission === undefined || permissions.includes(link.permission);

    return groups
        .map((group) => ({
            ...group,
            items: group.items.flatMap((item): NavigationItem[] => {
                if (isNavigationParent(item)) {
                    const children = item.children.filter(canSee);

                    return children.length > 0 ? [{ ...item, children }] : [];
                }

                return canSee(item) ? [item] : [];
            }),
        }))
        .filter((group) => group.items.length > 0);
}

const pathOf = (url: string): string =>
    new URL(url, 'http://localhost').pathname.replace(/\/+$/, '');

/**
 * Segment-safe active match: `/users` matches `/users` and `/users/42/edit`,
 * never `/users-archive`. Query strings and fragments are ignored.
 */
export function isActivePath(href: string, currentUrl: string): boolean {
    const path = pathOf(href);
    const current = pathOf(currentUrl);

    return current === path || (path !== '' && current.startsWith(`${path}/`));
}
