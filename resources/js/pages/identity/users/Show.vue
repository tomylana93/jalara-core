<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { watchEffect } from 'vue';
import {
    index,
    show,
} from '@/actions/App/Http/Controllers/Identity/UserController';
import PageHeader from '@/components/shared/PageHeader.vue';
import UserProfileForm from '@/features/identity/UserProfileForm.vue';
import UserRolesForm from '@/features/identity/UserRolesForm.vue';
import UserStatusActions from '@/features/identity/UserStatusActions.vue';
import UserStatusBadge from '@/features/identity/UserStatusBadge.vue';
import type { RoleOption, UserRow } from '@/types';

const props = defineProps<{
    user: UserRow;
    roles: RoleOption[];
    can: {
        update: boolean;
        manageStatus: boolean;
        assignRoles: boolean;
    };
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Users', href: index() },
            { title: props.user.name, href: show(props.user) },
        ],
    });
});
</script>

<template>
    <Head :title="user.name" />

    <div class="max-w-2xl space-y-8">
        <PageHeader :title="user.name" :description="user.email">
            <template #actions>
                <UserStatusBadge :status="user.status" />
            </template>
        </PageHeader>

        <UserProfileForm v-if="can.update" :key="user.id" :user="user" />

        <UserRolesForm
            v-if="can.assignRoles"
            :key="`roles-${user.id}`"
            :user="user"
            :roles="roles"
        />

        <UserStatusActions v-if="can.manageStatus" :user="user" />
    </div>
</template>
