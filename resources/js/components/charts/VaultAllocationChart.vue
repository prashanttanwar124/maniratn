<script setup lang="ts">
import { useLayout } from '@/layout/composables/layout';
import { ArcElement, Chart, DoughnutController, Tooltip, type ChartConfiguration } from 'chart.js';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

Chart.register(DoughnutController, ArcElement, Tooltip);

const props = defineProps<{
    cash: number;
    bank: number;
    goldValue: number;
    silverValue: number;
}>();

const { isDarkTheme } = useLayout();
const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;

const FONT_FAMILY = "'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', -apple-system, sans-serif";

const totalValue = computed(
    () => Math.max(0, Number(props.cash || 0)) + Math.max(0, Number(props.bank || 0)) + Math.max(0, Number(props.goldValue || 0)) + Math.max(0, Number(props.silverValue || 0)),
);

const formatCompactINR = (val: number) => {
    if (val >= 10000000) return `₹${(val / 10000000).toFixed(2)}Cr`;
    if (val >= 100000) return `₹${(val / 100000).toFixed(2)}L`;
    if (val >= 1000) return `₹${(val / 1000).toFixed(1)}k`;
    return `₹${Math.round(val)}`;
};

const formatINR = (val: number) =>
    new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const buildConfig = (): ChartConfiguration<'doughnut'> => {
    const dark = isDarkTheme.value;
    const rawValues = [
        Math.max(0, Number(props.cash || 0)),
        Math.max(0, Number(props.bank || 0)),
        Math.max(0, Number(props.goldValue || 0)),
        Math.max(0, Number(props.silverValue || 0)),
    ];
    const hasData = rawValues.some((v) => v > 0);
    const values = hasData ? rawValues : [1, 1, 1, 1];

    return {
        type: 'doughnut',
        data: {
            labels: ['Cash in Hand', 'Bank Account', 'Gold Safe', 'Silver Drawer'],
            datasets: [
                {
                    data: values,
                    backgroundColor: hasData
                        ? [dark ? '#4a8b80' : '#1c3633', '#0284c7', '#c08f34', dark ? '#94a3b8' : '#cbd5e1']
                        : [dark ? 'rgba(226,238,236,0.12)' : '#e2e8f0'],
                    borderColor: dark ? '#122422' : '#ffffff',
                    borderWidth: 3,
                    hoverOffset: hasData ? 5 : 0,
                    borderRadius: 4,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '73%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    enabled: hasData,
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
                            const val = Number(ctx.parsed || 0);
                            const pct = totalValue.value > 0 ? ((val / totalValue.value) * 100).toFixed(1) : '0.0';
                            return ` ${formatINR(val)} (${pct}%)`;
                        },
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
    chartInstance = new Chart(canvasRef.value, buildConfig());
};

onMounted(renderChart);

watch(
    () => [props.cash, props.bank, props.goldValue, props.silverValue, isDarkTheme.value],
    () => {
        renderChart();
    },
);

onBeforeUnmount(() => {
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
});
</script>

<template>
    <div class="relative mx-auto h-[180px] w-[180px]">
        <canvas ref="canvasRef" aria-label="Vault asset allocation chart" />
        <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
            <span class="text-[10px] font-bold uppercase tracking-[0.06em] text-[var(--text-color-secondary)]">Total Assets</span>
            <span class="mt-0.5 text-base font-extrabold tabular-nums text-[var(--maniratn-ink)]">
                {{ formatCompactINR(totalValue) }}
            </span>
        </div>
    </div>
</template>
