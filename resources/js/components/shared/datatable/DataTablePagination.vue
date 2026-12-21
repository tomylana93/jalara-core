<script setup lang="ts">
import {
    ChevronLeft,
    ChevronRight,
    ChevronsLeft,
    ChevronsRight,
} from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

const props = defineProps<{
    page: number;
    perPage: number;
    rowCount: number;
    visibleRows: number;
    pageSizeOptions: number[];
}>();

const emit = defineEmits<{
    'update:page': [value: number];
    'update:perPage': [value: number];
}>();

const pageCount = computed(() =>
    Math.max(Math.ceil(props.rowCount / props.perPage), 1),
);

const from = computed(() =>
    props.rowCount === 0 ? 0 : (props.page - 1) * props.perPage + 1,
);

const to = computed(() =>
    props.rowCount === 0
        ? 0
        : Math.min(from.value + props.visibleRows - 1, props.rowCount),
);
</script>

<template>
    <div
        class="flex w-full flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <p class="text-sm text-muted-foreground tabular-nums">
            Showing {{ from }} to {{ to }} of {{ rowCount }}
        </p>
        <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
            <div class="flex items-center gap-2">
                <span class="text-sm whitespace-nowrap text-muted-foreground">
                    Rows per page
                </span>
                <Select
                    :model-value="String(perPage)"
                    @update:model-value="emit('update:perPage', Number($event))"
                >
                    <SelectTrigger class="w-20" aria-label="Rows per page">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent side="top">
                        <SelectGroup>
                            <SelectItem
                                v-for="option in pageSizeOptions"
                                :key="option"
                                :value="String(option)"
                            >
                                {{ option }}
                            </SelectItem>
                        </SelectGroup>
                    </SelectContent>
                </Select>
            </div>
            <p class="text-sm font-medium whitespace-nowrap tabular-nums">
                Page {{ page }} of {{ pageCount }}
            </p>
            <div class="flex items-center gap-1">
                <Button
                    variant="outline"
                    size="icon-sm"
                    :disabled="page <= 1"
                    aria-label="First page"
                    @click="emit('update:page', 1)"
                >
                    <ChevronsLeft aria-hidden="true" />
                </Button>
                <Button
                    variant="outline"
                    size="icon-sm"
                    :disabled="page <= 1"
                    aria-label="Previous page"
                    @click="emit('update:page', page - 1)"
                >
                    <ChevronLeft aria-hidden="true" />
                </Button>
                <Button
                    variant="outline"
                    size="icon-sm"
                    :disabled="page >= pageCount"
                    aria-label="Next page"
                    @click="emit('update:page', page + 1)"
                >
                    <ChevronRight aria-hidden="true" />
                </Button>
                <Button
                    variant="outline"
                    size="icon-sm"
                    :disabled="page >= pageCount"
                    aria-label="Last page"
                    @click="emit('update:page', pageCount)"
                >
                    <ChevronsRight aria-hidden="true" />
                </Button>
            </div>
        </div>
    </div>
</template>
