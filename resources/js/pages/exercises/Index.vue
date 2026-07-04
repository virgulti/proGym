<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import exerciseRoutes from '@/routes/exercises';

interface Exercise {
    id: number;
    name: string;
    description: string | null;
}

defineProps<{
    exercises: Exercise[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Esercizi', href: exerciseRoutes.index() }],
    },
});
</script>

<template>
    <Head title="Esercizi" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <h1 class="text-xl font-semibold">Esercizi</h1>

        <p v-if="exercises.length === 0" class="text-muted-foreground">
            Nessun esercizio ancora.
        </p>

        <ul v-else class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="exercise in exercises"
                :key="exercise.id"
                class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            >
                <h2 class="text-lg font-medium">{{ exercise.name }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ exercise.description }}
                </p>
            </li>
        </ul>
    </div>
</template>
