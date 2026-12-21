<script setup lang="ts">
import { useLayout } from '@/layout/composables/layout';
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip, type ChartConfiguration } from 'chart.js';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

export interface CategoryMetric {
    label: string;
    count: number;
    amount: number;
    weight: number;
}

const props = defineProps<{
    categories: CategoryMetric[];
}>();

const { isDarkTheme } = useLayout();
const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;

const FONT_FAMILY = "'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', -apple-system, sans-serif";

const formatINR = (val: number) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const formatCompactINR = (val: number) => {
    if (val >= 100000) return `₹${(val / 100000).toFixed(1)}L`;
    if (val >= 1000) return `₹${(val / 1000).toFixed(0)}k`;
    return `₹${Math.round(val)}`;
};

const buildConfig = (): ChartConfiguration<'bar'> => {
    const dark = isDarkTheme.value;
    const items = (props.categories || []).slice(0, 6);
    const gridColor = dark ? 'rgba(226, 238, 236, 0.08)' : 'rgba(28, 54, 51, 0.07)';
    const tickColor = dark ? '#9ab3ae' : '#5c7571';

    const barPalette = ['#4a8b80', '#c08f34', '#0284c7', '#10b981', '#356f66', '#d97706'];

    return {
        type: 'bar',
        data: {
            labels: items.map((c) => c.label),
            datasets: [
                {
                    label: '30D Sales',
                    data: items.map((c) => Number(c.amount || 0)),
                    backgroundColor: items.map((_, idx) => barPalette[idx % barPalette.length]),
                    borderRadius: 6,
                    borderSkipped: false,
                    barThickness: 18,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: dark ? '#0d1d1b' : '#142826',
                    titleColor: '#edf6f4',
                    bodyColor: '#d7e6e3',
                    borderColor: dark ? 'rgba(226, 238, 236, 0.16)' : 'rgba(255, 255, 255, 0.12)',
                    borderWidth: 1,
                    padding: 10,
                    cornerRadius: 10,
                    titleFont: { family: FONT_FAMILY, size: 11, weight: 700 },
                    bodyFont: { family: FONT_FAMILY, size: 12, weight: 500 },
                    callbacks: {
                        label: (ctx) => {
                            const item = items[ctx.dataIndex];
                            if (!item) return '';
                            return [
                                ` Sales: ${formatINR(item.amount)}`,
                                ` Sold: ${item.count} item${item.count === 1 ? '' : 's'} · ${Number(item.weight || 0).toFixed(3)} g`,
                            ];
                        },
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    border: { display: false },
                    ticks: {
                        color: tickColor,
                        maxTicksLimit: 4,
                        font: { family: FONT_FAMILY, size: 11 },
                        callback: (v) => formatCompactINR(Number(v)),
                    },
                },
                y: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: {
                        color: dark ? '#edf6f4' : '#1c3633',
                        font: { family: FONT_FAMILY, size: 11.5, weight: 600 },
                    },
                },
            },
        },
    };
};

const renderChart = () => {
    if (!canvasRef.value) return;
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
    if (!props.categories?.length) return;
    chartInstance = new Chart(canvasRef.value, buildConfig());
};

onMounted(renderChart);

watch(
    () => [props.categories, isDarkTheme.value],
    () => {
        renderChart();
    },
    { deep: true },
);

onBeforeUnmount(() => {
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
});
</script>

<template>
    <div v-if="categories && categories.length > 0" class="relative h-[220px] w-full">
        <canvas ref="canvasRef" aria-label="Top categories sales breakdown chart" />
    </div>
    <div v-else class="flex h-[220px] flex-col items-center justify-center text-center text-xs text-[var(--text-color-secondary)]">
        <p class="font-semibold text-[var(--maniratn-ink)]">No category sales recorded in the last 30 days</p>
        <p class="mt-1">Category breakdown will appear automatically as invoices are billed.</p>
    </div>
</template>
