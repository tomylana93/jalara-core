import { expect, test } from 'vite-plus/test';
import {
    clearQuery,
    hasActiveQuery,
    parseTableState,
    tableHref,
    toggleSort,
    withFilter,
    withPerPage,
    withSearch,
    withSort,
} from './tableQuery';

const base = () =>
    parseTableState(
        '/users?filter[status]=active&page=3&per_page=25&sort=name',
        ['status', 'role'],
        '-created_at',
    );

test('parses the URL state and falls back to defaults', () => {
    expect(base()).toEqual({
        page: 3,
        perPage: 25,
        sort: 'name',
        search: '',
        filters: { status: 'active', role: '' },
    });
    expect(parseTableState('/users?page=-1&per_page=x', [], '-id')).toEqual({
        page: 1,
        perPage: 10,
        sort: '-id',
        search: '',
        filters: {},
    });
});

test('toggling a sort flips direction on the same column and starts ascending otherwise', () => {
    expect(toggleSort('name', 'name')).toBe('-name');
    expect(toggleSort('-name', 'name')).toBe('name');
    expect(toggleSort('-created_at', 'email')).toBe('email');
    expect(withSort(base(), 'email')).toMatchObject({ sort: 'email', page: 1 });
});

test('changing a filter, the search or the page size returns to page 1', () => {
    expect(withFilter(base(), 'role', 'Admin')).toMatchObject({
        page: 1,
        filters: { status: 'active', role: 'Admin' },
    });
    expect(withSearch(base(), 'ann').page).toBe(1);
    expect(withPerPage(base(), 50)).toMatchObject({ page: 1, perPage: 50 });
});

test('builds a URL without default values and encodes filters', () => {
    expect(tableHref('/users', base(), '-created_at')).toBe(
        '/users?filter%5Bstatus%5D=active&sort=name&per_page=25&page=3',
    );
    const reset = clearQuery(base());
    expect(hasActiveQuery(base())).toBe(true);
    expect(hasActiveQuery(reset)).toBe(false);
    expect(
        tableHref(
            '/users',
            { ...reset, sort: '-created_at', perPage: 10 },
            '-created_at',
        ),
    ).toBe('/users');
});
