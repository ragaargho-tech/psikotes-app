import ApexCharts from 'apexcharts';

const warnaDasar = getComputedStyle(document.documentElement);
const warna = (nama) => warnaDasar.getPropertyValue(nama).trim();

function gambarGrafikBatang(elemen) {
    new ApexCharts(elemen, {
        chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'IBM Plex Sans, sans-serif' },
        series: [
            { name: 'CFIT', data: [18, 24, 20, 30, 28, 36, 40, 34, 46, 44, 52, 58] },
            { name: 'EPPS', data: [12, 16, 18, 22, 20, 28, 30, 26, 34, 36, 40, 42] },
            { name: 'RIASEC', data: [6, 10, 8, 14, 16, 18, 20, 22, 24, 26, 28, 30] },
        ],
        colors: [warna('--primary'), '#a86b12', '#2f7d4f'],
        xaxis: { categories: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] },
        plotOptions: { bar: { columnWidth: '45%', borderRadius: 3 } },
        dataLabels: { enabled: false },
        legend: { position: 'bottom' },
        grid: { borderColor: warna('--border') },
    }).render();
}

function gambarGrafikDonat(elemen) {
    new ApexCharts(elemen, {
        chart: { type: 'donut', height: 200, fontFamily: 'IBM Plex Sans, sans-serif' },
        series: [67, 33],
        labels: ['Sudah diskor', 'Belum diskor'],
        colors: [warna('--primary'), warna('--border')],
        legend: { show: false },
        dataLabels: { enabled: false },
        plotOptions: { pie: { donut: { size: '78%' } } },
    }).render();
}

document.querySelectorAll('[data-chart="batang"]').forEach(gambarGrafikBatang);
document.querySelectorAll('[data-chart="donat"]').forEach(gambarGrafikDonat);
