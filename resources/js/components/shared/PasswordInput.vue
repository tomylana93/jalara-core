<script setup lang="ts">
import { Eye, EyeOff, LockKeyhole } from '@lucide/vue';
import { ref, useAttrs, useTemplateRef } from 'vue';
import type { HTMLAttributes } from 'vue';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupInput,
} from '@/components/ui/input-group';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
    class?: HTMLAttributes['class'];
    autofocus?: boolean;
}>();

const model = defineModel<string>();
const attrs = useAttrs();
const showPassword = ref(false);
const inputRef = useTemplateRef('inputRef');

defineExpose({
    focus: () => inputRef.value?.$el?.focus(),
});
</script>

<template>
    <InputGroup :class="props.class">
        <InputGroupInput
            v-focus="props.autofocus"
            ref="inputRef"
            v-model="model"
            v-bind="attrs"
            :type="showPassword ? 'text' : 'password'"
        />
        <InputGroupAddon>
            <LockKeyhole aria-hidden="true" />
        </InputGroupAddon>
        <InputGroupAddon align="inline-end">
            <InputGroupButton
                type="button"
                size="icon-xs"
                :disabled="attrs.disabled as boolean | undefined"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                :aria-pressed="showPassword"
                :aria-controls="attrs.id as string | undefined"
                @click="showPassword = !showPassword"
            >
                <EyeOff v-if="showPassword" aria-hidden="true" />
                <Eye v-else aria-hidden="true" />
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
</template>
