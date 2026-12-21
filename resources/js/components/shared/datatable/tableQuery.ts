/** Query-string state of a server-side table: `filter[...]`, `sort`, `page` and `per_page`. */
export type TableState = {
    page: number;
    perPage: number;
    /** A column id; a leading `-` sorts descending. */
    sort: string;
    search: string;
    filters: Record<string, string>;
};

export const defaultPerPage = 10;

export function parseTableState(
    url: string,
    filterKeys: string[],
    defaultSort: string,
): TableState {
    const params = new URL(url, 'http://localhost').searchParams;
    const page = Number(params.get('page'));
    const perPage = Number(params.get('per_page'));

    return {
        page: Number.isInteger(page) && page > 0 ? page : 1,
        perPage:
            Number.isInteger(perPage) && perPage > 0 ? perPage : defaultPerPage,
        sort: params.get('sort') ?? defaultSort,
        search: params.get('filter[search]') ?? '',
        filters: Object.fromEntries(
            filterKeys.map((key) => [key, params.get(`filter[${key}]`) ?? '']),
        ),
    };
}

/** Clicking the sorted column flips its direction; any other column sorts ascending. */
export function toggleSort(sort: string, column: string): string {
    return sort === column ? `-${column}` : column;
}

/** Any change to the result set returns to the first page. */
export function resetPage(state: TableState): TableState {
    return { ...state, page: 1 };
}

export function withSort(state: TableState, column: string): TableState {
    return resetPage({ ...state, sort: toggleSort(state.sort, column) });
}

export function withFilter(
    state: TableState,
    key: string,
    value: string,
): TableState {
    return resetPage({ ...state, filters: { ...state.filters, [key]: value } });
}

export function withSearch(state: TableState, search: string): TableState {
    return resetPage({ ...state, search });
}

export function withPerPage(state: TableState, perPage: number): TableState {
    return resetPage({ ...state, perPage });
}

export function clearQuery(state: TableState): TableState {
    return resetPage({
        ...state,
        search: '',
        filters: Object.fromEntries(
            Object.keys(state.filters).map((k) => [k, '']),
        ),
    });
}

export function hasActiveQuery(state: TableState): boolean {
    return (
        state.search.trim() !== '' ||
        Object.values(state.filters).some((value) => value !== '')
    );
}

/** Builds the table URL, omitting values equal to the server defaults. */
export function tableHref(
    path: string,
    state: TableState,
    defaultSort: string,
): string {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(state.filters)) {
        if (value !== '') {
            params.set(`filter[${key}]`, value);
        }
    }

    if (state.search.trim() !== '') {
        params.set('filter[search]', state.search);
    }

    if (state.sort !== defaultSort) {
        params.set('sort', state.sort);
    }

    if (state.perPage !== defaultPerPage) {
        params.set('per_page', String(state.perPage));
    }

    if (state.page > 1) {
        params.set('page', String(state.page));
    }

    const query = params.toString();

    return query === '' ? path : `${path}?${query}`;
}
