<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Eye, EyeOff, LockKeyhole, RefreshCw } from '@lucide/vue';
import { nextTick, useTemplateRef } from 'vue';
import AlertError from '@/components/shared/AlertError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { useTwoFactorAuth } from '@/features/account/useTwoFactorAuth';
import { regenerateRecoveryCodes } from '@/routes/two-factor';

const {
    recoveryCodesList,
    isRecoveryCodesVisible,
    fetchRecoveryCodes,
    showRecoveryCodes,
    hideRecoveryCodes,
    errors,
} = useTwoFactorAuth();
const recoveryCodeSectionRef = useTemplateRef('recoveryCodeSectionRef');

const toggleRecoveryCodesVisibility = async () => {
    if (isRecoveryCodesVisible.value) {
        hideRecoveryCodes();

        return;
    }

    await showRecoveryCodes();
    await nextTick();

    if (isRecoveryCodesVisible.value) {
        recoveryCodeSectionRef.value?.scrollIntoView({ block: 'nearest' });
    }
};
</script>

<template>
    <Card class="w-full">
        <CardHeader>
            <CardTitle class="flex gap-3">
                <LockKeyhole class="size-4" aria-hidden="true" />2FA recovery
                codes
            </CardTitle>
            <CardDescription>
                Recovery codes let you regain access if you lose your 2FA
                device. Store them in a secure password manager.
            </CardDescription>
        </CardHeader>
        <CardContent>
            <div
                class="flex flex-col gap-3 select-none sm:flex-row sm:items-center sm:justify-between"
            >
                <Button @click="toggleRecoveryCodesVisibility" class="w-fit">
                    <component
                        :is="isRecoveryCodesVisible ? EyeOff : Eye"
                        class="size-4"
                        aria-hidden="true"
                    />
                    {{ isRecoveryCodesVisible ? 'Hide' : 'View' }} recovery
                    codes
                </Button>

                <Form
                    v-if="isRecoveryCodesVisible && recoveryCodesList.length"
                    v-bind="regenerateRecoveryCodes.form()"
                    method="post"
                    :options="{ preserveScroll: true }"
                    @success="fetchRecoveryCodes"
                    #default="{ processing }"
                >
                    <Button
                        variant="secondary"
                        type="submit"
                        :disabled="processing"
                    >
                        <RefreshCw aria-hidden="true" /> Regenerate codes
                    </Button>
                </Form>
            </div>
            <!-- Codes are only fetched and rendered while shown. -->
            <div v-if="isRecoveryCodesVisible">
                <div v-if="errors?.length" class="mt-6">
                    <AlertError :errors="errors" />
                </div>
                <div v-else class="mt-3 space-y-3">
                    <div
                        ref="recoveryCodeSectionRef"
                        class="grid gap-1 rounded-lg bg-muted p-4 font-mono text-sm"
                    >
                        <div v-if="!recoveryCodesList.length" class="space-y-2">
                            <Skeleton v-for="n in 8" :key="n" class="h-4" />
                        </div>
                        <div
                            v-else
                            v-for="(code, index) in recoveryCodesList"
                            :key="index"
                        >
                            {{ code }}
                        </div>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Each recovery code can be used once to access your
                        account and will be removed after use. If you need more,
                        select
                        <span class="font-medium">Regenerate codes</span>.
                    </p>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
