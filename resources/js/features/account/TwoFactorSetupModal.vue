<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { Check, Copy, ScanLine } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import AlertError from '@/components/shared/AlertError.vue';
import FormField from '@/components/shared/FormField.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { useAppearance } from '@/composables/useAppearance';
import { useTwoFactorAuth } from '@/features/account/useTwoFactorAuth';
import { confirm } from '@/routes/two-factor';
import type { TwoFactorConfigContent } from '@/types';

type Props = {
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
};

type ConfirmTwoFactorForm = {
    code: string;
};

const { resolvedAppearance } = useAppearance();

const props = defineProps<Props>();
const isOpen = defineModel<boolean>('isOpen');

const { copy, copied } = useClipboard();
const { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } =
    useTwoFactorAuth();

const showVerificationStep = ref(false);
const form = useForm<ConfirmTwoFactorForm>({ code: '' });

const focusCode = () =>
    nextTick(() => document.getElementById('code')?.focus());

const modalConfig = computed<TwoFactorConfigContent>(() => {
    if (props.twoFactorEnabled) {
        return {
            title: 'Two-factor authentication enabled',
            description:
                'Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.',
            buttonText: 'Close',
        };
    }

    if (showVerificationStep.value) {
        return {
            title: 'Verify authentication code',
            description: 'Enter the 6-digit code from your authenticator app.',
            buttonText: 'Continue',
        };
    }

    return {
        title: 'Enable two-factor authentication',
        description:
            'To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app.',
        buttonText: 'Continue',
    };
});

const handleModalNextStep = () => {
    if (props.requiresConfirmation && !props.twoFactorEnabled) {
        showVerificationStep.value = true;
        focusCode();

        return;
    }

    isOpen.value = false;
};

const submitCode = () =>
    form.submit(confirm(), {
        errorBag: 'confirmTwoFactorAuthentication',
        preserveScroll: true,
        onSuccess: () => {
            isOpen.value = false;
        },
        onError: () => form.reset('code'),
        // The input is disabled while processing, so refocus once it is enabled again.
        onFinish: () => {
            if (form.hasErrors) {
                focusCode();
            }
        },
    });

// The QR code, setup key and typed code are sensitive: drop them whenever setup closes.
watch(
    () => isOpen.value,
    async (open) => {
        if (!open) {
            clearSetupData();
            showVerificationStep.value = false;
            form.resetAndClearErrors();

            return;
        }

        await fetchSetupData();
    },
    { flush: 'sync' },
);
</script>

<template>
    <Dialog :open="isOpen" @update:open="isOpen = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader class="flex items-center justify-center">
                <div
                    class="mb-3 w-auto rounded-full border border-border bg-card p-0.5 shadow-sm"
                >
                    <div
                        class="relative overflow-hidden rounded-full border border-border bg-muted p-2.5"
                    >
                        <div
                            class="absolute inset-0 grid grid-cols-5 opacity-50"
                        >
                            <div
                                v-for="i in 5"
                                :key="`col-${i}`"
                                class="border-r border-border last:border-r-0"
                            />
                        </div>
                        <div
                            class="absolute inset-0 grid grid-rows-5 opacity-50"
                        >
                            <div
                                v-for="i in 5"
                                :key="`row-${i}`"
                                class="border-b border-border last:border-b-0"
                            />
                        </div>
                        <ScanLine
                            class="relative z-20 size-6 text-foreground"
                        />
                    </div>
                </div>
                <DialogTitle>{{ modalConfig.title }}</DialogTitle>
                <DialogDescription class="text-center">
                    {{ modalConfig.description }}
                </DialogDescription>
            </DialogHeader>

            <div
                class="relative flex w-auto flex-col items-center justify-center space-y-5"
            >
                <template v-if="!showVerificationStep">
                    <AlertError v-if="errors?.length" :errors="errors" />
                    <template v-else>
                        <div
                            class="relative mx-auto flex max-w-md items-center overflow-hidden"
                        >
                            <div
                                class="relative mx-auto aspect-square w-64 overflow-hidden rounded-lg border border-border"
                            >
                                <div
                                    v-if="!qrCodeSvg"
                                    class="absolute inset-0 z-10 flex aspect-square h-auto w-full animate-pulse items-center justify-center bg-background"
                                >
                                    <Spinner class="size-6" />
                                </div>
                                <div
                                    v-else
                                    class="relative z-10 overflow-hidden border p-5"
                                >
                                    <div
                                        v-html="qrCodeSvg"
                                        class="flex aspect-square size-full items-center justify-center"
                                        :style="{
                                            filter:
                                                resolvedAppearance === 'dark'
                                                    ? 'invert(1) brightness(1.5)'
                                                    : undefined,
                                        }"
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="flex w-full items-center space-x-5">
                            <Button class="w-full" @click="handleModalNextStep">
                                {{ modalConfig.buttonText }}
                            </Button>
                        </div>

                        <div
                            class="relative flex w-full items-center justify-center"
                        >
                            <div
                                class="absolute inset-0 top-1/2 h-px w-full bg-border"
                            />
                            <span
                                class="relative bg-background px-2 py-1 text-sm text-muted-foreground"
                                >or, enter the code manually</span
                            >
                        </div>

                        <div
                            class="flex w-full items-center justify-center space-x-2"
                        >
                            <div
                                class="flex w-full items-stretch overflow-hidden rounded-xl border border-border"
                            >
                                <div
                                    v-if="!manualSetupKey"
                                    class="flex h-full w-full items-center justify-center bg-muted p-3"
                                >
                                    <Spinner />
                                </div>
                                <template v-else>
                                    <input
                                        type="text"
                                        readonly
                                        aria-label="Setup key"
                                        :value="manualSetupKey"
                                        class="h-full w-full bg-background p-3 font-mono text-sm text-foreground outline-none focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:ring-inset"
                                    />
                                    <button
                                        type="button"
                                        :aria-label="
                                            copied
                                                ? 'Setup key copied'
                                                : 'Copy setup key'
                                        "
                                        class="relative block h-auto border-l border-border px-3 outline-none hover:bg-muted focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:ring-inset"
                                        @click="copy(manualSetupKey || '')"
                                    >
                                        <Check
                                            v-if="copied"
                                            class="w-4 text-success"
                                            aria-hidden="true"
                                        />
                                        <Copy
                                            v-else
                                            class="w-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </template>

                <template v-else>
                    <form
                        class="w-full space-y-4"
                        novalidate
                        @submit.prevent="submitCode"
                    >
                        <FormField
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

                        <div class="flex w-full items-center gap-4">
                            <Button
                                type="button"
                                variant="outline"
                                class="flex-1"
                                :disabled="form.processing"
                                @click="showVerificationStep = false"
                            >
                                Back
                            </Button>
                            <Button
                                type="submit"
                                class="flex-1"
                                :disabled="
                                    form.processing || form.code.length < 6
                                "
                            >
                                <Spinner v-if="form.processing" />
                                Confirm
                            </Button>
                        </div>
                    </form>
                </template>
            </div>
        </DialogContent>
    </Dialog>
</template>
