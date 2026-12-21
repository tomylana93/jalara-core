<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Ellipsis } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { DataTableRowAction } from '@/types';

defineProps<{
    /** Names the menu trigger for assistive technology: "Actions for {recordName}". */
    recordName: string;
    actions: DataTableRowAction[];
}>();
</script>

<template>
    <DropdownMenu v-if="actions.length">
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon-sm"
                :aria-label="`Actions for ${recordName}`"
            >
                <Ellipsis aria-hidden="true" />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
            <DropdownMenuGroup>
                <DropdownMenuItem
                    v-for="action in actions"
                    :key="action.label"
                    as-child
                >
                    <Link :href="action.href">
                        <component
                            :is="action.icon"
                            v-if="action.icon"
                            aria-hidden="true"
                        />
                        {{ action.label }}
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
