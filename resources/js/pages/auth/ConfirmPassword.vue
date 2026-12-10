<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import FormField from '@/components/shared/FormField.vue';
import PasswordInput from '@/components/shared/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import PasskeyVerify from '@/features/auth/PasskeyVerify.vue';
import { focusFirstError } from '@/lib/forms';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: {
        title: 'Confirm password',
        description:
            'This is a secure area of the application. Please confirm your password before continuing.',
    },
});

type ConfirmPasswordForm = {
    password: string;
};

const form = useForm<ConfirmPasswordForm>({ password: '' });

const submit = () =>
    form.submit(store(), {
        onError: focusFirstError,
        onFinish: () => form.reset(),
    });
</script>

<template>
    <Head title="Confirm password" />

    <PasskeyVerify
        :routes="{
            options: confirmOptions(),
            submit: confirmStore(),
        }"
        label="Confirm with passkey"
        loading-label="Confirming..."
        separator="Or confirm with password"
    />

    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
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
                autofocus
                autocomplete="current-password"
            />
        </FormField>

        <Button
            type="submit"
            class="w-full"
            :disabled="form.processing"
            data-test="confirm-password-button"
        >
            <Spinner v-if="form.processing" />
            Confirm password
        </Button>
    </form>
</template>
