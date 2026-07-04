<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import WorkoutLogController from '@/actions/App/Http/Controllers/WorkoutLogController';
import RestTimerBadge from '@/components/RestTimerBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

interface PreviousData {
    weights: (number | null)[];
    final_set_weight: number | null;
    today: {
        id: number;
        weights: (number | null)[];
        final_set_weight: number | null;
    } | null;
}

interface ScheduleExercise {
    id: number;
    name: string;
    description: string | null;
    image_url: string | null;
    sets: number;
    reps: number | null;
    is_custom_reps: boolean;
    custom_reps: number[] | null;
    rest_seconds: number;
    has_final_set: boolean;
    final_set_drop_percent: number;
    previous: PreviousData;
}

const props = defineProps<{
    scheduleId: number;
    exercise: ScheduleExercise;
}>();

const weights = ref<(number | null)[]>(
    Array.from(
        { length: props.exercise.sets },
        (_, i) => props.exercise.previous.today?.weights[i] ?? null,
    ),
);

const finalSetWeight = ref<number | null>(
    props.exercise.previous.today?.final_set_weight ?? null,
);
const finalSetTouched = ref(false);
const saved = ref(false);

function repsForSet(index: number): number | string {
    if (props.exercise.is_custom_reps && props.exercise.custom_reps) {
        return props.exercise.custom_reps[index] ?? '?';
    }

    return props.exercise.reps ?? '?';
}

function placeholderForSet(index: number): string {
    const value = props.exercise.previous.weights[index];

    return value === null || value === undefined ? '~' : String(value);
}

const finalSetPlaceholder = computed(() => {
    const value = props.exercise.previous.final_set_weight;

    return value === null || value === undefined ? '~' : String(value);
});

const finalSetLabel = computed(() =>
    props.exercise.final_set_drop_percent === 0
        ? '(max)'
        : `-${props.exercise.final_set_drop_percent}%`,
);

function onSetInput(index: number, raw: string) {
    weights.value[index] = raw === '' ? null : Number(raw);

    // Live-recompute the final set suggestion from the last regular set,
    // unless the user has already edited the final set field manually.
    if (
        !finalSetTouched.value &&
        index === props.exercise.sets - 1 &&
        weights.value[index] !== null
    ) {
        const drop = props.exercise.final_set_drop_percent;
        finalSetWeight.value =
            Math.round(weights.value[index]! * (1 - drop / 100) * 10) / 10;
    }
}

function onFinalSetInput(raw: string) {
    finalSetTouched.value = true;
    finalSetWeight.value = raw === '' ? null : Number(raw);
}

function save() {
    router.post(
        WorkoutLogController.store.url([props.scheduleId, props.exercise.id]),
        {
            weights: weights.value,
            final_set_weight: props.exercise.has_final_set
                ? finalSetWeight.value
                : null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                saved.value = true;
                setTimeout(() => (saved.value = false), 2000);
            },
        },
    );
}
</script>

<template>
    <div
        class="flex items-start gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
    >
        <img
            v-if="exercise.image_url"
            :src="exercise.image_url"
            :alt="exercise.name"
            class="h-16 w-16 shrink-0 rounded-md object-cover"
        />
        <div class="flex-1">
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-medium">{{ exercise.name }}</h2>
                <RestTimerBadge :seconds="exercise.rest_seconds" />
            </div>

            <div class="mt-3 flex flex-wrap items-end gap-3">
                <div
                    v-for="(weight, index) in weights"
                    :key="index"
                    class="flex flex-col items-center gap-1"
                >
                    <span class="text-xs text-muted-foreground"
                        >{{ repsForSet(index) }} rip.</span
                    >
                    <Input
                        type="number"
                        step="0.5"
                        min="0"
                        class="w-20 text-center"
                        :placeholder="placeholderForSet(index)"
                        :model-value="weight ?? ''"
                        @update:model-value="
                            (v) => onSetInput(index, String(v))
                        "
                    />
                </div>

                <div
                    v-if="exercise.has_final_set"
                    class="flex flex-col items-center gap-1"
                >
                    <span class="text-xs text-muted-foreground">{{
                        finalSetLabel
                    }}</span>
                    <Input
                        type="number"
                        step="0.5"
                        min="0"
                        class="w-20 text-center"
                        :placeholder="finalSetPlaceholder"
                        :model-value="finalSetWeight ?? ''"
                        @update:model-value="(v) => onFinalSetInput(String(v))"
                    />
                </div>

                <Button size="sm" @click="save">{{
                    saved ? 'Salvato ✓' : 'Salva'
                }}</Button>
            </div>
        </div>
    </div>
</template>
