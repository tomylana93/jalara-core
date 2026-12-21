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
    <div>
        <div class="relative grid min-h-svh xl:grid-cols-2">
            <div
                class="relative hidden h-full flex-col overflow-hidden bg-muted p-10 text-white xl:flex dark:border-r"
            >
                <img
                    src="/images/auth-background.webp"
                    alt=""
                    class="absolute inset-0 size-full object-cover"
                />
                <div
                    class="absolute inset-0 bg-linear-to-b from-black/60 via-black/10 to-black/70"
                />
                <Link
                    :href="home()"
                    class="dark relative z-20 flex w-fit items-center gap-2 rounded-md text-lg font-medium outline-none focus-visible:ring-3 focus-visible:ring-white/70"
                >
                    <AppMark />
                    <span class="truncate">{{
                        page.props.app?.name ?? appName
                    }}</span>
                </Link>
            </div>
            <main
                tabindex="-1"
                class="flex min-w-0 items-center justify-center px-4 py-10 focus:outline-none sm:px-6 xl:p-8"
            >
                <div class="flex w-full max-w-sm flex-col gap-6">
                    <Link
                        :href="home()"
                        class="flex items-center justify-center gap-2 rounded-md font-semibold outline-none focus-visible:ring-3 focus-visible:ring-ring/50 xl:hidden"
                    >
                        <AppMark />
                        <span class="truncate">{{
                            page.props.app?.name ?? appName
                        }}</span>
                    </Link>
                    <div
                        v-if="title || description"
                        class="space-y-2 text-center"
                    >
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
                </div>
            </main>
        </div>
        <Toaster />
    </div>
</template>
