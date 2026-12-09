<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Account', href: editProfile() },
            { title: 'Appearance', href: edit() },
        ],
    },
});
</script>

<template>
    <Head title="Appearance" />

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Appearance"
            description="Choose a light, dark, or system theme for this device"
        />
        <AppearanceTabs />
    </div>
</template>
