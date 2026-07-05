<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { StickyNote } from '@lucide/vue';
import { computed, ref } from 'vue';
import WorkoutLogController from '@/actions/App/Http/Controllers/WorkoutLogController';
import WorkoutNoteController from '@/actions/App/Http/Controllers/WorkoutNoteController';
import RestTimerBadge from '@/components/RestTimerBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

// Deliberately not using the shadcn Input component here: weight fields
// mirror the old app's plain white/dark-text/orange-border box, which
// stays legible regardless of which card color sits behind it.
const weightInputClass =
    'w-20 rounded-md border-2 border-primary bg-white px-2 py-1 text-center text-sm text-black placeholder:text-gray-400 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none';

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
    sets: number;
    reps: number | null;
    is_custom_reps: boolean;
    custom_reps: number[] | null;
    rest_seconds: number;
    has_final_set: boolean;
    final_set_drop_percent: number;
    weight_mode: 'total' | 'one_side';
    previous: PreviousData;
    today_note: string | null;
}

const props = withDefaults(
    defineProps<{
        scheduleId: number;
        exercise: ScheduleExercise;
        /** Hidden inside a superset, where one shared timer covers the group. */
        showTimer?: boolean;
    }>(),
    { showTimer: true },
);

const noteOpen = ref(false);
const noteText = ref(props.exercise.today_note ?? '');

function saveNote() {
    router.post(
        WorkoutNoteController.store.url([props.scheduleId, props.exercise.id]),
        { note: noteText.value },
        { preserveScroll: true },
    );
}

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

const completedSets = ref<boolean[]>(
    Array.from(
        { length: props.exercise.sets },
        (_, i) => props.exercise.previous.today?.completed_sets[i] ?? false,
    ),
);

function toggleCompleted(index: number) {
    completedSets.value[index] = !completedSets.value[index];
}

/** Whether this set was completed last time, or null if never done before. */
function completedLastTime(index: number): boolean | null {
    return props.exercise.previous.completed_sets[index] ?? null;
}

function repClasses(index: number): (string | Record<string, boolean>)[] {
    return [
        'cursor-pointer rounded px-1 select-none transition-colors',
        {
            'bg-green-800 text-white': completedSets.value[index],
            'text-card-foreground/70': !completedSets.value[index],
            'ring-1 ring-destructive/70':
                !completedSets.value[index] &&
                completedLastTime(index) === false,
        },
    ];
}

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
            completed_sets: completedSets.value,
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
        class="flex items-start gap-4 rounded-xl bg-card p-4 text-card-foreground"
    >
    <div class="w-32 h-32 flex items-center justify-center">
        <img
            v-if="exercise.image_url"
            :src="exercise.image_url"
            :alt="exercise.name"
            class="w-full h-auto object-contain rounded-md"
        />
    </div>
        <div class="flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="flex flex-nowrap flex-none text-lg font-medium">{{ exercise.name }}</h2>
                <RestTimerBadge class="flex flex-nowrap"
                    v-if="showTimer"
                    :seconds="exercise.rest_seconds"
                />
                <Badge variant="outline" class="flex flex-wrap text-xs">
                    {{
                        exercise.weight_mode === 'total'
                            ? 'Peso totale'
                            : 'Peso per lato'
                    }}
                </Badge>
                <button
                    type="button"
                    class="flex flex-nowrap flex-none text-card-foreground/70 hover:text-card-foreground"
                    :class="{ 'text-primary': noteText }"
                    :aria-label="
                        noteOpen ? 'Chiudi note' : 'Aggiungi/modifica nota'
                    "
                    @click="noteOpen = !noteOpen"
                >
                    <StickyNote class="size-4" />
                </button>
            </div>

            <div v-if="noteOpen" class="mt-2 flex flex-col gap-1">
                <textarea
                    v-model="noteText"
                    rows="2"
                    placeholder="Nota per questo esercizio..."
                    class="w-full max-w-md rounded-md border border-input bg-transparent p-2 text-sm"
                    @blur="saveNote"
                />
            </div>

            <div class="mt-3 flex flex-wrap items-end gap-3">
                <div
                    v-for="(weight, index) in weights"
                    :key="index"
                    class="flex flex-col items-center gap-1"
                >
                    <span
                        class="text-xs"
                        :class="repClasses(index)"
                        :title="
                            completedLastTime(index) === false
                                ? 'La volta scorsa non completato'
                                : completedLastTime(index) === true
                                  ? 'La volta scorsa completato'
                                  : undefined
                        "
                        @click="toggleCompleted(index)"
                        >{{ repsForSet(index) }} rip.</span
                    >
                    <input
                        type="number"
                        step="0.5"
                        min="0"
                        :class="weightInputClass"
                        :placeholder="placeholderForSet(index)"
                        :value="weight ?? ''"
                        @input="
                            (e) =>
                                onSetInput(
                                    index,
                                    (e.target as HTMLInputElement).value,
                                )
                        "
                    />
                </div>

                <div
                    v-if="exercise.has_final_set"
                    class="flex flex-col items-center gap-1"
                >
                    <span class="text-xs text-card-foreground/70">{{
                        finalSetLabel
                    }}</span>
                    <input
                        type="number"
                        step="0.5"
                        min="0"
                        :class="weightInputClass"
                        :placeholder="finalSetPlaceholder"
                        :value="finalSetWeight ?? ''"
                        @input="
                            (e) =>
                                onFinalSetInput(
                                    (e.target as HTMLInputElement).value,
                                )
                        "
                    />
                </div>

                <Button size="sm" variant="success" @click="save">{{
                    saved ? 'Salvato ✓' : 'Salva'
                }}</Button>
            </div>
        </div>
    </div>
</template>
