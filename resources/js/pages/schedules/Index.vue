<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import scheduleRoutes from '@/routes/schedules';

interface Schedule {
    id: number;
    name: string;
    description: string | null;
}

defineProps<{
    schedules: Schedule[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Schede', href: scheduleRoutes.index() }],
    },
});
</script>

<template>
    <Head title="Schede" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <h1 class="text-xl font-semibold">Schede</h1>

        <p v-if="schedules.length === 0" class="text-muted-foreground">
            Nessuna scheda ancora.
        </p>

        <ul v-else class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="schedule in schedules"
                :key="schedule.id"
                class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            >
                <h2 class="text-lg font-medium">{{ schedule.name }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ schedule.description }}
                </p>
            </li>
        </ul>
    </div>
</template>
