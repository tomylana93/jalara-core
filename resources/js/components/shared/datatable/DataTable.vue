<script setup lang="ts" generic="TData extends RowData">
import { router, usePage } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Inbox,
    RotateCcw,
    Search,
} from '@lucide/vue';
import { FlexRender, useTable } from '@tanstack/vue-table';
import type { RowData, SortingState } from '@tanstack/vue-table';
import { useDebounceFn } from '@vueuse/core';
import { computed, onBeforeUnmount, ref, toRef } from 'vue';
import type { Component } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
} from '@/components/ui/card';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Skeleton } from '@/components/ui/skeleton';
import {
    Table,
    TableCaption,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { DataTableFilter } from '@/types';
import { dataTableFeatures } from './dataTable';
import type { DataTableColumnDef } from './dataTable';
import DataTablePagination from './DataTablePagination.vue';
import DataTableToolbar from './DataTableToolbar.vue';
import {
    clearQuery,
    hasActiveQuery,
    parseTableState,
    tableHref,
    withFilter,
    withPerPage,
    withSearch,
    withSort,
} from './tableQuery';
import type { TableState } from './tableQuery';

const props = withDefaults(
    defineProps<{
        columns: DataTableColumnDef<TData>[];
        rows: TData[];
        rowCount: number;
        /** The table's route path without a query string. */
        url: string;
        /** The Inertia prop holding the paginator; only it is reloaded. */
        dataKey: string;
        /** Accessible name of the table. */
        caption: string;
        defaultSort?: string;
        filters?: DataTableFilter[];
        /** Skeleton rows replace the body while deferred props load. */
        loading?: boolean;
        searchPlaceholder?: string;
        pageSizeOptions?: number[];
        emptyTitle?: string;
        emptyDescription?: string;
        emptyIcon?: Component;
    }>(),
    {
        defaultSort: '-created_at',
        filters: () => [],
        loading: false,
        searchPlaceholder: 'Search',
        pageSizeOptions: () => [10, 25, 50, 100],
        emptyTitle: 'Nothing here yet',
        emptyDescription: 'Records will appear here once they exist.',
        emptyIcon: () => Inbox,
    },
);

const page = usePage();

const state = ref<TableState>(
    parseTableState(
        page.url,
        props.filters.map((filter) => filter.key),
        props.defaultSort,
    ),
);

const sorting = computed<SortingState>(() => [
    {
        id: state.value.sort.replace(/^-/, ''),
        desc: state.value.sort.startsWith('-'),
    },
]);

let active = true;

onBeforeUnmount(() => {
    active = false;
});

/** Reload visits that started and have not finished. */
const inFlight = ref(0);

/** A search keystroke waiting for its debounced reload. */
const searchQueued = ref(false);

const pendingReload = computed(() => searchQueued.value || inFlight.value > 0);

const busy = computed(() => props.loading || pendingReload.value);

function visit(next: TableState): void {
    state.value = next;
    searchQueued.value = false;

    if (!active) {
        return;
    }

    router.get(
        tableHref(props.url, next, props.defaultSort),
        {},
        {
            only: [props.dataKey],
            preserveScroll: true,
            preserveState: true,
            replace: true,
            onStart: () => {
                inFlight.value++;
            },
            onFinish: () => {
                inFlight.value--;
            },
        },
    );
}

const visitDebounced = useDebounceFn(visit, 300);

function search(value: string): void {
    searchQueued.value = true;
    state.value = withSearch(state.value, value);
    void visitDebounced(state.value);
}

const table = useTable<typeof dataTableFeatures, TData>({
    features: dataTableFeatures,
    columns: toRef(props, 'columns'),
    data: toRef(props, 'rows'),
    defaultColumn: { enableSorting: false },
    state: {
        get sorting() {
            return sorting.value;
        },
    },
    manualSorting: true,
});

const ariaSort = (sorted: false | 'asc' | 'desc') =>
    sorted === 'asc' ? 'ascending' : sorted === 'desc' ? 'descending' : 'none';
</script>

<template>
    <Card class="w-full min-w-0 gap-0 py-0">
        <CardHeader class="block min-w-0 py-4">
            <DataTableToolbar
                :search="state.search"
                :search-placeholder="searchPlaceholder"
                :filters="filters"
                :filter-values="state.filters"
                :can-reset="hasActiveQuery(state)"
                @update:search="search"
                @update:filter="
                    (key: string, value: string) =>
                        visit(withFilter(state, key, value))
                "
                @reset="visit(clearQuery(state))"
            >
                <slot name="actions" />
            </DataTableToolbar>
        </CardHeader>

        <CardContent class="min-w-0 px-0">
            <span role="status" class="sr-only" data-test="datatable-status">
                {{ busy ? 'Loading' : '' }}
            </span>
            <!-- Horizontal scroll stays inside the table region, never the page. -->
            <div
                class="overflow-x-auto border-y"
                data-test="datatable"
                :aria-busy="busy"
            >
                <Table>
                    <TableCaption class="sr-only">{{ caption }}</TableCaption>
                    <TableHeader>
                        <TableRow
                            v-for="headerGroup in table.getHeaderGroups()"
                            :key="headerGroup.id"
                            class="bg-muted/40"
                        >
                            <TableHead
                                v-for="header in headerGroup.headers"
                                :key="header.id"
                                :aria-sort="
                                    header.column.getCanSort()
                                        ? ariaSort(header.column.getIsSorted())
                                        : undefined
                                "
                            >
                                <Button
                                    v-if="header.column.getCanSort()"
                                    variant="ghost"
                                    size="sm"
                                    class="-ml-3"
                                    @click="
                                        visit(withSort(state, header.column.id))
                                    "
                                >
                                    <FlexRender :header="header" />
                                    <ArrowUp
                                        v-if="
                                            header.column.getIsSorted() ===
                                            'asc'
                                        "
                                        data-icon="inline-end"
                                        aria-hidden="true"
                                    />
                                    <ArrowDown
                                        v-else-if="
                                            header.column.getIsSorted() ===
                                            'desc'
                                        "
                                        data-icon="inline-end"
                                        aria-hidden="true"
                                    />
                                    <ArrowUpDown
                                        v-else
                                        data-icon="inline-end"
                                        aria-hidden="true"
                                    />
                                </Button>
                                <FlexRender v-else :header="header" />
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody
                        class="transition-opacity duration-150 ease-out motion-reduce:transition-none"
                        :class="{ 'opacity-60 delay-100': pendingReload }"
                    >
                        <template v-if="loading">
                            <TableRow v-for="row in state.perPage" :key="row">
                                <TableCell
                                    v-for="column in table.getAllLeafColumns()"
                                    :key="column.id"
                                >
                                    <Skeleton class="h-5 w-full" />
                                </TableCell>
                            </TableRow>
                        </template>
                        <template v-else-if="table.getRowModel().rows.length">
                            <TableRow
                                v-for="row in table.getRowModel().rows"
                                :key="row.id"
                            >
                                <TableCell
                                    v-for="cell in row.getAllCells()"
                                    :key="cell.id"
                                >
                                    <FlexRender :cell="cell" />
                                </TableCell>
                            </TableRow>
                        </template>
                        <TableRow v-else>
                            <TableCell
                                :colspan="table.getAllLeafColumns().length"
                            >
                                <Empty v-if="hasActiveQuery(state)">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon">
                                            <Search aria-hidden="true" />
                                        </EmptyMedia>
                                        <EmptyTitle
                                            >No matching results</EmptyTitle
                                        >
                                        <EmptyDescription>
                                            Try a different search or reset the
                                            filters.
                                        </EmptyDescription>
                                    </EmptyHeader>
                                    <EmptyContent>
                                        <Button
                                            variant="outline"
                                            data-test="datatable-reset-query"
                                            @click="visit(clearQuery(state))"
                                        >
                                            <RotateCcw
                                                data-icon="inline-start"
                                                aria-hidden="true"
                                            />
                                            Reset filters
                                        </Button>
                                    </EmptyContent>
                                </Empty>
                                <Empty v-else>
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon">
                                            <component
                                                :is="emptyIcon"
                                                aria-hidden="true"
                                            />
                                        </EmptyMedia>
                                        <EmptyTitle>{{
                                            emptyTitle
                                        }}</EmptyTitle>
                                        <EmptyDescription>
                                            {{ emptyDescription }}
                                        </EmptyDescription>
                                    </EmptyHeader>
                                    <EmptyContent
                                        v-if="$slots['empty-actions']"
                                    >
                                        <slot name="empty-actions" />
                                    </EmptyContent>
                                </Empty>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>
        </CardContent>

        <CardFooter class="py-4">
            <DataTablePagination
                :page="state.page"
                :per-page="state.perPage"
                :row-count="rowCount"
                :visible-rows="rows.length"
                :page-size-options="pageSizeOptions"
                @update:page="visit({ ...state, page: $event })"
                @update:per-page="visit(withPerPage(state, $event))"
            />
        </CardFooter>
    </Card>
</template>
