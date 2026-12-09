import {
    ArcElement, BarController, BarElement, CategoryScale, Chart, Filler, Legend,
    LineController, LineElement, LinearScale, PieController, PointElement, Tooltip,
} from 'chart.js';
import { chartColors, chartPalette, statusColors } from './theme';

// Register only the parts we use, to keep the download small.
Chart.register(
    ArcElement, BarController, BarElement, CategoryScale, Filler, Legend,
    LineController, LineElement, LinearScale, PieController, PointElement, Tooltip,
);

Chart.defaults.color = chartColors.text;
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.maintainAspectRatio = false;

const axes = {
    x: { grid: { display: false } },
    y: { beginAtZero: true, grid: { color: chartColors.grid }, border: { display: false }, ticks: { precision: 0 } },
};

const builders = {
    pie: ({ labels, values }) => {
        const total = values.reduce((sum, value) => sum + value, 0);

        return {
            type: 'pie',
            data: {
                // Counts in the legend, so colour is never the only clue.
                labels: labels.map((label, i) => `${label}: ${values[i]} (${Math.round((values[i] / total) * 100)}%)`),
                datasets: [{ data: values, backgroundColor: chartPalette, borderColor: chartColors.card, borderWidth: 2 }],
            },
            options: {
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: () => '' } }, // the title already has the numbers
                },
            },
        };
    },

    line: ({ labels, values, label = 'Leads', unit = '' }) => ({
        type: 'line',
        data: {
            labels,
            datasets: [{ label, data: values, borderColor: chartColors.primary, backgroundColor: chartColors.primary, borderWidth: 2, pointRadius: 4 }],
        },
        options: {
            interaction: { mode: 'index', intersect: false }, // hover anywhere above a month
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (item) => `${item.dataset.label}: ${item.parsed.y}${unit}` } },
            },
            scales: unit === '%'
                ? { ...axes, y: { ...axes.y, max: 100, ticks: { callback: (value) => `${value}%` } } }
                : axes,
        },
    }),

    // One colour, one series: a plain count per category (e.g. calls per user).
    column: ({ labels, values, label = 'Count' }) => ({
        type: 'bar',
        data: {
            labels,
            datasets: [{ label, data: values, backgroundColor: chartColors.primary, borderRadius: 4, maxBarThickness: 40 }],
        },
        options: { plugins: { legend: { display: false } }, scales: axes },
    }),

    bar: ({ labels, values }) => ({
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Leads',
                data: values,
                backgroundColor: labels.map((label) => statusColors[label] ?? chartColors.neutral),
                borderColor: chartColors.primary,
                // The very light "Contacted" bar needs an outline to be visible.
                borderWidth: labels.map((label) => (label === 'Contacted' ? 1 : 0)),
                borderRadius: 4,
                maxBarThickness: 40,
            }],
        },
        options: { plugins: { legend: { display: false } }, scales: axes },
    }),
};

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    new Chart(canvas, builders[canvas.dataset.chart](JSON.parse(canvas.dataset.series)));
});
