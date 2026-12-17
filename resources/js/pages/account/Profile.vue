<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import ProfileController from '@/actions/App/Http/Controllers/Account/ProfileController';
import FormField from '@/components/shared/FormField.vue';
import PasswordInput from '@/components/shared/PasswordInput.vue';
import SectionHeading from '@/components/shared/SectionHeading.vue';
import StatusMessage from '@/components/shared/StatusMessage.vue';
import TextLink from '@/components/shared/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useAuthUser } from '@/composables/useAuthUser';
import DeactivateAccount from '@/features/account/DeactivateAccount.vue';
import { focusFirstError } from '@/lib/forms';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Account', href: edit() },
            { title: 'Profile', href: edit() },
        ],
    },
});

defineProps<{
    mustVerifyEmail: boolean;
    pendingEmail: string | null;
    status?: string;
}>();

type ProfileForm = {
    name: string;
};

const user = useAuthUser();

const form = useForm<ProfileForm>({
    name: user.value.name,
});

const submit = () =>
    form.submit(ProfileController.update(), {
        preserveScroll: true,
        // Re-baseline from the server's normalized values so isDirty tracks real changes.
        onSuccess: () => form.defaults({ name: user.value.name }).reset(),
        onError: focusFirstError,
    });
type EmailChangeForm = {
    email: string;
    current_password: string;
};

const page = usePage();
const emailForm = useForm<EmailChangeForm>({ email: '', current_password: '' });

const requestEmailChange = () =>
    emailForm.submit(ProfileController.requestEmailChange(), {
        preserveScroll: true,
        onSuccess: () => emailForm.reset(),
        onError: (errors) => {
            emailForm.reset('current_password');
            focusFirstError(errors);
        },
    });
</script>

<template>
    <Head title="Profile" />

    <section class="space-y-6" aria-labelledby="profile-information">
        <SectionHeading
            id="profile-information"
            title="Profile information"
            description="Update your display name."
        />

        <form class="space-y-6" novalidate @submit.prevent="submit">
            <FormField
                id="name"
                label="Name"
                :error="form.errors.name"
                v-slot="field"
            >
                <Input
                    v-bind="field"
                    v-model="form.name"
                    name="name"
                    required
                    autocomplete="name"
                />
            </FormField>

            <Button
                type="submit"
                :disabled="form.processing || !form.isDirty"
                data-test="update-profile-button"
            >
                <Spinner v-if="form.processing" />
                Save
            </Button>
        </form>
    </section>

    <section class="space-y-6" aria-labelledby="change-email">
        <SectionHeading id="change-email" title="Email address" />
        <p class="text-sm text-muted-foreground">
            Current sign-in email:
            <span class="break-all">{{ user.email }}</span>
        </p>
        <StatusMessage v-if="pendingEmail" class="break-words">
            Confirmation pending for {{ pendingEmail }}. Your current sign-in
            email stays active until you confirm the new address.
        </StatusMessage>
        <div v-if="mustVerifyEmail" class="space-y-2">
            <p class="text-sm text-muted-foreground">
                Your email address is unverified.
                <TextLink :href="send()" as="button">
                    Resend verification email
                </TextLink>
            </p>

            <StatusMessage v-if="status === 'verification-link-sent'">
                A new verification link has been sent to your email address.
            </StatusMessage>
        </div>

        <form class="space-y-6" novalidate @submit.prevent="requestEmailChange">
            <FormField
                id="email"
                label="New email address"
                :error="emailForm.errors.email ?? page.props.errors.email"
                v-slot="field"
            >
                <Input
                    v-bind="field"
                    v-model="emailForm.email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                />
            </FormField>

            <FormField
                id="current_password"
                label="Current password"
                :error="emailForm.errors.current_password"
                v-slot="field"
            >
                <PasswordInput
                    v-bind="field"
                    v-model="emailForm.current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                />
            </FormField>
            <Button type="submit" :disabled="emailForm.processing">
                <Spinner v-if="emailForm.processing" />
                Send confirmation link
            </Button>
        </form>
    </section>

    <DeactivateAccount />
</template>
