<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { TrendingUp } from '@lucide/vue';
import { dashboard } from '@/routes';
import trendingRoutes from '@/routes/trending';

interface Exercise {
    id: number;
    name: string;
}

defineProps<{
    exercises: Exercise[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Andamento esercizi', href: trendingRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Andamento esercizi" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <h1 class="text-xl font-semibold">Andamento esercizi</h1>

        <p v-if="exercises.length === 0" class="text-muted-foreground">
            Nessun esercizio presente in una sessione.
        </p>

        <ul v-else class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
            <li v-for="exercise in exercises" :key="exercise.id">
                <Link
                    :href="trendingRoutes.show(exercise.id)"
                    class="flex items-center gap-3 rounded-xl border border-sidebar-border/70 p-4 transition-colors hover:border-sidebar-border dark:border-sidebar-border"
                >
                    <TrendingUp class="size-5 text-primary" />
                    <span class="font-medium">{{ exercise.name }}</span>
                </Link>
            </li>
        </ul>
    </div>
</template>
