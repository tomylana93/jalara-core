<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import FormField from '@/components/shared/FormField.vue';
import PasswordInput from '@/components/shared/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import { Spinner } from '@/components/ui/spinner';
import { focusFirstError } from '@/lib/forms';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Reset password',
        description: 'Please enter your new password below.',
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

type ResetPasswordForm = {
    token: string;
    email: string;
    password: string;
    password_confirmation: string;
};

const form = useForm<ResetPasswordForm>({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () =>
    form.submit(update(), {
        onError: focusFirstError,
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
</script>

<template>
    <Head title="Reset password" />

    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <FormField
            id="email"
            label="Email address"
            :error="form.errors.email"
            v-slot="field"
        >
            <InputGroup>
                <InputGroupInput
                    v-bind="field"
                    v-model="form.email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    readonly
                />
                <InputGroupAddon><Mail aria-hidden="true" /></InputGroupAddon>
            </InputGroup>
        </FormField>

        <FormField
            id="password"
            label="New password"
            :error="form.errors.password"
            v-slot="field"
        >
            <PasswordInput
                v-bind="field"
                v-model="form.password"
                name="password"
                required
                autofocus
                autocomplete="new-password"
                :passwordrules="passwordRules"
            />
        </FormField>

        <FormField
            id="password_confirmation"
            label="Confirm new password"
            :error="form.errors.password_confirmation"
            v-slot="field"
        >
            <PasswordInput
                v-bind="field"
                v-model="form.password_confirmation"
                name="password_confirmation"
                required
                autocomplete="new-password"
                :passwordrules="passwordRules"
            />
        </FormField>

        <Button
            type="submit"
            class="w-full"
            :disabled="form.processing"
            data-test="reset-password-button"
        >
            <Spinner v-if="form.processing" />
            Reset password
        </Button>
    </form>
</template>
