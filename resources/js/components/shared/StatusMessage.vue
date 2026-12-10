<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';
</script>

<template>
    <div role="status" class="flex items-start gap-2 text-sm font-medium">
        <CircleCheck
            class="mt-0.5 size-4 shrink-0 text-success"
            aria-hidden="true"
        />
        <p><slot /></p>
    </div>
</template>
