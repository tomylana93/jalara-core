<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import type {
    NavigationGroup,
    NavigationLink,
    NavigationParent,
} from '@/lib/navigation';
import { isActivePath, isNavigationParent } from '@/lib/navigation';

defineProps<{
    groups: NavigationGroup[];
}>();

const page = usePage();
const { state, isMobile, setOpen } = useSidebar();

const isActive = (link: NavigationLink): boolean =>
    isActivePath(link.href.url, page.url);

const hasActiveChild = (item: NavigationParent): boolean =>
    item.children.some(isActive);

// Children are hidden in the icon rail, so a parent expands the sidebar first.
function revealChildren(): void {
    if (state.value === 'collapsed' && !isMobile.value) {
        setOpen(true);
    }
}
</script>

<template>
    <SidebarGroup v-for="group in groups" :key="group.id">
        <SidebarGroupLabel>{{ group.label }}</SidebarGroupLabel>
        <SidebarMenu>
            <template v-for="item in group.items" :key="item.id">
                <Collapsible
                    v-if="isNavigationParent(item)"
                    as-child
                    :default-open="hasActiveChild(item)"
                    class="group/collapsible"
                >
                    <SidebarMenuItem>
                        <CollapsibleTrigger as-child>
                            <SidebarMenuButton
                                :tooltip="item.label"
                                :is-active="
                                    state === 'collapsed' &&
                                    hasActiveChild(item)
                                "
                                @click="revealChildren"
                            >
                                <component :is="item.icon" v-if="item.icon" />
                                <span>{{ item.label }}</span>
                                <ChevronRight
                                    class="ml-auto transition-transform group-data-[state=open]/collapsible:rotate-90"
                                    aria-hidden="true"
                                />
                            </SidebarMenuButton>
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <SidebarMenuSub>
                                <SidebarMenuSubItem
                                    v-for="child in item.children"
                                    :key="child.id"
                                >
                                    <SidebarMenuSubButton
                                        as-child
                                        :is-active="isActive(child)"
                                    >
                                        <Link
                                            :href="child.href"
                                            :aria-current="
                                                isActive(child)
                                                    ? 'page'
                                                    : undefined
                                            "
                                        >
                                            <span>{{ child.label }}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </SidebarMenuItem>
                </Collapsible>

                <SidebarMenuItem v-else>
                    <SidebarMenuButton
                        as-child
                        :is-active="isActive(item)"
                        :tooltip="item.label"
                    >
                        <Link
                            :href="item.href"
                            :aria-current="isActive(item) ? 'page' : undefined"
                        >
                            <component :is="item.icon" v-if="item.icon" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </template>
        </SidebarMenu>
    </SidebarGroup>
</template>
