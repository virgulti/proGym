<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BookOpen,
    Dumbbell,
    FolderGit2,
    LayoutGrid,
    ListChecks,
    Rows3,
    TrendingUp,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import exercises from '@/routes/exercises';
import schedules from '@/routes/schedules';
import trending from '@/routes/trending';
import workouts from '@/routes/workouts';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Sessioni',
        href: schedules.index(),
        icon: ListChecks,
    },
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Workout',
        href: workouts.index(),
        icon: Rows3,
    },
    {
        title: 'Esercizi',
        href: exercises.index(),
        icon: Dumbbell,
    },
    {
        title: 'Andamento',
        href: trending.index(),
        icon: TrendingUp,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
