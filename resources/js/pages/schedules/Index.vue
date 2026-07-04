<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import scheduleRoutes from '@/routes/schedules';

interface Schedule {
    id: number;
    name: string;
    description: string | null;
    last_performed_label: string;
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
            <li v-for="schedule in schedules" :key="schedule.id">
                <Link
                    :href="scheduleRoutes.show(schedule.id)"
                    class="block rounded-xl border border-sidebar-border/70 p-4 transition-colors hover:border-sidebar-border dark:border-sidebar-border"
                >
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="text-lg font-medium">{{ schedule.name }}</h2>
                        <Badge variant="secondary">{{
                            schedule.last_performed_label
                        }}</Badge>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ schedule.description }}
                    </p>
                </Link>
            </li>
        </ul>
    </div>
</template>
