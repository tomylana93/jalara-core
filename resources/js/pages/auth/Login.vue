<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import FormField from '@/components/shared/FormField.vue';
import PasswordInput from '@/components/shared/PasswordInput.vue';
import StatusMessage from '@/components/shared/StatusMessage.vue';
import TextLink from '@/components/shared/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import PasskeyVerify from '@/features/auth/PasskeyVerify.vue';
import { focusFirstError } from '@/lib/forms';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Log in to your account',
        description: 'Enter your email and password below to log in.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();

type LoginForm = {
    email: string;
    password: string;
    remember: boolean;
};

const form = useForm<LoginForm>({
    email: '',
    password: '',
    remember: false,
});

const submit = () =>
    form.submit(store(), {
        onError: focusFirstError,
        onFinish: () => form.reset('password'),
    });
</script>

<template>
    <Head title="Log in" />

    <StatusMessage v-if="status">{{ status }}</StatusMessage>

    <PasskeyVerify />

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
                    required
                    v-focus
                    autocomplete="email"
                    placeholder="email@example.com"
                />
                <InputGroupAddon><Mail aria-hidden="true" /></InputGroupAddon>
            </InputGroup>
        </FormField>

        <FormField id="password" label="Password" :error="form.errors.password">
            <template v-if="canResetPassword" #label-end>
                <TextLink :href="request()" class="text-sm">
                    Forgot your password?
                </TextLink>
            </template>
            <template #default="field">
                <PasswordInput
                    v-bind="field"
                    v-model="form.password"
                    name="password"
                    required
                    autocomplete="current-password"
                />
            </template>
        </FormField>

        <Label for="remember" class="flex items-center gap-3">
            <Checkbox
                id="remember"
                name="remember"
                :model-value="form.remember"
                @update:model-value="form.remember = $event === true"
            />
            Remember me
        </Label>

        <Button
            type="submit"
            class="w-full"
            :disabled="form.processing"
            data-test="login-button"
        >
            <Spinner v-if="form.processing" />
            Log in
        </Button>

        <p v-if="canRegister" class="text-center text-sm text-muted-foreground">
            Don't have an account?
            <TextLink :href="register()">Sign up</TextLink>
        </p>
    </form>
</template>
