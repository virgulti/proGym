<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ScheduleExerciseController from '@/actions/App/Http/Controllers/ScheduleExerciseController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import scheduleRoutes from '@/routes/schedules';

interface ScheduleExercise {
    id: number;
    name: string;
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
    availableExercises: { id: number; name: string }[];
}>();

// The last breadcrumb entry is rendered as plain text and can't reference
// `schedule` anyway (defineOptions is hoisted above the component's props).
defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Schede', href: scheduleRoutes.index() },
            { title: 'Modifica scheda', href: scheduleRoutes.index() },
        ],
    },
});

const editingId = ref<number | null>(null);

function move(exercise: ScheduleExercise, direction: -1 | 1) {
    const sorted = [...props.exercises].sort((a, b) => a.order - b.order);
    const index = sorted.findIndex((e) => e.id === exercise.id);
    const swapWith = index + direction;

    if (swapWith < 0 || swapWith >= sorted.length) {
        return;
    }

    [sorted[index], sorted[swapWith]] = [sorted[swapWith], sorted[index]];

    router.put(
        scheduleRoutes.exercises.reorder.url(props.schedule.id),
        { exercise_ids: sorted.map((e) => e.id) },
        { preserveScroll: true },
    );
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
</script>

<template>
    <Head :title="`Modifica ${schedule.name}`" />

    <div class="flex flex-col gap-6 p-4">
        <h1 class="text-xl font-semibold">Modifica {{ schedule.name }}</h1>

        <div class="flex flex-col gap-3">
            <div
                v-for="exercise in [...exercises].sort(
                    (a, b) => a.order - b.order,
                )"
                :key="exercise.id"
                class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-medium"
                        >{{ exercise.order }}. {{ exercise.name }}</span
                    >
                    <div class="flex gap-2">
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
                            @click="
                                editingId =
                                    editingId === exercise.id
                                        ? null
                                        : exercise.id
                            "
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
                        >({{ exercise.custom_reps?.join('-') }} rip.)</span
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
                    <span v-if="exercise.superset_group">
                        · superset #{{ exercise.superset_group }}</span
                    >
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
                >
                    <input type="hidden" name="order" :value="exercise.order" />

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

                    <div class="flex items-center gap-2">
                        <input
                            :id="`has-final-${exercise.id}`"
                            type="checkbox"
                            name="has_final_set"
                            value="1"
                            :checked="exercise.has_final_set"
                        />
                        <Label :for="`has-final-${exercise.id}`"
                            >Serie finale</Label
                        >
                    </div>

                    <div class="grid gap-1">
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
                        <Label :for="`superset-${exercise.id}`"
                            >Gruppo superset</Label
                        >
                        <Input
                            :id="`superset-${exercise.id}`"
                            name="superset_group"
                            type="number"
                            min="1"
                            :default-value="exercise.superset_group ?? ''"
                        />
                    </div>

                    <div class="col-span-full flex gap-2">
                        <Button
                            variant="success"
                            :disabled="processing"
                            @click="editingId = null"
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

            <p v-if="exercises.length === 0" class="text-muted-foreground">
                Nessun esercizio in questa scheda.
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

                <div class="grid gap-1">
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

                <div class="flex items-center gap-2">
                    <input
                        id="new-has-final"
                        type="checkbox"
                        name="has_final_set"
                        value="1"
                    />
                    <Label for="new-has-final">Serie finale</Label>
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
                        scheda.
                    </p>
                </div>
            </Form>
        </div>
    </div>
</template>
