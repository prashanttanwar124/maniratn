<script setup lang="ts">
import { useLayout } from '@/layout/composables/layout';
import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
    type ChartConfiguration,
} from 'chart.js';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

Chart.register(LineController, BarController, CategoryScale, LinearScale, PointElement, LineElement, BarElement, Filler, Tooltip, Legend);

export interface SalesTrendPoint {
    date: string;
    label: string;
    short_label: string;
    sales: number;
    invoices_count: number;
    collections: number;
    expenses: number;
    net_flow: number;
}

export interface BullionTrendPoint {
    date: string;
    label: string;
    gold_sell: number;
    gold_buy: number;
    silver_sell: number;
}

const props = defineProps<{
    mode: 'overview' | 'sales' | 'collections' | 'bullion';
    range: '7D' | '14D' | '30D';
    salesData: SalesTrendPoint[];
    bullionData: BullionTrendPoint[];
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
    const abs = Math.abs(val);
    const sign = val < 0 ? '-' : '';
    if (abs >= 10000000) return `${sign}₹${(abs / 10000000).toFixed(1)}Cr`;
    if (abs >= 100000) return `${sign}₹${(abs / 100000).toFixed(1)}L`;
    if (abs >= 1000) return `${sign}₹${(abs / 1000).toFixed(0)}k`;
    return `${sign}₹${Math.round(abs)}`;
};

const makeGradient = (ctx: CanvasRenderingContext2D, colorHex: string, topAlpha: number) => {
    const grad = ctx.createLinearGradient(0, 0, 0, 260);
    const r = parseInt(colorHex.slice(1, 3), 16);
    const g = parseInt(colorHex.slice(3, 5), 16);
    const b = parseInt(colorHex.slice(5, 7), 16);
    grad.addColorStop(0, `rgba(${r}, ${g}, ${b}, ${topAlpha})`);
    grad.addColorStop(1, `rgba(${r}, ${g}, ${b}, 0)`);
    return grad;
};

const buildConfig = (ctx: CanvasRenderingContext2D): ChartConfiguration => {
    const dark = isDarkTheme.value;
    const gridColor = dark ? 'rgba(226, 238, 236, 0.08)' : 'rgba(28, 54, 51, 0.07)';
    const tickColor = dark ? '#9ab3ae' : '#5c7571';
    const tooltipBg = dark ? '#0d1d1b' : '#142826';
    const tooltipBorder = dark ? 'rgba(226, 238, 236, 0.16)' : 'rgba(255, 255, 255, 0.12)';
    const pointBorder = dark ? '#122422' : '#ffffff';

    const primaryTeal = '#4a8b80';
    const emerald = '#10b981';
    const gold = '#c08f34';
    const rose = '#ef4444';
    const silver = dark ? '#94a3b8' : '#64748b';

    if (props.mode === 'bullion') {
        const items = props.bullionData || [];
        const labels = items.map((i) => i.label);

        return {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Gold 24K (₹/g)',
                        data: items.map((i) => Number(i.gold_sell || 0)),
                        yAxisID: 'yGold',
                        borderColor: gold,
                        backgroundColor: makeGradient(ctx, gold, dark ? 0.24 : 0.16),
                        borderWidth: 2.5,
                        tension: 0.36,
                        fill: true,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: gold,
                        pointBorderColor: pointBorder,
                        pointBorderWidth: 2,
                    },
                    {
                        label: 'Silver 925 (₹/g)',
                        data: items.map((i) => Number(i.silver_sell || 0)),
                        yAxisID: 'ySilver',
                        borderColor: silver,
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        borderDash: [5, 4],
                        tension: 0.36,
                        fill: false,
                        pointRadius: 2.5,
                        pointHoverRadius: 5,
                        pointBackgroundColor: silver,
                        pointBorderColor: pointBorder,
                        pointBorderWidth: 1.5,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            color: tickColor,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 7,
                            boxHeight: 7,
                            padding: 14,
                            font: { family: FONT_FAMILY, size: 11, weight: 600 },
                        },
                    },
                    tooltip: {
                        backgroundColor: tooltipBg,
                        titleColor: '#edf6f4',
                        bodyColor: '#d7e6e3',
                        borderColor: tooltipBorder,
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 10,
                        titleFont: { family: FONT_FAMILY, size: 11, weight: 700 },
                        bodyFont: { family: FONT_FAMILY, size: 12, weight: 500 },
                        callbacks: {
                            label: (c) => ` ${c.dataset.label}: ₹${Number(c.parsed.y || 0).toLocaleString('en-IN')}/g`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: tickColor, maxRotation: 0, autoSkip: true, font: { family: FONT_FAMILY, size: 11 } },
                    },
                    yGold: {
                        type: 'linear',
                        position: 'left',
                        grid: { color: gridColor },
                        border: { display: false, dash: [3, 3] },
                        ticks: {
                            color: gold,
                            font: { family: FONT_FAMILY, size: 11, weight: 600 },
                            callback: (v) => `₹${Number(v).toLocaleString('en-IN')}`,
                        },
                    },
                    ySilver: {
                        type: 'linear',
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        border: { display: false },
                        ticks: {
                            color: silver,
                            font: { family: FONT_FAMILY, size: 11 },
                            callback: (v) => `₹${Number(v).toLocaleString('en-IN')}`,
                        },
                    },
                },
            },
        };
    }

    const items = props.salesData || [];
    const labels = items.map((i) => (props.range === '30D' ? i.label : `${i.short_label} ${i.label.split(' ')[0]}`));

    const datasets: ChartConfiguration['data']['datasets'] = [];

    if (props.mode === 'overview') {
        datasets.push(
            {
                type: 'line',
                label: 'Sales',
                data: items.map((i) => Number(i.sales || 0)),
                borderColor: primaryTeal,
                backgroundColor: makeGradient(ctx, primaryTeal, dark ? 0.28 : 0.18),
                borderWidth: 2.5,
                tension: 0.36,
                fill: true,
                pointRadius: props.range === '30D' ? 2 : 3.5,
                pointHoverRadius: 6,
                pointBackgroundColor: primaryTeal,
                pointBorderColor: pointBorder,
                pointBorderWidth: 2,
                order: 1,
            },
            {
                type: 'line',
                label: 'Collections',
                data: items.map((i) => Number(i.collections || 0)),
                borderColor: emerald,
                backgroundColor: 'transparent',
                borderWidth: 2,
                borderDash: [4, 4],
                tension: 0.36,
                fill: false,
                pointRadius: props.range === '30D' ? 0 : 2.5,
                pointHoverRadius: 5,
                pointBackgroundColor: emerald,
                pointBorderColor: pointBorder,
                pointBorderWidth: 1.5,
                order: 2,
            },
            {
                type: 'bar',
                label: 'Expenses',
                data: items.map((i) => Number(i.expenses || 0)),
                backgroundColor: dark ? 'rgba(239, 68, 68, 0.35)' : 'rgba(239, 68, 68, 0.22)',
                hoverBackgroundColor: 'rgba(239, 68, 68, 0.55)',
                borderColor: rose,
                borderWidth: 0,
                borderRadius: 5,
                maxBarThickness: 18,
                order: 3,
            },
        );
    } else if (props.mode === 'sales') {
        datasets.push({
            type: 'line',
            label: 'Sales',
            data: items.map((i) => Number(i.sales || 0)),
            borderColor: primaryTeal,
            backgroundColor: makeGradient(ctx, primaryTeal, dark ? 0.32 : 0.2),
            borderWidth: 2.5,
            tension: 0.36,
            fill: true,
            pointRadius: props.range === '30D' ? 2 : 3.5,
            pointHoverRadius: 6,
            pointBackgroundColor: primaryTeal,
            pointBorderColor: pointBorder,
            pointBorderWidth: 2,
        });
    } else {
        datasets.push({
            type: 'line',
            label: 'Collections',
            data: items.map((i) => Number(i.collections || 0)),
            borderColor: emerald,
            backgroundColor: makeGradient(ctx, emerald, dark ? 0.3 : 0.18),
            borderWidth: 2.5,
            tension: 0.36,
            fill: true,
            pointRadius: props.range === '30D' ? 2 : 3.5,
            pointHoverRadius: 6,
            pointBackgroundColor: emerald,
            pointBorderColor: pointBorder,
            pointBorderWidth: 2,
        });
    }

    return {
        type: 'line',
        data: { labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: props.mode === 'overview',
                    position: 'top',
                    align: 'end',
                    labels: {
                        color: tickColor,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 7,
                        boxHeight: 7,
                        padding: 14,
                        font: { family: FONT_FAMILY, size: 11, weight: 600 },
                    },
                },
                tooltip: {
                    backgroundColor: tooltipBg,
                    titleColor: '#edf6f4',
                    bodyColor: '#d7e6e3',
                    borderColor: tooltipBorder,
                    borderWidth: 1,
                    padding: 10,
                    cornerRadius: 10,
                    titleFont: { family: FONT_FAMILY, size: 11, weight: 700 },
                    bodyFont: { family: FONT_FAMILY, size: 12, weight: 500 },
                    callbacks: {
                        title: (tooltipItems) => {
                            const idx = tooltipItems[0]?.dataIndex ?? 0;
                            const pt = items[idx];
                            if (!pt) return '';
                            return `${pt.label} (${pt.invoices_count} bill${pt.invoices_count === 1 ? '' : 's'})`;
                        },
                        label: (c) => ` ${c.dataset.label}: ${formatINR(Number(c.parsed.y || 0))}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: {
                        color: tickColor,
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: props.range === '30D' ? 8 : 7,
                        font: { family: FONT_FAMILY, size: 11 },
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    border: { display: false },
                    ticks: {
                        color: tickColor,
                        maxTicksLimit: 5,
                        font: { family: FONT_FAMILY, size: 11 },
                        callback: (v) => formatCompactINR(Number(v)),
                    },
                },
            },
        },
    };
};

const renderChart = () => {
    if (!canvasRef.value) return;
    const ctx = canvasRef.value.getContext('2d');
    if (!ctx) return;

    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }

    chartInstance = new Chart(ctx, buildConfig(ctx));
};

onMounted(renderChart);

watch(
    () => [props.mode, props.range, props.salesData, props.bullionData, isDarkTheme.value],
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
    <div class="relative h-[270px] w-full">
        <canvas ref="canvasRef" aria-label="Store analytics trend chart" />
    </div>
</template>
