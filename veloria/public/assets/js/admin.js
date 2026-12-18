/* Admin Control Center chart (Chart.js with pure Canvas fallback). */
(function () {
  'use strict';

  var dataEl = document.getElementById('admin-chart-data');
  var roleCanvas = document.getElementById('roleChart');
  if (!dataEl || !roleCanvas) return;

  var data = JSON.parse(dataEl.textContent);
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var COLORS = ['#f59e0b', '#34d399', '#fb7185'];
  var chart = null;

  function css(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  }

  function build() {
    var tipBg = css('--surface-solid') || '#131627';
    var tipText = css('--text') || '#eef0ff';
    var values = data.roles.values || [];

    if (typeof Chart === 'undefined') {
      var rect = roleCanvas.parentElement.getBoundingClientRect();
      var dpr = window.devicePixelRatio || 1;
      var W = Math.max(200, rect.width);
      var H = Math.max(180, rect.height);
      roleCanvas.width = W * dpr;
      roleCanvas.height = H * dpr;
      var ctx = roleCanvas.getContext('2d');
      ctx.scale(dpr, dpr);
      var total = values.reduce(function (a, b) { return a + b; }, 0);
      var cx = W / 2, cy = H / 2, r = Math.min(W, H) * 0.38;
      var angle = -Math.PI / 2;
      values.forEach(function (v, idx) {
        if (!v || !total) return;
        var slice = (v / total) * Math.PI * 2;
        ctx.beginPath();
        ctx.arc(cx, cy, r, angle, angle + slice);
        ctx.strokeStyle = COLORS[idx % COLORS.length];
        ctx.lineWidth = 22;
        ctx.stroke();
        angle += slice;
      });
      return;
    }

    if (chart) chart.destroy();
    chart = new Chart(roleCanvas, {
      type: 'doughnut',
      data: {
        labels: data.roles.labels,
        datasets: [{
          data: values,
          backgroundColor: COLORS,
          borderColor: tipBg,
          borderWidth: 3,
          hoverOffset: 8
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '70%',
        animation: reduce ? false : { animateRotate: true, duration: 900 },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: tipBg,
            titleColor: tipText,
            bodyColor: tipText,
            padding: 10,
            cornerRadius: 10
          }
        }
      }
    });
  }

  build();
  window.addEventListener('veloria:theme', build);
})();
