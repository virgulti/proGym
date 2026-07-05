<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import WorkoutController from '@/actions/App/Http/Controllers/WorkoutController';
import WorkoutScheduleController from '@/actions/App/Http/Controllers/WorkoutScheduleController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import scheduleRoutes from '@/routes/schedules';
import workoutRoutes from '@/routes/workouts';

interface WorkoutSchedule {
    id: number;
    name: string;
    order: number;
    exercises_count: number;
}

interface Workout {
    id: number;
    name: string;
    is_active: boolean;
    schedules: WorkoutSchedule[];
}

const props = defineProps<{
    workouts: Workout[];
    availableSchedules: { id: number; name: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Workout', href: workoutRoutes.index() },
        ],
    },
});

const selectedScheduleId = ref<Record<number, string>>({});

function availableSchedulesFor(workout: Workout) {
    const attachedIds = new Set(workout.schedules.map((s) => s.id));

    return props.availableSchedules.filter((s) => !attachedIds.has(s.id));
}

function addSchedule(workout: Workout) {
    const scheduleId = selectedScheduleId.value[workout.id];

    if (!scheduleId) {
        return;
    }

    router.post(
        WorkoutScheduleController.store.url(workout.id),
        { schedule_id: scheduleId, order: workout.schedules.length + 1 },
        { preserveScroll: true },
    );
}

function move(workout: Workout, schedule: WorkoutSchedule, direction: -1 | 1) {
    const sorted = [...workout.schedules].sort((a, b) => a.order - b.order);
    const index = sorted.findIndex((s) => s.id === schedule.id);
    const swapWith = index + direction;

    if (swapWith < 0 || swapWith >= sorted.length) {
        return;
    }

    [sorted[index], sorted[swapWith]] = [sorted[swapWith], sorted[index]];

    router.put(
        WorkoutScheduleController.reorder.url(workout.id),
        { schedule_ids: sorted.map((s) => s.id) },
        { preserveScroll: true },
    );
}

function removeSchedule(workout: Workout, schedule: WorkoutSchedule) {
    router.delete(
        WorkoutScheduleController.destroy.url([workout.id, schedule.id]),
        { preserveScroll: true },
    );
}

function activate(workout: Workout) {
    router.post(WorkoutController.activate.url(workout.id), {}, { preserveScroll: true });
}

function removeWorkout(workout: Workout) {
    if (confirm(`Eliminare il workout "${workout.name}"?`)) {
        router.delete(WorkoutController.destroy.url(workout.id), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="Workout" />

    <div class="flex flex-col gap-6 p-4">
        <h1 class="text-xl font-semibold">Workout</h1>

        <div class="flex flex-col gap-4">
            <div
                v-for="workout in workouts"
                :key="workout.id"
                class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                :class="{ 'border-primary': workout.is_active }"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-medium">{{ workout.name }}</h2>
                        <span
                            v-if="workout.is_active"
                            class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                        >
                            Attivo
                        </span>
                    </div>
                    <div class="flex gap-2">
                        <Button
                            v-if="!workout.is_active"
                            size="sm"
                            variant="secondary"
                            @click="activate(workout)"
                        >
                            Attiva
                        </Button>
                        <Button
                            size="sm"
                            variant="destructive"
                            @click="removeWorkout(workout)"
                        >
                            Elimina
                        </Button>
                    </div>
                </div>

                <div class="mt-4 flex flex-col gap-2">
                    <div
                        v-for="schedule in [...workout.schedules].sort(
                            (a, b) => a.order - b.order,
                        )"
                        :key="schedule.id"
                        class="flex items-center justify-between gap-2 rounded-lg border border-sidebar-border/50 px-3 py-2"
                    >
                        <span
                            >{{ schedule.name }} ({{
                                schedule.exercises_count
                            }})</span
                        >
                        <div class="flex gap-2">
                            <Button
                                size="sm"
                                variant="secondary"
                                @click="move(workout, schedule, -1)"
                                >▲</Button
                            >
                            <Button
                                size="sm"
                                variant="secondary"
                                @click="move(workout, schedule, 1)"
                                >▼</Button
                            >
                            <Button size="sm" variant="secondary" as-child>
                                <Link :href="scheduleRoutes.edit(schedule.id)"
                                    >Modifica</Link
                                >
                            </Button>
                            <Button
                                size="sm"
                                variant="destructive"
                                @click="removeSchedule(workout, schedule)"
                                >Rimuovi</Button
                            >
                        </div>
                    </div>

                    <p
                        v-if="workout.schedules.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Nessuna sessione in questo workout.
                    </p>
                </div>

                <div
                    v-if="availableSchedulesFor(workout).length > 0"
                    class="mt-4 flex items-center gap-2"
                >
                    <select
                        v-model="selectedScheduleId[workout.id]"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="" disabled selected class="text-black">
                            Aggiungi sessione...
                        </option>
                        <option
                            v-for="schedule in availableSchedulesFor(workout)"
                            :key="schedule.id"
                            :value="schedule.id"
                            class="text-black"
                        >
                            {{ schedule.name }}
                        </option>
                    </select>
                    <Button size="sm" @click="addSchedule(workout)"
                        >Aggiungi</Button
                    >
                </div>

                <Button size="sm" variant="secondary" as-child class="mt-2 w-fit">
                    <Link
                        :href="scheduleRoutes.create({ query: { workout: workout.id } })"
                        >Nuova sessione</Link
                    >
                </Button>
            </div>

            <p v-if="workouts.length === 0" class="text-muted-foreground">
                Nessun workout creato.
            </p>
        </div>

        <div
            class="max-w-sm rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
        >
            <h2 class="mb-4 text-lg font-medium">Nuovo workout</h2>

            <Form
                v-bind="WorkoutController.store.form()"
                class="flex flex-col gap-4"
                reset-on-success
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-1">
                    <Label for="name">Nome</Label>
                    <Input id="name" name="name" required />
                    <InputError :message="errors.name" />
                </div>

                <Button :disabled="processing" class="w-fit"
                    >Crea workout</Button
                >
            </Form>
        </div>
    </div>
</template>
