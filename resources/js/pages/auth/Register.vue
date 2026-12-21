<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Mail, User } from '@lucide/vue';
import FormField from '@/components/shared/FormField.vue';
import PasswordInput from '@/components/shared/PasswordInput.vue';
import TextLink from '@/components/shared/TextLink.vue';
import { Button } from '@/components/ui/button';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import { Spinner } from '@/components/ui/spinner';
import { focusFirstError } from '@/lib/forms';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Create an account',
        description: 'Enter your details below to create your account.',
    },
});

type RegisterForm = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
};

const form = useForm<RegisterForm>({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () =>
    form.submit(store(), {
        onError: focusFirstError,
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
</script>

<template>
    <Head title="Register" />

    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <FormField
            id="name"
            label="Name"
            :error="form.errors.name"
            v-slot="field"
        >
            <InputGroup>
                <InputGroupInput
                    v-bind="field"
                    v-model="form.name"
                    name="name"
                    required
                    v-focus
                    autocomplete="name"
                />
                <InputGroupAddon><User aria-hidden="true" /></InputGroupAddon>
            </InputGroup>
        </FormField>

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
                    required
                    autocomplete="email"
                    placeholder="email@example.com"
                />
                <InputGroupAddon><Mail aria-hidden="true" /></InputGroupAddon>
            </InputGroup>
        </FormField>

        <FormField
            id="password"
            label="Password"
            :error="form.errors.password"
            v-slot="field"
        >
            <PasswordInput
                v-bind="field"
                v-model="form.password"
                name="password"
                required
                autocomplete="new-password"
                :passwordrules="passwordRules"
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
                :passwordrules="passwordRules"
            />
        </FormField>

        <Button
            type="submit"
            class="w-full"
            :disabled="form.processing"
            data-test="register-user-button"
        >
            <Spinner v-if="form.processing" />
            Create account
        </Button>

        <p class="text-center text-sm text-muted-foreground">
            Already have an account?
            <TextLink :href="login()">Log in</TextLink>
        </p>
    </form>
</template>
