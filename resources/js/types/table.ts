import type { Component } from 'vue';

/** A server-driven select filter, sent as `filter[key]`. */
export type DataTableFilter = {
    key: string;
    label: string;
    options: SelectOption[];
};

export type SelectOption = {
    value: string;
    label: string;
};

/** The paginated shape Laravel serializes for a LengthAwarePaginator. */
export type TablePaginator<T> = {
    data: T[];
    current_page: number;
    per_page: number;
    total: number;
};

/** A navigation entry in a row's actions menu. */
export type DataTableRowAction = {
    label: string;
    href: string;
    icon?: Component;
};
