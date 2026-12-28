// Draws every <canvas data-chart="line|bar|doughnut" data-labels="[]" data-values="[]" data-colors="[]" data-max="100">.
Chart.defaults.font.family = '"Segoe UI", Arial, sans-serif';
document.querySelectorAll('canvas[data-chart]').forEach((el) => {
  const type = el.dataset.chart;
  const round = type === 'doughnut';
  new Chart(el, {
    type,
    data: {
      labels: JSON.parse(el.dataset.labels),
      datasets: [{
        label: el.dataset.name,
        data: JSON.parse(el.dataset.values),
        backgroundColor: el.dataset.colors ? JSON.parse(el.dataset.colors) : type === 'line' ? 'rgba(47,111,209,.12)' : '#2f6fd1',
        borderColor: round ? '#fff' : '#2f6fd1',
        pointBackgroundColor: '#1e3a8a',
        fill: type === 'line',
        tension: 0,
        maxBarThickness: 40,
      }],
    },
    options: {
      maintainAspectRatio: false,
      animation: false,
      cutout: round ? '60%' : undefined,
      plugins: { legend: { display: false } },
      scales: round ? {} : {
        x: { grid: { display: false } },
        y: { beginAtZero: true, max: el.dataset.max ? Number(el.dataset.max) : undefined, grid: { color: '#eef0f4' } },
      },
    },
  });
});
