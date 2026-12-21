<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { update } from '@/actions/App/Http/Controllers/Identity/UserController';
import FormField from '@/components/shared/FormField.vue';
import SectionHeading from '@/components/shared/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { focusFirstError } from '@/lib/forms';
import type { UserRow } from '@/types';

const props = defineProps<{ user: UserRow }>();

type UserProfileForm = {
    name: string;
    email: string;
};

const form = useForm<UserProfileForm>({
    name: props.user.name,
    email: props.user.email,
});

const submit = () =>
    form.submit(update(props.user), {
        preserveScroll: true,
        // Re-baseline from the server's normalized values so isDirty tracks real changes.
        onSuccess: () =>
            form
                .defaults({ name: props.user.name, email: props.user.email })
                .reset(),
        onError: focusFirstError,
    });
</script>

<template>
    <section class="space-y-6" aria-labelledby="user-profile">
        <SectionHeading
            id="user-profile"
            title="Profile"
            description="Update the user's name and sign-in email."
        />

        <form class="space-y-6" novalidate @submit.prevent="submit">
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
                description="Changing the email marks it unverified. The user must verify the new address before signing in again."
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

            <Button
                type="submit"
                :disabled="form.processing || !form.isDirty"
                data-test="update-user-button"
            >
                <Spinner v-if="form.processing" />
                Save
            </Button>
        </form>
    </section>
</template>
