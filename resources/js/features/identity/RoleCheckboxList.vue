<script setup lang="ts">
import { Checkbox } from '@/components/ui/checkbox';
import { FieldError } from '@/components/ui/field';
import { Label } from '@/components/ui/label';
import type { RoleOption } from '@/types';

defineProps<{
    roles: RoleOption[];
    /** Prefix that keeps checkbox ids unique when several lists share a page. */
    idPrefix: string;
    legend: string;
    error?: string;
}>();

const selected = defineModel<string[]>({ required: true });

function toggle(id: string, checked: boolean): void {
    selected.value = checked
        ? [...selected.value, id]
        : selected.value.filter((value) => value !== id);
}
</script>

<template>
    <fieldset
        class="space-y-3"
        :aria-describedby="error ? `${idPrefix}-error` : undefined"
    >
        <legend class="sr-only">{{ legend }}</legend>
        <div v-for="role in roles" :key="role.id">
            <Label
                :for="`${idPrefix}-${role.id}`"
                class="flex items-center gap-3"
            >
                <Checkbox
                    :id="`${idPrefix}-${role.id}`"
                    :model-value="selected.includes(role.id)"
                    :disabled="!role.assignable"
                    @update:model-value="toggle(role.id, $event === true)"
                />
                <span>{{ role.name }}</span>
                <span
                    v-if="!role.assignable"
                    class="text-xs text-muted-foreground"
                >
                    (not available to you)
                </span>
            </Label>
        </div>
        <FieldError v-if="error" :id="`${idPrefix}-error`">{{
            error
        }}</FieldError>
    </fieldset>
</template>
