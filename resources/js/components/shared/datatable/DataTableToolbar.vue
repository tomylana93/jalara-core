<script setup lang="ts">
import { RotateCcw, Search } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupInput,
} from '@/components/ui/input-group';
import type { DataTableFilter as FilterDefinition } from '@/types';
import DataTableFilter from './DataTableFilter.vue';

defineProps<{
    search: string;
    searchPlaceholder: string;
    filters: FilterDefinition[];
    filterValues: Record<string, string>;
    canReset: boolean;
}>();

const emit = defineEmits<{
    'update:search': [value: string];
    'update:filter': [key: string, value: string];
    reset: [];
}>();
</script>

<template>
    <div class="flex min-w-0 flex-col gap-2 sm:flex-row sm:flex-wrap">
        <InputGroup class="h-9 min-w-0 sm:max-w-sm sm:min-w-56 sm:flex-1">
            <InputGroupAddon><Search aria-hidden="true" /></InputGroupAddon>
            <InputGroupInput
                type="search"
                class="h-full min-h-0"
                :model-value="search"
                :placeholder="searchPlaceholder"
                aria-label="Search"
                @update:model-value="emit('update:search', String($event))"
            />
        </InputGroup>
        <DataTableFilter
            v-for="filter in filters"
            :key="filter.key"
            :filter="filter"
            :model-value="filterValues[filter.key] ?? ''"
            @update:model-value="emit('update:filter', filter.key, $event)"
        />
        <Button
            v-if="canReset"
            type="button"
            variant="ghost"
            class="h-9"
            @click="emit('reset')"
        >
            <RotateCcw data-icon="inline-start" aria-hidden="true" />
            Reset filters
        </Button>
        <div v-if="$slots.default" class="flex items-center gap-2 sm:ml-auto">
            <slot />
        </div>
    </div>
</template>
