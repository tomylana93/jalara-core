<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import FormField from '@/components/shared/FormField.vue';
import StatusMessage from '@/components/shared/StatusMessage.vue';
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
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Forgot password',
        description: 'Enter your email to receive a password reset link.',
    },
});

defineProps<{
    status?: string;
}>();

type ForgotPasswordForm = {
    email: string;
};

const form = useForm<ForgotPasswordForm>({ email: '' });

const submit = () => form.submit(email(), { onError: focusFirstError });
</script>

<template>
    <Head title="Forgot password" />

    <StatusMessage v-if="status">{{ status }}</StatusMessage>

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

        <Button
            type="submit"
            class="w-full"
            :disabled="form.processing"
            data-test="email-password-reset-link-button"
        >
            <Spinner v-if="form.processing" />
            Email password reset link
        </Button>

        <p class="text-center text-sm text-muted-foreground">
            Or, return to
            <TextLink :href="login()">log in</TextLink>
        </p>
    </form>
</template>
