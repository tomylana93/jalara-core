import { expect, test } from 'vite-plus/test';
import { filterNavigation } from './navigation';
import type { NavigationGroup, NavigationLink } from './navigation';

const open: NavigationLink = {
    id: 'home',
    label: 'Home',
    href: { url: '/', method: 'get' },
};
const users: NavigationLink = {
    id: 'users',
    label: 'Users',
    href: { url: '/users', method: 'get' },
    permission: 'identity.users.view',
};
const roles: NavigationLink = {
    id: 'roles',
    label: 'Roles',
    href: { url: '/roles', method: 'get' },
    permission: 'identity.roles.view',
};
const admin = { id: 'admin', label: 'Admin', children: [users, roles] };
const groups: NavigationGroup[] = [
    { id: 'workspace', label: 'Workspace', items: [open, users, admin] },
    { id: 'access', label: 'Access', items: [roles] },
];

test('keeps open links and hides denied links, empty parents and empty groups', () => {
    expect(filterNavigation(groups, [])).toEqual([
        { ...groups[0], items: [open] },
    ]);
});

test('keeps permitted links and parents with visible children', () => {
    expect(filterNavigation(groups, ['identity.users.view'])).toEqual([
        { ...groups[0], items: [open, users, { ...admin, children: [users] }] },
    ]);
    expect(admin.children).toEqual([users, roles]);
});
