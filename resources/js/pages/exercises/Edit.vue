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
        image_url: string | null;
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

            <div class="grid gap-2">
                <Label for="image">Immagine</Label>
                <img
                    v-if="exercise.image_url"
                    :src="exercise.image_url"
                    :alt="exercise.name"
                    class="h-32 w-32 rounded-md object-cover"
                />
                <input
                    id="image"
                    name="image"
                    type="file"
                    accept="image/*"
                    class="h-9 w-full rounded-md border border-input bg-transparent text-sm text-foreground file:mr-3 file:h-full file:border-0 file:bg-transparent file:px-3 file:font-medium file:text-foreground"
                />
                <InputError :message="errors.image" />
            </div>

            <div class="flex items-center gap-4">
                <Button variant="success" :disabled="processing">Salva</Button>
            </div>
        </Form>
    </div>
</template>
