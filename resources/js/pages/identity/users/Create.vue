<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    index,
    store,
} from '@/actions/App/Http/Controllers/Identity/UserController';
import FormField from '@/components/shared/FormField.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import PasswordInput from '@/components/shared/PasswordInput.vue';
import SectionHeading from '@/components/shared/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import RoleCheckboxList from '@/features/identity/RoleCheckboxList.vue';
import { focusFirstError } from '@/lib/forms';
import type { RoleOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Users', href: index() },
            { title: 'New user', href: index() },
        ],
    },
});

defineProps<{ roles: RoleOption[] }>();

type CreateUserForm = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    roles: string[];
};

const form = useForm<CreateUserForm>({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    roles: [],
});

// Passwords never outlive a request: cleared on success and on failure.
const submit = () =>
    form.submit(store(), {
        onSuccess: () => form.reset(),
        onError: (errors) => {
            form.reset('password', 'password_confirmation');
            focusFirstError(errors);
        },
    });
</script>

<template>
    <Head title="New user" />

    <PageHeader
        title="New user"
        description="The user must verify their email before signing in."
    />

    <form class="max-w-2xl space-y-8" novalidate @submit.prevent="submit">
        <section class="space-y-6" aria-labelledby="new-user-details">
            <SectionHeading id="new-user-details" title="Details" />

            <FormField
                id="name"
                label="Name"
                :error="form.errors.name"
                v-slot="field"
            >
                <Input
                    v-bind="field"
                    v-model="form.name"
                    name="name"
                    required
                    autocomplete="off"
                />
            </FormField>

            <FormField
                id="email"
                label="Email address"
                :error="form.errors.email"
                v-slot="field"
            >
                <Input
                    v-bind="field"
                    v-model="form.email"
                    type="email"
                    name="email"
                    required
                    autocomplete="off"
                />
            </FormField>

            <FormField
                id="password"
                label="Password"
                description="Share it with the user through a secure channel. It is never shown again."
                :error="form.errors.password"
                v-slot="field"
            >
                <PasswordInput
                    v-bind="field"
                    v-model="form.password"
                    name="password"
                    required
                    autocomplete="new-password"
                />
            </FormField>

            <FormField
                id="password_confirmation"
                label="Confirm password"
                :error="form.errors.password_confirmation"
                v-slot="field"
            >
                <PasswordInput
                    v-bind="field"
                    v-model="form.password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                />
            </FormField>
        </section>

        <section class="space-y-6" aria-labelledby="new-user-roles">
            <SectionHeading
                id="new-user-roles"
                title="Roles"
                description="Optional. Roles you cannot delegate are disabled."
            />
            <RoleCheckboxList
                v-model="form.roles"
                :roles="roles"
                :error="form.errors.roles"
                legend="Initial roles"
                id-prefix="role"
            />
        </section>

        <div class="flex items-center gap-2">
            <Button
                type="submit"
                :disabled="form.processing"
                data-test="create-user-button"
            >
                <Spinner v-if="form.processing" />
                Create user
            </Button>
            <Button as-child variant="ghost">
                <Link :href="index()">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
