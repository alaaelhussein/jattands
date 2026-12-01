/* jttends — tableau de bord admin : courbe des inscriptions (Chart.js). */
(() => {
  const canvas = document.getElementById('signups-chart');
  if (!canvas || typeof window.Chart === 'undefined') return;

  let series = [];
  try {
    series = JSON.parse(canvas.dataset.series || '[]');
  } catch {
    series = [];
  }

  const css = getComputedStyle(document.documentElement);
  const color = (name) => css.getPropertyValue(name).trim();
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // eslint-disable-next-line no-new
  new window.Chart(canvas, {
    type: 'line',
    data: {
      labels: series.map((point) => point.date.slice(8, 10) + '/' + point.date.slice(5, 7)),
      datasets: [{
        label: 'Inscriptions',
        data: series.map((point) => point.count),
        borderColor: color('--brand'),
        backgroundColor: color('--brand-soft'),
        pointBackgroundColor: color('--brand'),
        fill: true,
        tension: 0.3,
        borderWidth: 2,
      }],
    },
    options: {
      animation: reduced ? false : { duration: 480 },
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { ticks: { color: color('--ink-muted'), maxTicksLimit: 8 }, grid: { display: false } },
        y: { beginAtZero: true, ticks: { color: color('--ink-muted'), precision: 0 }, grid: { color: color('--line') } },
      },
    },
  });
})();
