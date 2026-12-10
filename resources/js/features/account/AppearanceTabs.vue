<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

defineProps<{
    labelledby: string;
}>();

const { appearance, updateAppearance } = useAppearance();

const options = [
    { value: 'light', Icon: Sun, label: 'Light' },
    { value: 'dark', Icon: Moon, label: 'Dark' },
    { value: 'system', Icon: Monitor, label: 'System' },
] as const;
</script>

<template>
    <div
        role="group"
        :aria-labelledby="labelledby"
        class="inline-flex flex-wrap gap-1 rounded-lg border p-1"
    >
        <button
            v-for="{ value, Icon, label } in options"
            :key="value"
            type="button"
            :aria-pressed="appearance === value"
            :class="[
                'flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm transition-colors outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
                appearance === value
                    ? 'bg-muted font-medium text-foreground'
                    : 'text-muted-foreground hover:text-foreground',
            ]"
            @click="updateAppearance(value)"
        >
            <component :is="Icon" class="size-4" aria-hidden="true" />
            {{ label }}
        </button>
    </div>
</template>
