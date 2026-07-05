<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import ScheduleController from '@/actions/App/Http/Controllers/ScheduleController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import scheduleRoutes from '@/routes/schedules';

defineProps<{
    workoutId: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Sessioni', href: scheduleRoutes.index() },
            { title: 'Nuova sessione', href: scheduleRoutes.create() },
        ],
    },
});
</script>

<template>
    <Head title="Nuova sessione" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            variant="small"
            title="Nuova sessione"
            description="Crea una nuova sessione palestra"
        />

        <Form
            v-bind="ScheduleController.store.form()"
            class="max-w-lg space-y-6"
            v-slot="{ errors, processing }"
        >
            <input
                v-if="workoutId"
                type="hidden"
                name="workout_id"
                :value="workoutId"
            />

            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    autofocus
                    placeholder="Es. A"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Descrizione</Label>
                <Textarea
                    id="description"
                    name="description"
                    placeholder="Es. Spalle, tricipiti"
                />
                <InputError :message="errors.description" />
            </div>

            <div class="grid gap-2">
                <Label for="notes">Note</Label>
                <Textarea id="notes" name="notes" placeholder="Note opzionali" />
                <InputError :message="errors.notes" />
            </div>

            <div class="flex items-center gap-4">
                <Button variant="success" :disabled="processing">Salva</Button>
            </div>
        </Form>
    </div>
</template>
