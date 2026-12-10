<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import ProfileController from '@/actions/App/Http/Controllers/Account/ProfileController';
import FormField from '@/components/shared/FormField.vue';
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
    status?: string;
}>();

type ProfileForm = {
    name: string;
    email: string;
};

const user = useAuthUser();

const form = useForm<ProfileForm>({
    name: user.value.name,
    email: user.value.email,
});

const submit = () =>
    form.submit(ProfileController.update(), {
        preserveScroll: true,
        // Re-baseline from the server's normalized values so isDirty tracks real changes.
        onSuccess: () =>
            form
                .defaults({ name: user.value.name, email: user.value.email })
                .reset(),
        onError: focusFirstError,
    });
</script>

<template>
    <Head title="Profile" />

    <section class="space-y-6" aria-labelledby="profile-information">
        <SectionHeading
            id="profile-information"
            title="Profile information"
            description="Your name and the email address you sign in with."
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

            <FormField
                id="email"
                label="Email address"
                :error="form.errors.email"
                v-slot="field"
            >
                <Input
                    v-bind="field"
                    v-model="form.email"
                    type="email"
                    name="email"
                    required
                    autocomplete="username"
                />
            </FormField>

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

    <DeactivateAccount />
</template>
