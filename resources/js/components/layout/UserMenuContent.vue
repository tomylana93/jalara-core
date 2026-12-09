<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LogOut, Palette, ShieldCheck, UserRound } from '@lucide/vue';
import UserInfo from '@/components/layout/UserInfo.vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { logout } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { AuthUser } from '@/types';

defineProps<{
    user: AuthUser;
}>();

const accountLinks = [
    { label: 'Profile', href: editProfile(), icon: UserRound },
    { label: 'Security', href: editSecurity(), icon: ShieldCheck },
    { label: 'Appearance', href: editAppearance(), icon: Palette },
];
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" show-email />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem
            v-for="link in accountLinks"
            :key="link.label"
            as-child
        >
            <Link class="w-full cursor-pointer" :href="link.href">
                <component :is="link.icon" aria-hidden="true" />
                {{ link.label }}
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem as-child>
        <Link
            class="w-full cursor-pointer"
            :href="logout()"
            as="button"
            data-test="logout-button"
            @click="router.flushAll()"
        >
            <LogOut aria-hidden="true" />
            Log out
        </Link>
    </DropdownMenuItem>
</template>
