<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import ExerciseController from '@/actions/App/Http/Controllers/ExerciseController';
import { Button } from '@/components/ui/button';
import exerciseRoutes from '@/routes/exercises';

interface Exercise {
    id: number;
    name: string;
    description: string | null;
    image_url: string | null;
}

defineProps<{
    exercises: Exercise[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Esercizi', href: exerciseRoutes.index() }],
    },
});

function destroy(exercise: Exercise) {
    if (confirm(`Eliminare l'esercizio "${exercise.name}"?`)) {
        router.delete(ExerciseController.destroy.url(exercise.id));
    }
}
</script>

<template>
    <Head title="Esercizi" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">Esercizi</h1>
            <Button as-child>
                <Link :href="exerciseRoutes.create()">Nuovo esercizio</Link>
            </Button>
        </div>

        <p v-if="exercises.length === 0" class="text-muted-foreground">
            Nessun esercizio ancora.
        </p>

        <ul v-else class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="exercise in exercises"
                :key="exercise.id"
                class="flex flex-col gap-2 rounded-xl bg-card p-4 text-card-foreground"
            >
            <div class="w-full h-32 flex items-center justify-center">
                <img
                    v-if="exercise.image_url"
                    :src="exercise.image_url"
                    :alt="exercise.name"
                    class="w-1/2 h-auto object-contain rounded-md"
                />
                </div>
                <h2 class="text-lg font-medium">{{ exercise.name }}</h2>
                <p class="text-sm text-card-foreground/70">
                    {{ exercise.description }}
                </p>
                <div class="mt-auto flex gap-2 pt-2">
                    <Button as-child size="sm" variant="secondary">
                        <Link :href="exerciseRoutes.edit(exercise.id)"
                            >Modifica</Link
                        >
                    </Button>
                    <Button
                        size="sm"
                        variant="destructive"
                        @click="destroy(exercise)"
                    >
                        Elimina
                    </Button>
                </div>
            </li>
        </ul>
    </div>
</template>
