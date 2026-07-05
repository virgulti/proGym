<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import ExerciseSetTracker from '@/components/ExerciseSetTracker.vue';
import RestTimerBadge from '@/components/RestTimerBadge.vue';
import { Badge } from '@/components/ui/badge';
import scheduleRoutes from '@/routes/schedules';

interface PreviousData {
    weights: (number | null)[];
    completed_sets: boolean[];
    final_set_weight: number | null;
    today: {
        id: number;
        weights: (number | null)[];
        completed_sets: boolean[];
        final_set_weight: number | null;
    } | null;
}

interface ScheduleExercise {
    id: number;
    name: string;
    description: string | null;
    image_url: string | null;
    order: number;
    sets: number;
    reps: number | null;
    is_custom_reps: boolean;
    custom_reps: number[] | null;
    rest_seconds: number;
    has_final_set: boolean;
    final_set_drop_percent: number;
    superset_group: number | null;
    weight_mode: 'total' | 'one_side';
    previous: PreviousData;
    today_note: string | null;
}

const props = defineProps<{
    schedule: {
        id: number;
        name: string;
        description: string | null;
        notes: string | null;
    };
    exercises: ScheduleExercise[];
}>();

// The last breadcrumb entry is rendered as plain text (see Breadcrumbs.vue)
// and can't reference `schedule` anyway (defineOptions is hoisted above
// the component's props) — the page <Head> title carries the real name.
defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Sessioni', href: scheduleRoutes.index() },
            { title: 'Dettaglio sessione', href: scheduleRoutes.index() },
        ],
    },
});

// Exercises arrive pre-ordered by `order`; group consecutive entries that
// share the same non-null superset_group into a single visual block.
const blocks = computed(() => {
    const result: ScheduleExercise[][] = [];

    for (const exercise of props.exercises) {
        const lastBlock = result[result.length - 1];

        if (
            exercise.superset_group !== null &&
            lastBlock?.[0].superset_group === exercise.superset_group
        ) {
            lastBlock.push(exercise);
        } else {
            result.push([exercise]);
        }
    }

    return result;
});
</script>

<template>
    <Head :title="schedule.name" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-semibold">{{ schedule.name }}</h1>
            <p v-if="schedule.description" class="text-muted-foreground">
                {{ schedule.description }}
            </p>
        </div>

        <p v-if="exercises.length === 0" class="text-muted-foreground">
            Nessun esercizio in questa sessione.
        </p>

        <div v-else class="flex flex-col gap-3">
            <div
                v-for="(block, index) in blocks"
                :key="index"
                :class="[
                    'flex flex-col gap-3',
                    block.length > 1 &&
                        'rounded-xl border-2 border-dashed border-primary/40 p-3',
                ]"
            >
                <div v-if="block.length > 1" class="flex items-center gap-2">
                    <Badge variant="outline" class="w-fit">Superset</Badge>
                    <RestTimerBadge :seconds="block[0].rest_seconds" />
                </div>

                <ExerciseSetTracker
                    v-for="exercise in block"
                    :key="exercise.id"
                    :schedule-id="schedule.id"
                    :exercise="exercise"
                    :show-timer="block.length === 1"
                />
            </div>
        </div>
    </div>
</template>
