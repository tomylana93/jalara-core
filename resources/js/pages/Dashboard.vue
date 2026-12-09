<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, Palette, ShieldCheck, UserRound } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { useAuthUser } from '@/composables/useAuthUser';
import { dashboard } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const user = useAuthUser();

const accountTasks = [
    {
        label: 'Profile',
        description: 'Update your name and email address.',
        href: editProfile(),
        icon: UserRound,
    },
    {
        label: 'Security',
        description: 'Change your password and manage how you sign in.',
        href: editSecurity(),
        icon: ShieldCheck,
    },
    {
        label: 'Appearance',
        description: 'Choose a light, dark, or system theme.',
        href: editAppearance(),
        icon: Palette,
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-8">
        <PageHeader
            title="Dashboard"
            :description="`Signed in as ${user.name}.`"
        />

        <section aria-labelledby="account-tasks" class="max-w-2xl space-y-3">
            <h2 id="account-tasks" class="text-base font-medium">
                Your account
            </h2>
            <ul class="divide-y rounded-lg border">
                <li v-for="task in accountTasks" :key="task.label">
                    <Link
                        :href="task.href"
                        class="flex items-center gap-4 px-4 py-3 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <component
                            :is="task.icon"
                            class="size-5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">
                                {{ task.label }}
                            </span>
                            <span class="block text-sm text-muted-foreground">
                                {{ task.description }}
                            </span>
                        </span>
                        <ChevronRight
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </Link>
                </li>
            </ul>
        </section>
    </div>
</template>
