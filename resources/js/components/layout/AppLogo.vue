<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppMark from '@/components/layout/AppMark.vue';

const page = usePage();
</script>

<template>
    <AppMark />
    <span
        class="min-w-0 flex-1 truncate font-semibold"
        :title="page.props.app.name"
    >
        {{ page.props.app.name }}
    </span>
</template>
