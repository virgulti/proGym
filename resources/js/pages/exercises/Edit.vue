<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import ExerciseController from '@/actions/App/Http/Controllers/ExerciseController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import exerciseRoutes from '@/routes/exercises';

defineProps<{
    exercise: {
        id: number;
        name: string;
        description: string | null;
    };
}>();

// The last breadcrumb entry is rendered as plain text (see Breadcrumbs.vue),
// so its href is never used as a link and can't reference `exercise` here
// anyway (defineOptions is hoisted above the component's props).
defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Esercizi', href: exerciseRoutes.index() },
            { title: 'Modifica esercizio', href: exerciseRoutes.index() },
        ],
    },
});
</script>

<template>
    <Head title="Modifica esercizio" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            variant="small"
            title="Modifica esercizio"
            :description="exercise.name"
        />

        <Form
            v-bind="ExerciseController.update.form(exercise.id)"
            class="max-w-lg space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    autofocus
                    :default-value="exercise.name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Descrizione</Label>
                <Textarea
                    id="description"
                    name="description"
                    :default-value="exercise.description ?? ''"
                />
                <InputError :message="errors.description" />
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing">Salva</Button>
            </div>
        </Form>
    </div>
</template>
