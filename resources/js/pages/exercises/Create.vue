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

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Esercizi', href: exerciseRoutes.index() },
            { title: 'Nuovo esercizio', href: exerciseRoutes.create() },
        ],
    },
});
</script>

<template>
    <Head title="Nuovo esercizio" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            variant="small"
            title="Nuovo esercizio"
            description="Aggiungi un esercizio al catalogo"
        />

        <Form
            v-bind="ExerciseController.store.form()"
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
                    placeholder="Es. Panca piana"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Descrizione</Label>
                <Textarea
                    id="description"
                    name="description"
                    placeholder="Note opzionali"
                />
                <InputError :message="errors.description" />
            </div>

            <div class="grid gap-2">
                <Label for="image">Immagine</Label>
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
