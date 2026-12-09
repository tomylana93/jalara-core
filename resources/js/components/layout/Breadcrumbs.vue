<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/lib/navigation';

defineProps<{
    breadcrumbs: BreadcrumbItemType[];
}>();
</script>

<template>
    <Breadcrumb>
        <BreadcrumbList class="flex-nowrap">
            <template v-for="(item, index) in breadcrumbs" :key="index">
                <BreadcrumbItem
                    v-if="index === breadcrumbs.length - 1"
                    class="min-w-0"
                >
                    <BreadcrumbPage class="truncate" :title="item.title">
                        {{ item.title }}
                    </BreadcrumbPage>
                </BreadcrumbItem>
                <!-- Narrow screens keep only the current page label. -->
                <template v-else>
                    <BreadcrumbItem class="hidden shrink-0 md:inline-flex">
                        <BreadcrumbLink as-child>
                            <Link :href="item.href">{{ item.title }}</Link>
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                    <BreadcrumbSeparator class="hidden md:block" />
                </template>
            </template>
        </BreadcrumbList>
    </Breadcrumb>
</template>
