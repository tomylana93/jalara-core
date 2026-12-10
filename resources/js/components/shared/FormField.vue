<script setup lang="ts">
import { computed } from 'vue';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldLabel,
} from '@/components/ui/field';

const props = defineProps<{
    id: string;
    label: string;
    error?: string;
    description?: string;
    hideLabel?: boolean;
}>();

const descriptionId = computed(() => `${props.id}-description`);
const errorId = computed(() => `${props.id}-error`);

// Bound onto the control through the default slot so label, help and error stay associated.
const control = computed(() => ({
    id: props.id,
    'aria-invalid': props.error ? true : undefined,
    'aria-describedby':
        [
            props.description ? descriptionId.value : null,
            props.error ? errorId.value : null,
        ]
            .filter(Boolean)
            .join(' ') || undefined,
}));
</script>

<template>
    <Field :data-invalid="error ? true : undefined" class="gap-2">
        <div
            v-if="$slots['label-end']"
            class="flex items-center justify-between gap-2"
        >
            <FieldLabel :for="id">{{ label }}</FieldLabel>
            <slot name="label-end" />
        </div>
        <FieldLabel v-else :for="id" :class="{ 'sr-only': hideLabel }">
            {{ label }}
        </FieldLabel>
        <slot v-bind="control" />
        <FieldDescription v-if="description" :id="descriptionId">
            {{ description }}
        </FieldDescription>
        <FieldError v-if="error" :id="errorId">{{ error }}</FieldError>
    </Field>
</template>
