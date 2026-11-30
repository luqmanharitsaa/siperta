// Grafik batang Chart.js (hanya komponen yang dipakai, agar bundle kecil).
// Data dibaca dari <script type="application/json" id="..."> yang dirender server.
import { BarController, BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend);

export function renderGrafik(canvas) {
    const source = document.getElementById(canvas.dataset.chart);
    if (!source) return;

    const data = JSON.parse(source.textContent);
    const font = { family: getComputedStyle(document.body).fontFamily, size: 11 };

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                { label: 'Ruangan', data: data.ruangan, backgroundColor: '#2563eb', borderRadius: 4, maxBarThickness: 28 },
                { label: 'Alat', data: data.alat, backgroundColor: '#06b6d4', borderRadius: 4, maxBarThickness: 28 },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', align: 'start', labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, font } },
                tooltip: { callbacks: { label: (ctx) => ` ${ctx.dataset.label}: ${ctx.parsed.y} peminjaman` } },
            },
            scales: {
                x: { grid: { display: false }, ticks: { font, color: '#64748b' } },
                y: { beginAtZero: true, ticks: { precision: 0, font, color: '#94a3b8' }, grid: { color: '#f1f5f9' } },
            },
        },
    });
}
