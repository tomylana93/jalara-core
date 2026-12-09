import type { LucideIcon } from '@lucide/vue';
import { LayoutDashboard } from '@lucide/vue';
import { dashboard } from '@/routes';
import type { RouteDefinition } from '@/wayfinder';

/** A navigable destination. `href` is a Wayfinder GET route definition. */
export type NavigationLink = {
    id: string;
    label: string;
    href: RouteDefinition<'get'>;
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
 * appending a group or items here; shell components render it unchanged.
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
];

export function isNavigationParent(
    item: NavigationItem,
): item is NavigationParent {
    return 'children' in item;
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
