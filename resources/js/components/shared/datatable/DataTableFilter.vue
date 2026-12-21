<script setup lang="ts">
import { computed } from 'vue';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { DataTableFilter } from '@/types';

const props = defineProps<{ filter: DataTableFilter; modelValue: string }>();

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

// Reka Select rejects an empty-string item value, so "All" uses a sentinel.
const all = '__all';

const options = computed(() => [
    { value: all, label: 'All' },
    ...props.filter.options,
]);

const selectedLabel = computed(
    () =>
        options.value.find((option) => option.value === props.modelValue)
            ?.label ?? 'All',
);
</script>

<template>
    <Select
        :model-value="modelValue || all"
        @update:model-value="
            emit('update:modelValue', $event === all ? '' : String($event))
        "
    >
        <SelectTrigger
            class="h-9 w-full min-w-0 sm:w-48"
            :aria-label="filter.label"
        >
            <SelectValue>{{ filter.label }}: {{ selectedLabel }}</SelectValue>
        </SelectTrigger>
        <SelectContent>
            <SelectGroup>
                <SelectItem
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </SelectItem>
            </SelectGroup>
        </SelectContent>
    </Select>
</template>
