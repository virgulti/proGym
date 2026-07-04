<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{
    seconds: number;
}>();

const remaining = ref(props.seconds);
const running = ref(false);
let intervalId: ReturnType<typeof setInterval> | undefined;

function toggle() {
    if (running.value) {
        stop();
        remaining.value = props.seconds;
    } else {
        running.value = true;
        intervalId = setInterval(() => {
            remaining.value -= 1;
        }, 1000);
    }
}

function stop() {
    running.value = false;

    if (intervalId !== undefined) {
        clearInterval(intervalId);
        intervalId = undefined;
    }
}

onBeforeUnmount(stop);
</script>

<template>
    <Badge
        variant="secondary"
        class="cursor-pointer select-none"
        :class="{
            'bg-destructive text-destructive-foreground':
                running && remaining < 0,
        }"
        @click="toggle"
    >
        {{ remaining }}"
    </Badge>
</template>
