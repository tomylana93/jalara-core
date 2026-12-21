<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus, Users } from '@lucide/vue';
import { computed } from 'vue';
import {
    create,
    index,
} from '@/actions/App/Http/Controllers/Identity/UserController';
import { DataTable } from '@/components/shared/datatable';
import PageHeader from '@/components/shared/PageHeader.vue';
import { Button } from '@/components/ui/button';
import type {
    DataTableFilter,
    RoleSummary,
    TablePaginator,
    UserRow,
} from '@/types';
import { createColumns } from './columns';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Users', href: index() }],
    },
});

const props = defineProps<{
    users: TablePaginator<UserRow>;
    roles: RoleSummary[];
    can: {
        create: boolean;
        update: boolean;
        manageStatus: boolean;
        assignRoles: boolean;
    };
}>();

const columns = createColumns();

// The role filter matches on the role name.
const filters = computed<DataTableFilter[]>(() => [
    {
        key: 'status',
        label: 'Status',
        options: [
            { value: 'active', label: 'Active' },
            { value: 'suspended', label: 'Suspended' },
            { value: 'deactivated', label: 'Deactivated' },
        ],
    },
    {
        key: 'role',
        label: 'Role',
        options: props.roles.map((role) => ({
            value: role.name,
            label: role.name,
        })),
    },
]);
</script>

<template>
    <Head title="Users" />

    <PageHeader
        title="Users"
        description="Manage who can sign in and what they can do."
    >
        <template v-if="can.create" #actions>
            <Button as-child>
                <Link :href="create()" data-test="create-user-link">
                    <Plus data-icon="inline-start" aria-hidden="true" />
                    New user
                </Link>
            </Button>
        </template>
    </PageHeader>

    <DataTable
        :url="index().url"
        data-key="users"
        caption="Users"
        :columns="columns"
        :filters="filters"
        :rows="users.data"
        :row-count="users.total"
        search-placeholder="Search name or email"
        empty-title="No users yet"
        empty-description="Create the first user to get started."
        :empty-icon="Users"
    />
</template>
