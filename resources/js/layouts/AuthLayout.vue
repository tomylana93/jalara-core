<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import AppMark from '@/components/layout/AppMark.vue';
import { Toaster } from '@/components/ui/sonner';
import { home } from '@/routes';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const appName = import.meta.env.VITE_APP_NAME || 'Home';
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center bg-background px-4 py-10 sm:justify-center sm:px-6"
    >
        <div class="flex w-full max-w-sm flex-col gap-8">
            <header class="flex justify-center">
                <Link
                    :href="home()"
                    class="flex min-w-0 items-center gap-2 rounded-md font-semibold outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
                >
                    <AppMark />
                    <span class="truncate">{{
                        page.props.app?.name ?? appName
                    }}</span>
                </Link>
            </header>
            <main tabindex="-1" class="flex flex-col gap-6 focus:outline-none">
                <div v-if="title || description" class="space-y-2 text-center">
                    <h1
                        v-if="title"
                        class="text-xl font-semibold tracking-tight"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="text-sm text-balance text-muted-foreground"
                    >
                        {{ description }}
                    </p>
                </div>
                <slot />
            </main>
        </div>
        <Toaster />
    </div>
</template>
