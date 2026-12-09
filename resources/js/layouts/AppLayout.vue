<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppHeader from '@/components/layout/AppHeader.vue';
import AppSidebar from '@/components/layout/AppSidebar.vue';
import { SidebarProvider } from '@/components/ui/sidebar';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/lib/navigation';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage();
</script>

<template>
    <SidebarProvider :default-open="page.props.preferences.sidebarOpen">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-background focus:px-3 focus:py-2 focus:text-sm focus:shadow-md focus:ring-2 focus:ring-ring"
        >
            Skip to main content
        </a>
        <AppSidebar />
        <div class="flex min-w-0 flex-1 flex-col bg-background">
            <AppHeader :breadcrumbs="breadcrumbs" />
            <main
                id="main-content"
                tabindex="-1"
                class="flex min-w-0 flex-1 flex-col gap-6 p-4 focus:outline-none md:p-6"
            >
                <slot />
            </main>
        </div>
        <Toaster />
    </SidebarProvider>
</template>
