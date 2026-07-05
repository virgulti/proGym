<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ExerciseProgressChart from '@/components/ExerciseProgressChart.vue';
import { dashboard } from '@/routes';
import trendingRoutes from '@/routes/trending';

interface Progress {
    labels: string[];
    series: { label: string; data: (number | null)[] }[];
}

defineProps<{
    exercise: { id: number; name: string };
    progress: Progress;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Andamento', href: dashboard() },
            { title: 'Dettaglio esercizio', href: trendingRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head :title="`Andamento ${exercise.name}`" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <h1 class="text-xl font-semibold">{{ exercise.name }}</h1>

        <p
            v-if="progress.labels.length === 0"
            class="text-muted-foreground"
        >
            Nessuna sessione registrata per questo esercizio.
        </p>

        <div
            v-else
            class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
        >
            <ExerciseProgressChart
                :labels="progress.labels"
                :series="progress.series"
            />
        </div>
    </div>
</template>
