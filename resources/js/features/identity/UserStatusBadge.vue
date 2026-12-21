<script setup lang="ts">
import { Ban, CircleCheck, UserX } from '@lucide/vue';
import type { Component } from 'vue';
import { Badge } from '@/components/ui/badge';
import type { UserStatus } from '@/types';

defineProps<{ status: UserStatus }>();

// Text and icon carry the meaning; the semantic token only reinforces it.
const presentation: Record<
    UserStatus,
    { label: string; icon: Component; tone: string }
> = {
    active: { label: 'Active', icon: CircleCheck, tone: 'text-success' },
    suspended: { label: 'Suspended', icon: Ban, tone: 'text-warning' },
    deactivated: {
        label: 'Deactivated',
        icon: UserX,
        tone: 'text-muted-foreground',
    },
};
</script>

<template>
    <Badge variant="outline">
        <component
            :is="presentation[status].icon"
            :class="presentation[status].tone"
            aria-hidden="true"
        />
        {{ presentation[status].label }}
    </Badge>
</template>
