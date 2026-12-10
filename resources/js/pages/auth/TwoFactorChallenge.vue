<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref, watchEffect } from 'vue';
import FormField from '@/components/shared/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/two-factor/login';
import type { TwoFactorConfigContent } from '@/types';

type TwoFactorChallengeForm = {
    code: string;
    recovery_code: string;
};

const showRecoveryInput = ref<boolean>(false);

const form = useForm<TwoFactorChallengeForm>({ code: '', recovery_code: '' });

const authConfigContent = computed<TwoFactorConfigContent>(() => {
    if (showRecoveryInput.value) {
        return {
            title: 'Recovery code',
            description:
                'Please confirm access to your account by entering one of your emergency recovery codes.',
            buttonText: 'Use an authentication code instead',
        };
    }

    return {
        title: 'Authentication code',
        description:
            'Enter the authentication code provided by your authenticator application.',
        buttonText: 'Use a recovery code instead',
    };
});

watchEffect(() => {
    setLayoutProps({
        title: authConfigContent.value.title,
        description: authConfigContent.value.description,
    });
});

const activeFieldId = computed(() =>
    showRecoveryInput.value ? 'recovery_code' : 'code',
);

const focusActiveField = () =>
    nextTick(() => document.getElementById(activeFieldId.value)?.focus());

const toggleRecoveryMode = (): void => {
    showRecoveryInput.value = !showRecoveryInput.value;
    form.resetAndClearErrors();
    focusActiveField();
};

// Only the active credential is sent; both are cleared after every attempt.
const submit = () =>
    form
        .transform((data) =>
            showRecoveryInput.value
                ? { recovery_code: data.recovery_code }
                : { code: data.code },
        )
        .submit(store(), {
            onFinish: () => {
                form.reset();

                // The OTP input is disabled while processing, so refocus only now.
                if (form.hasErrors) {
                    focusActiveField();
                }
            },
        });
</script>

<template>
    <Head title="Two-factor authentication" />

    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <FormField
            v-if="!showRecoveryInput"
            id="code"
            label="Authentication code"
            hide-label
            :error="form.errors.code"
            class="text-center"
            v-slot="field"
        >
            <InputOTP
                v-bind="field"
                v-model="form.code"
                :maxlength="6"
                :disabled="form.processing"
                autocomplete="one-time-code"
                inputmode="numeric"
                autofocus
                class="justify-center"
            >
                <InputOTPGroup>
                    <InputOTPSlot
                        v-for="index in 6"
                        :key="index"
                        :index="index - 1"
                    />
                </InputOTPGroup>
            </InputOTP>
        </FormField>

        <FormField
            v-else
            id="recovery_code"
            label="Recovery code"
            :error="form.errors.recovery_code"
            v-slot="field"
        >
            <Input
                v-bind="field"
                v-model="form.recovery_code"
                name="recovery_code"
                required
                v-focus
                autocomplete="off"
            />
        </FormField>

        <Button type="submit" class="w-full" :disabled="form.processing">
            <Spinner v-if="form.processing" />
            Continue
        </Button>

        <p class="text-center text-sm text-muted-foreground">
            <Button
                type="button"
                variant="link"
                class="h-auto p-0 text-foreground underline decoration-foreground/40 hover:decoration-foreground"
                @click="toggleRecoveryMode"
            >
                {{ authConfigContent.buttonText }}
            </Button>
        </p>
    </form>
</template>
