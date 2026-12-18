/* Dashboard charts: Chart.js with 6M/12M toggle + offline pure Canvas fallback. */
(function () {
  'use strict';

  var dataEl = document.getElementById('chart-data');
  var revenueCanvas = document.getElementById('revenueChart');
  var statusCanvas = document.getElementById('statusChart');
  var revSubtitle = document.getElementById('revSubtitle');

  function markReady() {
    document.querySelectorAll('.skeleton').forEach(function (el) { el.classList.add('is-ready'); });
  }

  if (!dataEl) { markReady(); return; }

  var data = JSON.parse(dataEl.textContent);
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var STATUS_COLORS = ['#60a5fa', '#34d399', '#fbbf24', '#a78bfa'];
  var range = 12;
  var revenueChart = null;
  var statusChart = null;

  function css(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  }

  function palette() {
    return {
      text: css('--muted') || '#9aa3c4',
      grid: css('--line') || 'rgba(255,255,255,.08)',
      tipBg: css('--surface-solid') || '#131627',
      tipText: css('--text') || '#eef0ff'
    };
  }

  function activeSeries() {
    return range === 6
      ? { labels: data.months6, values: data.rev6 }
      : { labels: data.months12, values: data.rev12 };
  }

  function fillGradient(context) {
    var chart = context.chart;
    var area = chart.chartArea;
    if (!area) return 'transparent';
    var g = chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
    g.addColorStop(0, 'rgba(124, 92, 255, 0.42)');
    g.addColorStop(0.55, 'rgba(34, 211, 238, 0.14)');
    g.addColorStop(1, 'rgba(124, 92, 255, 0)');
    return g;
  }

  /* Pure Canvas fallback if Chart.js CDN is unreachable offline */
  function drawFallbackLine(canvas, labels, values) {
    if (!canvas || !labels.length) return;
    var rect = canvas.parentElement.getBoundingClientRect();
    var dpr = window.devicePixelRatio || 1;
    var W = Math.max(280, rect.width);
    var H = Math.max(220, rect.height);
    canvas.width = W * dpr;
    canvas.height = H * dpr;
    var ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);
    ctx.clearRect(0, 0, W, H);

    var c = palette();
    var pad = { t: 20, r: 20, b: 36, l: 64 };
    var cw = W - pad.l - pad.r;
    var ch = H - pad.t - pad.b;
    var maxV = Math.max.apply(null, values.concat([1])) * 1.15;

    ctx.strokeStyle = c.grid;
    ctx.fillStyle = c.text;
    ctx.font = '11px Inter, sans-serif';
    for (var i = 0; i <= 4; i++) {
      var y = pad.t + ch - (ch / 4) * i;
      ctx.beginPath();
      ctx.moveTo(pad.l, y);
      ctx.lineTo(W - pad.r, y);
      ctx.stroke();
      ctx.textAlign = 'right';
      ctx.fillText('$' + Math.round((maxV / 4) * i).toLocaleString(), pad.l - 10, y + 4);
    }

    var pts = values.map(function (v, idx) {
      return {
        x: pad.l + (values.length > 1 ? (cw / (values.length - 1)) * idx : cw / 2),
        y: pad.t + ch - (v / maxV) * ch
      };
    });

    var grad = ctx.createLinearGradient(0, pad.t, 0, pad.t + ch);
    grad.addColorStop(0, 'rgba(124,92,255,0.4)');
    grad.addColorStop(1, 'rgba(124,92,255,0)');
    ctx.beginPath();
    ctx.moveTo(pts[0].x, pad.t + ch);
    pts.forEach(function (p) { ctx.lineTo(p.x, p.y); });
    ctx.lineTo(pts[pts.length - 1].x, pad.t + ch);
    ctx.closePath();
    ctx.fillStyle = grad;
    ctx.fill();

    ctx.beginPath();
    pts.forEach(function (p, idx) { idx === 0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y); });
    ctx.strokeStyle = '#7c5cff';
    ctx.lineWidth = 3;
    ctx.stroke();

    pts.forEach(function (p, idx) {
      ctx.beginPath();
      ctx.arc(p.x, p.y, 4, 0, Math.PI * 2);
      ctx.fillStyle = '#22d3ee';
      ctx.fill();
      if (labels.length <= 7 || idx % 2 === 0 || idx === labels.length - 1) {
        ctx.fillStyle = c.text;
        ctx.textAlign = 'center';
        ctx.fillText(labels[idx], p.x, H - 12);
      }
    });
  }

  function drawFallbackDoughnut(canvas, values, colors) {
    if (!canvas) return;
    var rect = canvas.parentElement.getBoundingClientRect();
    var dpr = window.devicePixelRatio || 1;
    var W = Math.max(200, rect.width);
    var H = Math.max(180, rect.height);
    canvas.width = W * dpr;
    canvas.height = H * dpr;
    var ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);
    ctx.clearRect(0, 0, W, H);

    var total = values.reduce(function (a, b) { return a + b; }, 0);
    var cx = W / 2, cy = H / 2, r = Math.min(W, H) * 0.4;
    if (total === 0) {
      ctx.beginPath();
      ctx.arc(cx, cy, r, 0, Math.PI * 2);
      ctx.strokeStyle = palette().grid;
      ctx.lineWidth = 22;
      ctx.stroke();
      return;
    }
    var angle = -Math.PI / 2;
    values.forEach(function (v, idx) {
      if (v <= 0) return;
      var slice = (v / total) * Math.PI * 2;
      ctx.beginPath();
      ctx.arc(cx, cy, r, angle, angle + slice);
      ctx.strokeStyle = colors[idx % colors.length];
      ctx.lineWidth = 24;
      ctx.stroke();
      angle += slice;
    });
  }

  function build() {
    var c = palette();
    var s = activeSeries();
    if (revSubtitle) {
      revSubtitle.textContent = 'Monthly revenue across the last ' + range + ' months';
    }

    if (typeof Chart === 'undefined') {
      drawFallbackLine(revenueCanvas, s.labels, s.values);
      drawFallbackDoughnut(statusCanvas, data.status.values, STATUS_COLORS);
      markReady();
      return;
    }

    if (revenueCanvas && s.labels.length) {
      if (revenueChart) revenueChart.destroy();
      revenueChart = new Chart(revenueCanvas, {
        type: 'line',
        data: {
          labels: s.labels,
          datasets: [{
            label: 'Revenue',
            data: s.values,
            borderColor: '#7c5cff',
            borderWidth: 3,
            tension: 0.42,
            fill: true,
            backgroundColor: fillGradient,
            pointRadius: range === 6 ? 4 : 0,
            pointBackgroundColor: '#22d3ee',
            pointHoverRadius: 7,
            pointHoverBackgroundColor: '#22d3ee',
            pointHoverBorderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: reduce ? false : { duration: 1000, easing: 'easeOutQuart' },
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: c.tipBg,
              titleColor: c.tipText,
              bodyColor: c.tipText,
              padding: 12,
              cornerRadius: 10,
              displayColors: false,
              callbacks: {
                label: function (ctx) { return ' $' + Number(ctx.parsed.y).toLocaleString(); }
              }
            }
          },
          scales: {
            x: { grid: { display: false }, ticks: { color: c.text, maxRotation: 0, autoSkipPadding: 14 } },
            y: {
              grid: { color: c.grid },
              border: { display: false },
              ticks: {
                color: c.text,
                callback: function (v) { return '$' + Number(v).toLocaleString(); }
              }
            }
          }
        }
      });
    }

    if (statusCanvas) {
      if (statusChart) statusChart.destroy();
      statusChart = new Chart(statusCanvas, {
        type: 'doughnut',
        data: {
          labels: data.status.labels,
          datasets: [{
            data: data.status.values,
            backgroundColor: STATUS_COLORS,
            borderColor: c.tipBg,
            borderWidth: 3,
            hoverOffset: 8
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '72%',
          animation: reduce ? false : { animateRotate: true, duration: 900 },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: c.tipBg,
              titleColor: c.tipText,
              bodyColor: c.tipText,
              padding: 10,
              cornerRadius: 10
            }
          }
        }
      });
    }
  }

  document.querySelectorAll('[data-rev-range]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      range = parseInt(btn.getAttribute('data-rev-range'), 10) || 12;
      document.querySelectorAll('[data-rev-range]').forEach(function (b) {
        b.classList.toggle('is-active', b === btn);
      });
      build();
    });
  });

  build();
  setTimeout(markReady, 260);
  window.addEventListener('veloria:theme', build);
})();
