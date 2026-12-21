<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from 'cn';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <span
        :class="cn('flex aspect-square size-8 shrink-0', props.class)"
        aria-hidden="true"
    >
        <img
            src="/logo.svg"
            alt=""
            class="size-full object-contain dark:hidden"
        />
        <img
            src="/logo-dark.svg"
            alt=""
            class="hidden size-full object-contain dark:block"
        />
    </span>
</template>
