<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Dumbbell, ListChecks } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import exerciseRoutes from '@/routes/exercises';
import scheduleRoutes from '@/routes/schedules';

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

        <div class="grid gap-4 md:grid-cols-2">
            <Link
                :href="scheduleRoutes.index()"
                class="flex flex-col gap-2 rounded-xl border border-sidebar-border/70 p-6 transition-colors hover:border-sidebar-border dark:border-sidebar-border"
            >
                <ListChecks class="size-8 text-primary" />
                <h2 class="text-lg font-medium">Schede</h2>
                <p class="text-sm text-muted-foreground">
                    Vai all'elenco delle schede palestra e inizia un
                    allenamento.
                </p>
                <Button as-child class="mt-2 w-fit">
                    <span>Vai alle schede</span>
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
