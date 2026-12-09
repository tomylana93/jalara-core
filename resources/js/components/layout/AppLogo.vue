<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { getInitials } from '@/composables/useInitials';

const page = usePage();
const name = computed(() => page.props.app.name);
</script>

<template>
    <!-- Provisional mark: name initials until an approved logo asset exists. -->
    <span
        class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-md bg-sidebar-primary text-xs font-semibold text-sidebar-primary-foreground"
        aria-hidden="true"
    >
        {{ getInitials(name) }}
    </span>
    <span class="min-w-0 flex-1 truncate font-semibold" :title="name">
        {{ name }}
    </span>
</template>
