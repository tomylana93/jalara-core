<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted } from 'vue';
import AppLogo from '@/components/layout/AppLogo.vue';
import NavMain from '@/components/layout/NavMain.vue';
import NavUser from '@/components/layout/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { filterNavigation, navigation } from '@/lib/navigation';
import { dashboard } from '@/routes';

const page = usePage();
const visibleNavigation = computed(() =>
    filterNavigation(navigation, page.props.auth.permissions),
);
const { setOpenMobile } = useSidebar();

// The mobile drawer is transient: close it after every completed visit.
onUnmounted(router.on('navigate', () => setOpenMobile(false)));
</script>

<template>
    <Sidebar collapsible="icon">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        :tooltip="page.props.app.name"
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :groups="visibleNavigation" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
