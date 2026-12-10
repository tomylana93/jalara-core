<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import StatusMessage from '@/components/shared/StatusMessage.vue';
import TextLink from '@/components/shared/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Email verification',
        description:
            'Please verify your email address by clicking on the link we just emailed to you.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Email verification" />

    <StatusMessage v-if="status === 'verification-link-sent'">
        A new verification link has been sent to the email address you provided
        during registration.
    </StatusMessage>

    <Form
        v-bind="send.form()"
        class="flex flex-col items-center gap-6"
        v-slot="{ processing }"
    >
        <Button type="submit" :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />
            Resend verification email
        </Button>

        <TextLink :href="logout()" as="button" class="text-sm">
            Log out
        </TextLink>
    </Form>
</template>
