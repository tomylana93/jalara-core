<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SectionHeading from '@/components/shared/SectionHeading.vue';
import AppearanceTabs from '@/features/account/AppearanceTabs.vue';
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

    <section class="space-y-6" aria-labelledby="theme">
        <SectionHeading
            id="theme"
            title="Theme"
            description="Light, dark, or follow your system setting. Saved for this device."
        />
        <AppearanceTabs labelledby="theme" />
    </section>
</template>
