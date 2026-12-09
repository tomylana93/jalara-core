<script setup lang="ts">
import Breadcrumbs from '@/components/layout/Breadcrumbs.vue';
import ThemeToggle from '@/components/layout/ThemeToggle.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/lib/navigation';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <header
        class="sticky top-0 z-10 flex h-14 shrink-0 items-center gap-3 border-b bg-background px-4 md:px-6"
    >
        <SidebarTrigger class="-ml-1 size-8" />
        <Breadcrumbs
            v-if="breadcrumbs.length > 0"
            :breadcrumbs="breadcrumbs"
            class="min-w-0 flex-1"
        />
        <div class="ml-auto flex shrink-0 items-center gap-1">
            <ThemeToggle />
        </div>
    </header>
</template>
