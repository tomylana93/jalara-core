<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import SectionHeading from '@/components/shared/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import TwoFactorRecoveryCodes from '@/features/account/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/features/account/TwoFactorSetupModal.vue';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const showSetupModal = ref<boolean>(false);
</script>

<template>
    <section
        v-if="canManageTwoFactor"
        class="space-y-6"
        aria-labelledby="two-factor-authentication"
    >
        <SectionHeading
            id="two-factor-authentication"
            title="Two-factor authentication"
            description="Require a code from an authenticator app when you sign in."
        />

        <div
            v-if="!twoFactorEnabled"
            class="flex flex-col items-start justify-start space-y-4"
        >
            <p class="text-sm text-muted-foreground">
                When you enable two-factor authentication, you will be prompted
                for a secure pin during login. This pin can be retrieved from a
                TOTP-supported application on your phone.
            </p>

            <Form
                v-bind="enable.form()"
                @success="showSetupModal = true"
                #default="{ processing }"
            >
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    Enable 2FA
                </Button>
            </Form>
        </div>

        <div v-else class="flex flex-col items-start justify-start space-y-4">
            <p class="text-sm text-muted-foreground">
                You will be prompted for a secure, random pin during login,
                which you can retrieve from the TOTP-supported application on
                your phone.
            </p>

            <Form v-bind="disable.form()" #default="{ processing }">
                <Button
                    variant="destructive"
                    type="submit"
                    :disabled="processing"
                >
                    <Spinner v-if="processing" />
                    Disable 2FA
                </Button>
            </Form>

            <TwoFactorRecoveryCodes />
        </div>

        <TwoFactorSetupModal
            v-model:isOpen="showSetupModal"
            :requiresConfirmation="requiresConfirmation"
            :twoFactorEnabled="twoFactorEnabled"
        />
    </section>
</template>
