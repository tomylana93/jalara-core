<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { isActivePath } from '@/lib/navigation';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const page = usePage();

const accountNavItems = [
    {
        label: 'Profile',
        description: 'Update your name, email address, and account status.',
        href: editProfile(),
    },
    {
        label: 'Security',
        description:
            'Manage your password, two-factor authentication, and passkeys.',
        href: editSecurity(),
    },
    {
        label: 'Appearance',
        description: 'Choose how the interface looks on this device.',
        href: editAppearance(),
    },
];

// The active section names the page, so every account page has its own h1.
const activeItem = computed(() =>
    accountNavItems.find((item) => isActivePath(item.href.url, page.url)),
);
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader
            :title="activeItem?.label ?? 'Account'"
            :description="activeItem?.description"
        />

        <div class="flex flex-col gap-6 lg:flex-row lg:gap-12">
            <nav
                class="flex flex-wrap gap-1 lg:w-48 lg:shrink-0 lg:flex-col"
                aria-label="Account"
            >
                <Button
                    v-for="item in accountNavItems"
                    :key="item.label"
                    variant="ghost"
                    :class="[
                        'justify-start',
                        { 'bg-muted': item === activeItem },
                    ]"
                    as-child
                >
                    <Link
                        :href="item.href"
                        :aria-current="item === activeItem ? 'page' : undefined"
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
