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
        requestNotificationPermission();
        intervalId = setInterval(() => {
            remaining.value -= 1;

            if (remaining.value === 0) {
                notifyRestOver();
            }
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

function requestNotificationPermission() {
    if (typeof Notification !== 'undefined' && Notification.permission === 'default') {
        Notification.requestPermission();
    }
}

function playBeep() {
    const context = new AudioContext();
    const oscillator = context.createOscillator();
    const gain = context.createGain();

    oscillator.connect(gain);
    gain.connect(context.destination);
    oscillator.frequency.value = 880;
    gain.gain.setValueAtTime(0.2, context.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 0.4);

    oscillator.start();
    oscillator.stop(context.currentTime + 0.4);
}

function notifyRestOver() {
    playBeep();

    if (typeof Notification !== 'undefined' && Notification.permission === 'granted') {
        new Notification('Riposo terminato', {
            body: 'Tempo di ripartire con il prossimo set.',
        });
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
