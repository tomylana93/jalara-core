<script setup lang="ts">
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { getInitials } from '@/composables/useInitials';
import type { AuthUser } from '@/types';

const { showEmail = false } = defineProps<{
    user: AuthUser;
    showEmail?: boolean;
}>();
</script>

<template>
    <Avatar class="size-8 shrink-0 rounded-lg" aria-hidden="true">
        <AvatarFallback class="rounded-lg">
            {{ getInitials(user.name) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid min-w-0 flex-1 text-left text-sm leading-tight">
        <span class="truncate font-medium" :title="user.name">
            {{ user.name }}
        </span>
        <span
            v-if="showEmail"
            class="truncate text-xs text-muted-foreground"
            :title="user.email"
        >
            {{ user.email }}
        </span>
    </div>
</template>
