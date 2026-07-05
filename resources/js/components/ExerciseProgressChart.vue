<script setup lang="ts">
import { Chart as ChartJS, registerables } from 'chart.js';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';

ChartJS.register(...registerables);

// Fixed categorical order, cycled only if an exercise has more sets than colors.
const seriesColors = [
    'hsl(24 90% 54%)',
    'hsl(210 90% 60%)',
    'hsl(150 60% 45%)',
    'hsl(280 65% 65%)',
    'hsl(0 70% 60%)',
    'hsl(50 90% 55%)',
];

const props = defineProps<{
    labels: string[];
    series: { label: string; data: (number | null)[] }[];
}>();

const chartData = computed(() => ({
    labels: props.labels,
    datasets: props.series.map((serie, index) => ({
        label: serie.label,
        data: serie.data,
        borderColor: seriesColors[index % seriesColors.length],
        backgroundColor: seriesColors[index % seriesColors.length],
        tension: 0.3,
        pointRadius: 3,
        spanGaps: true,
    })),
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: true, position: 'bottom' as const },
    },
    scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true },
    },
};
</script>

<template>
    <div class="h-72">
        <Line :data="chartData" :options="chartOptions" />
    </div>
</template>
