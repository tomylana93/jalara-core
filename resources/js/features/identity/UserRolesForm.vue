<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { roles as syncRoles } from '@/actions/App/Http/Controllers/Identity/UserController';
import SectionHeading from '@/components/shared/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { RoleOption, UserRow } from '@/types';
import RoleCheckboxList from './RoleCheckboxList.vue';

const props = defineProps<{ user: UserRow; roles: RoleOption[] }>();

type UserRolesForm = {
    roles: string[];
};

const assigned = () => props.user.roles.map((role) => role.id);

const form = useForm<UserRolesForm>({ roles: assigned() });

const submit = () =>
    form.submit(syncRoles(props.user), {
        preserveScroll: true,
        onSuccess: () => form.defaults({ roles: assigned() }).reset(),
    });
</script>

<template>
    <section class="space-y-6" aria-labelledby="user-roles">
        <SectionHeading
            id="user-roles"
            title="Roles"
            description="Roles grant permissions. Saving replaces the user's full set of roles."
        />

        <form class="space-y-6" novalidate @submit.prevent="submit">
            <RoleCheckboxList
                v-model="form.roles"
                :roles="roles"
                :error="form.errors.roles"
                legend="Assigned roles"
                id-prefix="role"
            />

            <Button
                type="submit"
                :disabled="form.processing || !form.isDirty"
                data-test="update-roles-button"
            >
                <Spinner v-if="form.processing" />
                Save roles
            </Button>
        </form>
    </section>
</template>
