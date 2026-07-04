<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import scheduleRoutes from '@/routes/schedules';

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
            { title: 'Schede', href: scheduleRoutes.index() },
            { title: 'Dettaglio scheda', href: scheduleRoutes.index() },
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

function repsLabel(exercise: ScheduleExercise): string {
    if (exercise.is_custom_reps && exercise.custom_reps) {
        return `${exercise.sets} serie: ${exercise.custom_reps.join('-')} rip.`;
    }

    return `${exercise.sets} x ${exercise.reps ?? '?'}`;
}

function finalSetLabel(exercise: ScheduleExercise): string {
    return exercise.final_set_drop_percent === 0
        ? '(max)'
        : `-${exercise.final_set_drop_percent}%`;
}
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
            Nessun esercizio in questa scheda.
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
                <Badge v-if="block.length > 1" variant="outline" class="w-fit">
                    Superset
                </Badge>

                <div
                    v-for="exercise in block"
                    :key="exercise.id"
                    class="flex items-center gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                >
                    <img
                        v-if="exercise.image_url"
                        :src="exercise.image_url"
                        :alt="exercise.name"
                        class="h-16 w-16 shrink-0 rounded-md object-cover"
                    />
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <h2 class="text-lg font-medium">
                                {{ exercise.name }}
                            </h2>
                            <Badge variant="secondary"
                                >{{ exercise.rest_seconds }}"</Badge
                            >
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ repsLabel(exercise) }}
                            <span v-if="exercise.has_final_set">
                                + serie finale {{ finalSetLabel(exercise) }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
