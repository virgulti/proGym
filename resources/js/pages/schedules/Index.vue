<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import scheduleRoutes from '@/routes/schedules';

interface Schedule {
    id: number;
    name: string;
    description: string | null;
    last_performed_label: string;
}

defineProps<{
    activeWorkoutSchedules: Schedule[];
    otherSchedules: Schedule[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Sessioni', href: scheduleRoutes.index() }],
    },
});
</script>

<template>
    <Head title="Sessioni" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <h1 class="text-xl font-semibold">Sessioni</h1>

        <p
            v-if="
                activeWorkoutSchedules.length === 0 &&
                otherSchedules.length === 0
            "
            class="text-muted-foreground"
        >
            Nessuna sessione ancora.
        </p>

        <ul
            v-if="activeWorkoutSchedules.length > 0"
            class="grid gap-3 md:grid-cols-2 lg:grid-cols-3"
        >
            <li v-for="schedule in activeWorkoutSchedules" :key="schedule.id">
                <Link
                    :href="scheduleRoutes.show(schedule.id)"
                    class="block rounded-xl bg-primary p-6 text-center text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    <h2 class="text-3xl font-semibold">{{ schedule.name }}</h2>
                    <p
                        v-if="schedule.description"
                        class="mt-1 text-sm opacity-80"
                    >
                        {{ schedule.description }}
                    </p>
                    <Badge variant="secondary" class="mt-3">{{
                        schedule.last_performed_label
                    }}</Badge>
                </Link>
            </li>
        </ul>

        <template v-if="otherSchedules.length > 0">
            <h2
                v-if="activeWorkoutSchedules.length > 0"
                class="mt-2 text-sm font-medium text-muted-foreground"
            >
                Altre sessioni
            </h2>

            <ul class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                <li v-for="schedule in otherSchedules" :key="schedule.id">
                    <Link
                        :href="scheduleRoutes.show(schedule.id)"
                        class="block rounded-xl bg-primary p-6 text-center text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        <h2 class="text-3xl font-semibold">
                            {{ schedule.name }}
                        </h2>
                        <p
                            v-if="schedule.description"
                            class="mt-1 text-sm opacity-80"
                        >
                            {{ schedule.description }}
                        </p>
                        <Badge variant="secondary" class="mt-3">{{
                            schedule.last_performed_label
                        }}</Badge>
                    </Link>
                </li>
            </ul>
        </template>
    </div>
</template>
