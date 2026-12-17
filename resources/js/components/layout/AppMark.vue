<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import type { HTMLAttributes } from 'vue';
import { getInitials } from '@/composables/useInitials';
import { cn } from 'cn';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();

const page = usePage();
const appName = import.meta.env.VITE_APP_NAME || 'Home';
</script>

<template>
    <!-- Provisional mark: name initials until an approved logo asset exists. -->
    <span
        :class="
            cn(
                'flex aspect-square size-8 shrink-0 items-center justify-center rounded-md bg-primary text-xs font-semibold text-primary-foreground',
                props.class,
            )
        "
        aria-hidden="true"
    >
        {{ getInitials(page.props.app?.name ?? appName) }}
    </span>
</template>
