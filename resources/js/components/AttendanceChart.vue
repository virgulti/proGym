<script setup lang="ts">
import { Chart as ChartJS, registerables  } from 'chart.js';
import type {TooltipItem} from 'chart.js';
import { computed } from 'vue';
import { Bar } from 'vue-chartjs';

ChartJS.register(...registerables);

const props = defineProps<{
    labels: string[];
    counts: number[];
}>();

const chartData = computed(() => ({
    labels: props.labels,
    datasets: [
        {
            data: props.counts,
            backgroundColor: 'hsl(24 90% 54%)',
            borderRadius: 4,
            maxBarThickness: 28,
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
                label: (item: TooltipItem<'bar'>) =>
                    `${item.parsed.y} allenament${item.parsed.y === 1 ? 'o' : 'i'}`,
            },
        },
    },
    scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0 } },
    },
};
</script>

<template>
    <div class="h-48">
        <Bar :data="chartData" :options="chartOptions" />
    </div>
</template>
