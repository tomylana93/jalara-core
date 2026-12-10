<script setup lang="ts">
import type { LinkComponentBaseProps, Method } from '@inertiajs/core';
import { Link } from '@inertiajs/vue3';

defineProps<{
    href: LinkComponentBaseProps['href'];
    method?: Method;
    as?: string;
}>();
</script>

<template>
    <Link
        :href="href"
        :method="method"
        :as="as"
        class="rounded-sm text-foreground underline decoration-foreground/40 underline-offset-4 transition-colors outline-none hover:decoration-foreground focus-visible:ring-3 focus-visible:ring-ring/50"
    >
        <slot />
    </Link>
</template>
