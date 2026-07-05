<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ScheduleExerciseController from '@/actions/App/Http/Controllers/ScheduleExerciseController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import scheduleRoutes from '@/routes/schedules';

interface ScheduleExercise {
    id: number;
    name: string;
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
}

const props = defineProps<{
    schedule: {
        id: number;
        name: string;
        description: string | null;
        notes: string | null;
    };
    exercises: ScheduleExercise[];
    availableExercises: { id: number; name: string }[];
}>();

// The last breadcrumb entry is rendered as plain text and can't reference
// `schedule` anyway (defineOptions is hoisted above the component's props).
defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Workout', href: scheduleRoutes.index() },
            { title: 'Modifica scheda', href: scheduleRoutes.index() },
        ],
    },
});

const editingId = ref<number | null>(null);
const editHasFinalSet = ref(false);
const newHasFinalSet = ref(false);

function toggleEdit(exercise: ScheduleExercise) {
    if (editingId.value === exercise.id) {
        editingId.value = null;

        return;
    }

    editingId.value = exercise.id;
    editHasFinalSet.value = exercise.has_final_set;
}

const sortedExercises = computed(() =>
    [...props.exercises].sort((a, b) => a.order - b.order),
);

function move(exercise: ScheduleExercise, direction: -1 | 1) {
    const sorted = sortedExercises.value;
    const index = sorted.findIndex((e) => e.id === exercise.id);
    const swapWith = index + direction;

    if (swapWith < 0 || swapWith >= sorted.length) {
        return;
    }

    const reordered = [...sorted];
    [reordered[index], reordered[swapWith]] = [
        reordered[swapWith],
        reordered[index],
    ];

    reorder(reordered);
}

function remove(exercise: ScheduleExercise) {
    if (confirm(`Rimuovere "${exercise.name}" dalla scheda?`)) {
        router.delete(
            ScheduleExerciseController.destroy.url([
                props.schedule.id,
                exercise.id,
            ]),
            { preserveScroll: true },
        );
    }
}

function reorder(orderedExercises: ScheduleExercise[]) {
    router.put(
        scheduleRoutes.exercises.reorder.url(props.schedule.id),
        { exercise_ids: orderedExercises.map((e) => e.id) },
        { preserveScroll: true },
    );
}

/**
 * Persist a pivot change by resubmitting the exercise's current
 * configuration merged with the given overrides (the update endpoint
 * requires the full pivot payload, not a partial patch).
 */
function updatePivot(
    exercise: ScheduleExercise,
    overrides: Partial<ScheduleExercise>,
) {
    router.put(
        ScheduleExerciseController.update.url([
            props.schedule.id,
            exercise.id,
        ]),
        {
            order: exercise.order,
            sets: exercise.sets,
            reps: exercise.reps,
            is_custom_reps: exercise.is_custom_reps,
            custom_reps: exercise.custom_reps,
            rest_seconds: exercise.rest_seconds,
            has_final_set: exercise.has_final_set,
            final_set_drop_percent: exercise.final_set_drop_percent,
            superset_group: exercise.superset_group,
            weight_mode: exercise.weight_mode,
            ...overrides,
        },
        { preserveScroll: true },
    );
}

function leaveSuperset(exercise: ScheduleExercise) {
    updatePivot(exercise, { superset_group: null });
}

// Drag and drop: dropping in the middle of a row merges into a superset,
// dropping near its top/bottom edge reorders before/after it instead.
const draggedId = ref<number | null>(null);
const dragOverId = ref<number | null>(null);
const dragZone = ref<'before' | 'after' | 'merge' | null>(null);

function onDragStart(exercise: ScheduleExercise) {
    draggedId.value = exercise.id;
}

function onDragOver(event: DragEvent, exercise: ScheduleExercise) {
    if (draggedId.value === null || draggedId.value === exercise.id) {
        return;
    }

    event.preventDefault();

    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const offset = (event.clientY - rect.top) / rect.height;

    dragOverId.value = exercise.id;
    dragZone.value = offset < 0.25 ? 'before' : offset > 0.75 ? 'after' : 'merge';
}

function onDragLeave(exercise: ScheduleExercise) {
    if (dragOverId.value === exercise.id) {
        dragOverId.value = null;
        dragZone.value = null;
    }
}

function nextSupersetGroup(): number {
    const groups = props.exercises
        .map((e) => e.superset_group)
        .filter((group): group is number => group !== null);

    return groups.length > 0 ? Math.max(...groups) + 1 : 1;
}

function onDrop(target: ScheduleExercise) {
    const dragged = props.exercises.find((e) => e.id === draggedId.value);
    const zone = dragZone.value;

    draggedId.value = null;
    dragOverId.value = null;
    dragZone.value = null;

    if (!dragged || dragged.id === target.id || !zone) {
        return;
    }

    if (zone === 'merge') {
        const group = target.superset_group ?? nextSupersetGroup();

        if (target.superset_group === null) {
            updatePivot(target, { superset_group: group });
        }

        updatePivot(dragged, { superset_group: group });

        return;
    }

    const withoutDragged = sortedExercises.value.filter(
        (e) => e.id !== dragged.id,
    );
    const targetIndex = withoutDragged.findIndex((e) => e.id === target.id);
    const insertAt = zone === 'before' ? targetIndex : targetIndex + 1;

    withoutDragged.splice(insertAt, 0, dragged);
    reorder(withoutDragged);
}
</script>

<template>
    <Head :title="`Modifica ${schedule.name}`" />

    <div class="flex flex-col gap-6 p-4">
        <h1 class="text-xl font-semibold">Modifica {{ schedule.name }}</h1>

        <p class="text-sm text-muted-foreground">
            Trascina un esercizio sopra un altro per creare un superset
            (rilascialo al centro); rilascialo vicino al bordo superiore o
            inferiore per riordinare.
        </p>

        <div class="flex flex-col gap-3">
            <div
                v-for="exercise in sortedExercises"
                :key="exercise.id"
                draggable="true"
                class="relative rounded-xl border p-4 transition-colors"
                :class="[
                    exercise.superset_group
                        ? 'border-primary/50 bg-primary/5'
                        : 'border-sidebar-border/70 dark:border-sidebar-border',
                    dragOverId === exercise.id &&
                        dragZone === 'merge' &&
                        'ring-2 ring-primary',
                ]"
                @dragstart="onDragStart(exercise)"
                @dragover="onDragOver($event, exercise)"
                @dragleave="onDragLeave(exercise)"
                @drop="onDrop(exercise)"
                @dragend="
                    draggedId = null;
                    dragOverId = null;
                    dragZone = null;
                "
            >
                <div
                    v-if="dragOverId === exercise.id && dragZone === 'before'"
                    class="absolute inset-x-4 -top-1.5 h-1 rounded-full bg-primary"
                />
                <div
                    v-if="dragOverId === exercise.id && dragZone === 'after'"
                    class="absolute inset-x-4 -bottom-1.5 h-1 rounded-full bg-primary"
                />

                <div class="flex items-start gap-4">
                    <div
                        class="flex h-16 w-16 shrink-0 items-center justify-center"
                    >
                        <img
                            v-if="exercise.image_url"
                            :src="exercise.image_url"
                            :alt="exercise.name"
                            class="h-auto w-full rounded-md object-contain"
                        />
                    </div>

                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="flex cursor-grab items-center gap-2 font-medium"
                            >
                                <span class="text-muted-foreground">⠿</span>
                                {{ exercise.order }}. {{ exercise.name }}
                                <span
                                    v-if="exercise.superset_group"
                                    class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                                >
                                    Superset #{{ exercise.superset_group }}
                                </span>
                            </span>
                            <div class="flex gap-2">
                                <Button
                                    v-if="exercise.superset_group"
                                    size="sm"
                                    variant="secondary"
                                    @click="leaveSuperset(exercise)"
                                >
                                    Esci dal superset
                                </Button>
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    @click="move(exercise, -1)"
                                    >▲</Button
                                >
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    @click="move(exercise, 1)"
                                    >▼</Button
                                >
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    @click="toggleEdit(exercise)"
                                >
                                    Modifica
                                </Button>
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    @click="remove(exercise)"
                                    >Rimuovi</Button
                                >
                            </div>
                        </div>

                        <p
                            v-if="editingId !== exercise.id"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ exercise.sets }} serie
                            <span v-if="exercise.is_custom_reps"
                                >({{
                                    exercise.custom_reps?.join('-')
                                }}
                                rip.)</span
                            >
                            <span v-else>x {{ exercise.reps }} rip.</span>
                            · riposo {{ exercise.rest_seconds }}"
                            <span v-if="exercise.has_final_set">
                                · serie finale
                                {{
                                    exercise.final_set_drop_percent === 0
                                        ? '(max)'
                                        : `-${exercise.final_set_drop_percent}%`
                                }}
                            </span>
                        </p>

                        <Form
                            v-else
                            v-bind="
                                ScheduleExerciseController.update.form([
                                    schedule.id,
                                    exercise.id,
                                ])
                            "
                            class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3"
                            v-slot="{ errors, processing }"
                            @success="editingId = null"
                        >
                    <input type="hidden" name="order" :value="exercise.order" />
                    <input
                        type="hidden"
                        name="superset_group"
                        :value="exercise.superset_group ?? ''"
                    />

                    <div class="grid gap-1">
                        <Label :for="`sets-${exercise.id}`">Serie</Label>
                        <Input
                            :id="`sets-${exercise.id}`"
                            name="sets"
                            type="number"
                            min="0"
                            :default-value="exercise.sets"
                        />
                        <InputError :message="errors.sets" />
                    </div>

                    <div class="grid gap-1">
                        <Label :for="`reps-${exercise.id}`">Ripetizioni</Label>
                        <Input
                            :id="`reps-${exercise.id}`"
                            name="reps"
                            type="number"
                            min="0"
                            :default-value="exercise.reps ?? ''"
                        />
                        <InputError :message="errors.reps" />
                    </div>

                    <div class="grid gap-1">
                        <Label :for="`rest-${exercise.id}`">Riposo (sec)</Label>
                        <Input
                            :id="`rest-${exercise.id}`"
                            name="rest_seconds"
                            type="number"
                            min="0"
                            :default-value="exercise.rest_seconds"
                        />
                        <InputError :message="errors.rest_seconds" />
                    </div>

                    <div class="col-span-full grid gap-1">
                        <div class="flex items-center gap-2">
                            <input
                                :id="`has-final-${exercise.id}`"
                                type="checkbox"
                                name="has_final_set"
                                value="1"
                                :checked="exercise.has_final_set"
                                @change="
                                    editHasFinalSet = (
                                        $event.target as HTMLInputElement
                                    ).checked
                                "
                            />
                            <Label :for="`has-final-${exercise.id}`"
                                >Serie finale</Label
                            >
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Aggiunge una serie extra a fine esercizio, con un
                            peso ridotto rispetto alle serie normali (es. un
                            ultimo drop-set).
                        </p>
                    </div>

                    <div v-if="editHasFinalSet" class="grid gap-1">
                        <Label :for="`drop-${exercise.id}`"
                            >% riduzione serie finale</Label
                        >
                        <Input
                            :id="`drop-${exercise.id}`"
                            name="final_set_drop_percent"
                            type="number"
                            min="0"
                            max="100"
                            :default-value="exercise.final_set_drop_percent"
                        />
                        <InputError :message="errors.final_set_drop_percent" />
                    </div>

                    <div class="grid gap-1">
                        <Label :for="`weight-mode-${exercise.id}`"
                            >Modalita' peso</Label
                        >
                        <select
                            :id="`weight-mode-${exercise.id}`"
                            name="weight_mode"
                            class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                        >
                            <option
                                value="total"
                                :selected="exercise.weight_mode === 'total'"
                                class="text-black"
                            >
                                Totale
                            </option>
                            <option
                                value="one_side"
                                :selected="exercise.weight_mode === 'one_side'"
                                class="text-black"
                            >
                                Per lato
                            </option>
                        </select>
                    </div>

                    <div class="col-span-full flex gap-2">
                        <Button variant="success" :disabled="processing"
                            >Salva</Button
                        >
                        <Button
                            type="button"
                            variant="secondary"
                            @click="editingId = null"
                            >Annulla</Button
                        >
                    </div>
                </Form>
                    </div>
                </div>
            </div>

            <p v-if="exercises.length === 0" class="text-muted-foreground">
                Nessun esercizio in questa sessione.
            </p>
        </div>

        <div
            class="max-w-lg rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
        >
            <h2 class="mb-4 text-lg font-medium">Aggiungi esercizio</h2>

            <Form
                v-bind="ScheduleExerciseController.store.form(schedule.id)"
                class="grid grid-cols-2 gap-4"
                reset-on-success
                v-slot="{ errors, processing }"
            >
                <div class="col-span-full grid gap-1">
                    <Label for="exercise_id">Esercizio</Label>
                    <select
                        id="exercise_id"
                        name="exercise_id"
                        required
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option
                            v-for="option in availableExercises"
                            :key="option.id"
                            :value="option.id"
                            class="text-black"
                        >
                            {{ option.name }}
                        </option>
                    </select>
                    <InputError :message="errors.exercise_id" />
                </div>

                <input
                    type="hidden"
                    name="order"
                    :value="exercises.length + 1"
                />

                <div class="grid gap-1">
                    <Label for="new-sets">Serie</Label>
                    <Input
                        id="new-sets"
                        name="sets"
                        type="number"
                        min="0"
                        default-value="3"
                    />
                    <InputError :message="errors.sets" />
                </div>

                <div class="grid gap-1">
                    <Label for="new-reps">Ripetizioni</Label>
                    <Input
                        id="new-reps"
                        name="reps"
                        type="number"
                        min="0"
                        default-value="10"
                    />
                    <InputError :message="errors.reps" />
                </div>

                <div class="grid gap-1">
                    <Label for="new-rest">Riposo (sec)</Label>
                    <Input
                        id="new-rest"
                        name="rest_seconds"
                        type="number"
                        min="0"
                        default-value="60"
                    />
                    <InputError :message="errors.rest_seconds" />
                </div>

                <div v-if="newHasFinalSet" class="grid gap-1">
                    <Label for="new-drop">% riduzione serie finale</Label>
                    <Input
                        id="new-drop"
                        name="final_set_drop_percent"
                        type="number"
                        min="0"
                        max="100"
                        default-value="30"
                    />
                    <InputError :message="errors.final_set_drop_percent" />
                </div>

                <div class="col-span-full grid gap-1">
                    <div class="flex items-center gap-2">
                        <input
                            id="new-has-final"
                            type="checkbox"
                            name="has_final_set"
                            value="1"
                            @change="
                                newHasFinalSet = (
                                    $event.target as HTMLInputElement
                                ).checked
                            "
                        />
                        <Label for="new-has-final">Serie finale</Label>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Aggiunge una serie extra a fine esercizio, con un peso
                        ridotto rispetto alle serie normali (es. un ultimo
                        drop-set).
                    </p>
                </div>

                <div class="grid gap-1">
                    <Label for="new-superset">Gruppo superset</Label>
                    <Input
                        id="new-superset"
                        name="superset_group"
                        type="number"
                        min="1"
                    />
                </div>

                <div class="grid gap-1">
                    <Label for="new-weight-mode">Modalita' peso</Label>
                    <select
                        id="new-weight-mode"
                        name="weight_mode"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="total" class="text-black">Totale</option>
                        <option value="one_side" class="text-black">
                            Per lato
                        </option>
                    </select>
                </div>

                <div class="col-span-full">
                    <Button
                        :disabled="
                            processing || availableExercises.length === 0
                        "
                        >Aggiungi</Button
                    >
                    <p
                        v-if="availableExercises.length === 0"
                        class="mt-2 text-sm text-muted-foreground"
                    >
                        Tutti gli esercizi del catalogo sono gia' in questa
                        sessione.
                    </p>
                </div>
            </Form>
        </div>
    </div>
</template>
