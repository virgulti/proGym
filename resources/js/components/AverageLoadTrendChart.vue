<script setup lang="ts">
import { Chart as ChartJS, registerables } from 'chart.js';
import type { TooltipItem } from 'chart.js';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';

ChartJS.register(...registerables);

const props = defineProps<{
    labels: string[];
    averages: number[];
}>();

const chartData = computed(() => ({
    labels: props.labels,
    datasets: [
        {
            data: props.averages,
            borderColor: 'hsl(24 90% 54%)',
            backgroundColor: 'hsl(24 90% 54% / 0.15)',
            fill: true,
            tension: 0.3,
            pointRadius: 3,
            pointBackgroundColor: 'hsl(24 90% 54%)',
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (item: TooltipItem<'line'>) => `${item.parsed.y} kg/serie`,
            },
        },
    },
    scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true },
    },
};
</script>

<template>
    <div class="h-48">
        <Line :data="chartData" :options="chartOptions" />
    </div>
</template>
