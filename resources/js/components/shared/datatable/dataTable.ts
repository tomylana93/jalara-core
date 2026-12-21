import { rowSortingFeature, tableFeatures } from '@tanstack/vue-table';
import type { ColumnDef, RowData } from '@tanstack/vue-table';

/** Sorting and pagination run on the server; TanStack only models columns and sort state. */
export const dataTableFeatures = tableFeatures({ rowSortingFeature });

export type DataTableColumnDef<TData extends RowData> = ColumnDef<
    typeof dataTableFeatures,
    TData
>;
