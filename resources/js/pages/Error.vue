<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, useTemplateRef } from 'vue';
import TextLink from '@/components/shared/TextLink.vue';
import { Button } from '@/components/ui/button';
import { dashboard, home } from '@/routes';

const props = defineProps<{
    status: number;
    reference?: string;
}>();

const messages: Partial<
    Record<number, { title: string; description: string }>
> = {
    403: {
        title: 'Access denied',
        description: 'You do not have permission to access this page.',
    },
    404: {
        title: 'Page not found',
        description: 'Check the address or use the link below to continue.',
    },
    429: {
        title: 'Too many requests',
        description: 'Please wait a moment before trying again.',
    },
    500: {
        title: 'Something went wrong',
        description:
            'We could not complete your request. Please try again later.',
    },
    503: {
        title: 'Service unavailable',
        description:
            'The service is temporarily unavailable. Please try again later.',
    },
};

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));
const message = computed(
    () =>
        messages[props.status] ?? {
            title: 'Request could not be completed',
            description: 'Use the link below to continue.',
        },
);
const canRetry = computed(() => [429, 500, 503].includes(props.status));
const content = useTemplateRef('content');

onMounted(() => content.value?.closest('main')?.focus());

function retry(): void {
    window.location.reload();
}
</script>

<template>
    <div ref="content" class="max-w-md space-y-4">
        <Head :title="message.title" />
        <p class="text-sm font-medium text-muted-foreground">
            Error {{ status }}
        </p>
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ message.title }}
        </h1>
        <p class="text-muted-foreground">{{ message.description }}</p>
        <p
            v-if="status === 500 && reference"
            class="text-sm text-muted-foreground"
        >
            Reference: {{ reference }}
        </p>
        <div class="flex flex-wrap items-center gap-4">
            <Button v-if="canRetry" type="button" @click="retry"
                >Try again</Button
            >
            <TextLink
                :href="signedIn ? dashboard() : home()"
                class="inline-flex min-h-11 items-center"
            >
                {{ signedIn ? 'Go to dashboard' : 'Go home' }}
            </TextLink>
        </div>
    </div>
</template>
