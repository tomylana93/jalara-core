<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
    id?: string;
}>();
</script>

<template>
    <div class="space-y-1">
        <h2 :id="id" class="text-base font-medium">{{ title }}</h2>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </div>
</template>
