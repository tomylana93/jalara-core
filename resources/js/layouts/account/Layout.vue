<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { isActivePath } from '@/lib/navigation';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const page = usePage();

const accountNavItems = [
    { label: 'Profile', href: editProfile() },
    { label: 'Security', href: editSecurity() },
    { label: 'Appearance', href: editAppearance() },
];
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            title="Account"
            description="Manage your profile, sign-in security, and appearance."
        />

        <div class="flex flex-col gap-6 lg:flex-row lg:gap-12">
            <nav
                class="flex gap-1 overflow-x-auto lg:w-48 lg:shrink-0 lg:flex-col"
                aria-label="Account"
            >
                <Button
                    v-for="item in accountNavItems"
                    :key="item.label"
                    variant="ghost"
                    :class="[
                        'justify-start',
                        { 'bg-muted': isActivePath(item.href.url, page.url) },
                    ]"
                    as-child
                >
                    <Link
                        :href="item.href"
                        :aria-current="
                            isActivePath(item.href.url, page.url)
                                ? 'page'
                                : undefined
                        "
                    >
                        {{ item.label }}
                    </Link>
                </Button>
            </nav>

            <section class="max-w-xl min-w-0 flex-1 space-y-12">
                <slot />
            </section>
        </div>
    </div>
</template>
