import { Link } from '@inertiajs/vue3';
import { Eye } from '@lucide/vue';
import { h } from 'vue';
import { show } from '@/actions/App/Http/Controllers/Identity/UserController';
import { DataTableActions } from '@/components/shared/datatable';
import type { DataTableColumnDef } from '@/components/shared/datatable';
import UserStatusBadge from '@/features/identity/UserStatusBadge.vue';
import type { UserRow } from '@/types';

const dateFormat = new Intl.DateTimeFormat('en', { dateStyle: 'medium' });

export function createColumns(): DataTableColumnDef<UserRow>[] {
    return [
        {
            accessorKey: 'name',
            header: 'Name',
            enableSorting: true,
            cell: ({ row }) =>
                h(
                    Link,
                    {
                        href: show(row.original).url,
                        class: 'font-medium underline-offset-4 hover:underline',
                    },
                    () => row.original.name,
                ),
        },
        {
            accessorKey: 'email',
            header: 'Email',
            enableSorting: true,
            cell: ({ row }) =>
                h('span', { class: 'break-all' }, row.original.email),
        },
        {
            id: 'roles',
            header: 'Roles',
            cell: ({ row }) =>
                row.original.roles.map((role) => role.name).join(', ') ||
                'None',
        },
        {
            accessorKey: 'status',
            header: 'Status',
            enableSorting: true,
            cell: ({ row }) =>
                h(UserStatusBadge, { status: row.original.status }),
        },
        {
            accessorKey: 'created_at',
            header: 'Created',
            enableSorting: true,
            cell: ({ row }) => {
                const createdAt = row.original.created_at;

                return createdAt
                    ? h(
                          'time',
                          { datetime: createdAt, class: 'tabular-nums' },
                          dateFormat.format(new Date(createdAt)),
                      )
                    : '';
            },
        },
        {
            id: 'actions',
            header: () => h('span', { class: 'sr-only' }, 'Actions'),
            cell: ({ row }) =>
                h(DataTableActions, {
                    recordName: row.original.name,
                    actions: [
                        {
                            label: 'View user',
                            href: show(row.original).url,
                            icon: Eye,
                        },
                    ],
                }),
        },
    ];
}
