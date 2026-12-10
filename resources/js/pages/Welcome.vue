<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

defineProps<{
    canRegister: boolean;
}>();

const page = usePage();
const user = page.props.auth.user;

setLayoutProps(
    user
        ? {
              title: 'Welcome back',
              description: `You're signed in as ${user.name}.`,
          }
        : {
              title: 'Welcome',
              description: 'Log in to your account to continue.',
          },
);
</script>

<template>
    <Head title="Welcome" />

    <nav aria-label="Get started" class="flex flex-col gap-3">
        <Button v-if="user" as-child class="w-full">
            <Link :href="dashboard()">Go to dashboard</Link>
        </Button>
        <template v-else>
            <Button as-child class="w-full">
                <Link :href="login()">Log in</Link>
            </Button>
            <Button
                v-if="canRegister"
                as-child
                variant="outline"
                class="w-full"
            >
                <Link :href="register()">Create an account</Link>
            </Button>
        </template>
    </nav>
</template>
