<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Dumbbell, ListChecks, Rows3 } from '@lucide/vue';
import AttendanceChart from '@/components/AttendanceChart.vue';
import AverageLoadTrendChart from '@/components/AverageLoadTrendChart.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import exerciseRoutes from '@/routes/exercises';
import scheduleRoutes from '@/routes/schedules';
import workoutRoutes from '@/routes/workouts';

interface NextSchedule {
    id: number;
    name: string;
    workout_name: string;
    last_performed_label: string;
}

defineProps<{
    nextSchedule: NextSchedule | null;
    attendance: {
        labels: string[];
        counts: number[];
    };
    averageLoad: {
        labels: string[];
        averages: number[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <h1 class="text-xl font-semibold">Bentornato</h1>

        <Link
            v-if="nextSchedule"
            :href="scheduleRoutes.show(nextSchedule.id)"
            class="flex flex-col gap-1 rounded-xl border border-primary/50 bg-primary/5 p-6 transition-colors hover:border-primary"
        >
            <span class="text-sm font-medium text-primary"
                >Prossima sessione &middot; {{ nextSchedule.workout_name }}</span
            >
            <h2 class="text-lg font-medium">{{ nextSchedule.name }}</h2>
            <p class="text-sm text-muted-foreground">
                Ultima volta: {{ nextSchedule.last_performed_label }}
            </p>
            <Button as-child class="mt-2 w-fit">
                <span>Inizia allenamento</span>
            </Button>
        </Link>

        <Link
            v-else
            :href="workoutRoutes.index()"
            class="flex flex-col gap-1 rounded-xl border border-dashed border-sidebar-border/70 p-6 transition-colors hover:border-sidebar-border dark:border-sidebar-border"
        >
            <span class="flex items-center gap-2 text-lg font-medium">
                <Rows3 class="size-5 text-primary" /> Nessun workout attivo
            </span>
            <p class="text-sm text-muted-foreground">
                Crea un workout e attivalo per vedere qui la prossima
                sessione suggerita.
            </p>
        </Link>

        <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 class="mb-2 text-sm font-medium text-muted-foreground">
                Allenamenti per settimana
            </h2>
            <AttendanceChart
                :labels="attendance.labels"
                :counts="attendance.counts"
            />
        </div>

        <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 class="mb-2 text-sm font-medium text-muted-foreground">
                Trend progresso (kg medi per serie, per settimana)
            </h2>
            <AverageLoadTrendChart
                :labels="averageLoad.labels"
                :averages="averageLoad.averages"
            />
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <Link
                :href="scheduleRoutes.index()"
                class="flex flex-col gap-2 rounded-xl border border-sidebar-border/70 p-6 transition-colors hover:border-sidebar-border dark:border-sidebar-border"
            >
                <ListChecks class="size-8 text-primary" />
                <h2 class="text-lg font-medium">Sessioni</h2>
                <p class="text-sm text-muted-foreground">
                    Vai all'elenco delle sessioni palestra e inizia un
                    allenamento.
                </p>
                <Button as-child class="mt-2 w-fit">
                    <span>Vai alle sessioni</span>
                </Button>
            </Link>

            <Link
                :href="exerciseRoutes.index()"
                class="flex flex-col gap-2 rounded-xl border border-sidebar-border/70 p-6 transition-colors hover:border-sidebar-border dark:border-sidebar-border"
            >
                <Dumbbell class="size-8 text-primary" />
                <h2 class="text-lg font-medium">Esercizi</h2>
                <p class="text-sm text-muted-foreground">
                    Gestisci il catalogo esercizi e le loro immagini.
                </p>
                <Button as-child variant="secondary" class="mt-2 w-fit">
                    <span>Vai al catalogo</span>
                </Button>
            </Link>
        </div>
    </div>
</template>
