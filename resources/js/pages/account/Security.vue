<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import SecurityController from '@/actions/App/Http/Controllers/Account/SecurityController';
import FormField from '@/components/shared/FormField.vue';
import PasswordInput from '@/components/shared/PasswordInput.vue';
import SectionHeading from '@/components/shared/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { Props as ManagePasskeysProps } from '@/features/account/ManagePasskeys.vue';
import ManagePasskeys from '@/features/account/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/features/account/ManageTwoFactor.vue';
import ManageTwoFactor from '@/features/account/ManageTwoFactor.vue';
import { focusFirstError } from '@/lib/forms';
import { edit as editProfile } from '@/routes/profile';
import { edit } from '@/routes/security';

type SessionSummary = {
    device: string;
    ip: string | null;
    lastActive: string;
    current: boolean;
};

// oxfmt-ignore
type Props = {
    passwordRules: string;
    sessions: SessionSummary[];
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Account', href: editProfile() },
            { title: 'Security', href: edit() },
        ],
    },
});

type UpdatePasswordForm = {
    current_password: string;
    password: string;
    password_confirmation: string;
};

const form = useForm<UpdatePasswordForm>({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// Passwords never outlive a request: cleared on success and on failure.
const submit = () =>
    form.submit(SecurityController.update(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: (errors) => {
            form.reset();
            focusFirstError(errors);
        },
    });
type LogoutSessionsForm = { session_password: string };

const sessionsForm = useForm<LogoutSessionsForm>({ session_password: '' });

const logoutOtherSessions = () =>
    sessionsForm.submit(SecurityController.logoutOtherSessions(), {
        preserveScroll: true,
        onSuccess: () => sessionsForm.reset(),
        onError: (errors) => {
            sessionsForm.reset();
            focusFirstError(errors);
        },
    });
</script>

<template>
    <Head title="Security" />

    <section class="space-y-6" aria-labelledby="update-password">
        <SectionHeading
            id="update-password"
            title="Password"
            description="Use a long, unique password that you don't use anywhere else."
        />

        <form class="space-y-6" novalidate @submit.prevent="submit">
            <FormField
                id="current_password"
                label="Current password"
                :error="form.errors.current_password"
                v-slot="field"
            >
                <PasswordInput
                    v-bind="field"
                    v-model="form.current_password"
                    name="current_password"
                    autocomplete="current-password"
                />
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
                    autocomplete="new-password"
                    :passwordrules="props.passwordRules"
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
                    autocomplete="new-password"
                    :passwordrules="props.passwordRules"
                />
            </FormField>

            <Button
                type="submit"
                :disabled="form.processing"
                data-test="update-password-button"
            >
                <Spinner v-if="form.processing" />
                Update password
            </Button>
        </form>
    </section>

    <section class="space-y-6" aria-labelledby="sessions">
        <SectionHeading
            id="sessions"
            title="Sessions"
            description="Review where you are signed in and log out other devices."
        />

        <ul
            v-if="sessions.length"
            class="divide-y divide-border rounded-lg border"
        >
            <li v-for="(session, index) in sessions" :key="index" class="p-4">
                <p class="font-medium">
                    {{ session.device }}
                    <span
                        v-if="session.current"
                        class="text-sm font-normal text-muted-foreground"
                    >
                        · This device
                    </span>
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ session.ip ?? 'Unknown IP' }} · Last active
                    {{ session.lastActive }}
                </p>
            </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
            No sessions to display.
        </p>

        <form
            class="space-y-6"
            novalidate
            @submit.prevent="logoutOtherSessions"
        >
            <FormField
                id="session_password"
                label="Current password"
                :error="sessionsForm.errors.session_password"
                v-slot="field"
            >
                <PasswordInput
                    v-bind="field"
                    v-model="sessionsForm.session_password"
                    name="session_password"
                    autocomplete="current-password"
                    required
                />
            </FormField>
            <Button type="submit" :disabled="sessionsForm.processing">
                <Spinner v-if="sessionsForm.processing" />
                Log out other sessions
            </Button>
        </form>
    </section>

    <ManageTwoFactor
        :canManageTwoFactor="canManageTwoFactor"
        :requiresConfirmation="requiresConfirmation"
        :twoFactorEnabled="twoFactorEnabled"
    />

    <ManagePasskeys
        :canManagePasskeys="canManagePasskeys"
        :passkeys="passkeys"
    />
</template>
