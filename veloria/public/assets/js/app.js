/* Veloria UI & Motion Engine (Pure Vanilla JS with optional GSAP enhancement). */
(function () {
  'use strict';

  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var canFinePoint = window.matchMedia('(pointer: fine)').matches;
  var hasGSAP = function () { return typeof window.gsap !== 'undefined'; };

  /* ---------- Theme ---------- */
  function setTheme(theme) {
    root.setAttribute('data-theme', theme);
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-label', theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
    });
    window.dispatchEvent(new CustomEvent('veloria:theme', { detail: { theme: theme } }));
  }

  document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('veloria-theme', next); } catch (e) { /* storage disabled */ }
      setTheme(next);
      if (!reduce) {
        if (hasGSAP()) {
          gsap.fromTo(btn, { rotate: -90, scale: 0.72 }, { rotate: 0, scale: 1, duration: 0.5, ease: 'back.out(2.2)' });
        } else {
          btn.animate(
            [{ transform: 'rotate(-90deg) scale(.75)' }, { transform: 'rotate(0deg) scale(1)' }],
            { duration: 360, easing: 'cubic-bezier(.34,1.56,.64,1)' }
          );
        }
      }
    });
  });
  setTheme(root.getAttribute('data-theme') || 'dark');

  /* ---------- Ambient particle constellation canvas ---------- */
  var canvas = document.getElementById('fxCanvas');
  if (canvas && !reduce) {
    var ctx = canvas.getContext('2d');
    var particles = [];
    var mouse = { x: -9999, y: -9999 };
    var w = 0, h = 0;
    var isAdmin = document.body.classList.contains('auth-admin');
    var dotColor = isAdmin ? 'rgba(251,191,36,' : 'rgba(124,92,255,';
    var lineColor = isAdmin ? 'rgba(16,185,129,' : 'rgba(34,211,238,';

    function resize() {
      w = canvas.width = window.innerWidth;
      h = canvas.height = window.innerHeight;
      var count = Math.min(54, Math.max(22, Math.floor((w * h) / 28000)));
      particles = [];
      for (var i = 0; i < count; i++) {
        particles.push({
          x: Math.random() * w,
          y: Math.random() * h,
          vx: (Math.random() - 0.5) * 0.45,
          vy: (Math.random() - 0.5) * 0.45,
          r: Math.random() * 2 + 1
        });
      }
    }

    window.addEventListener('resize', resize);
    if (canFinePoint) {
      window.addEventListener('pointermove', function (e) {
        mouse.x = e.clientX;
        mouse.y = e.clientY;
      });
    }
    resize();

    function drawFx() {
      ctx.clearRect(0, 0, w, h);
      var light = root.getAttribute('data-theme') === 'light';
      var alphaScale = light ? 0.45 : 0.72;

      for (var i = 0; i < particles.length; i++) {
        var p = particles[i];
        p.x += p.vx;
        p.y += p.vy;
        if (p.x < 0 || p.x > w) p.vx *= -1;
        if (p.y < 0 || p.y > h) p.vy *= -1;

        var dxm = p.x - mouse.x;
        var dym = p.y - mouse.y;
        var dm = Math.sqrt(dxm * dxm + dym * dym);
        if (dm < 140 && dm > 1) {
          p.x += (dxm / dm) * 0.35;
          p.y += (dym / dm) * 0.35;
        }

        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
        ctx.fillStyle = dotColor + (0.65 * alphaScale) + ')';
        ctx.fill();

        for (var j = i + 1; j < particles.length; j++) {
          var q = particles[j];
          var dx = p.x - q.x;
          var dy = p.y - q.y;
          var d = Math.sqrt(dx * dx + dy * dy);
          if (d < 135) {
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineTo(q.x, q.y);
            ctx.strokeStyle = lineColor + (((1 - d / 135) * 0.22) * alphaScale) + ')';
            ctx.lineWidth = 1;
            ctx.stroke();
          }
        }
      }
      requestAnimationFrame(drawFx);
    }
    requestAnimationFrame(drawFx);
  }

  /* ---------- Page loader (first visit per tab) ---------- */
  var loader = document.getElementById('pageLoader');
  if (loader) {
    var seen = false;
    try { seen = sessionStorage.getItem('veloria-intro') === '1'; } catch (e) { /* ignore */ }
    if (reduce || seen) {
      loader.remove();
    } else {
      try { sessionStorage.setItem('veloria-intro', '1'); } catch (e) { /* ignore */ }
      var hideLoader = function () {
        loader.classList.add('is-done');
        setTimeout(function () { loader.remove(); }, 650);
      };
      if (document.readyState === 'complete') {
        setTimeout(hideLoader, 380);
      } else {
        window.addEventListener('load', function () { setTimeout(hideLoader, 380); });
      }
      setTimeout(hideLoader, 2000);
    }
  }

  /* ---------- Mobile navigation ---------- */
  var sidebar = document.getElementById('sidebar');
  var toggle = document.querySelector('[data-nav-toggle]');

  function setNav(open) {
    document.body.classList.toggle('nav-open', open);
    if (toggle) {
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    }
    if (open && sidebar && hasGSAP() && !reduce) {
      gsap.fromTo(sidebar.querySelectorAll('.nav-link'),
        { x: -16, opacity: 0 },
        { x: 0, opacity: 1, duration: 0.35, stagger: 0.04, ease: 'power2.out', clearProps: 'transform,opacity' });
    }
  }

  if (toggle) {
    toggle.addEventListener('click', function () {
      setNav(!document.body.classList.contains('nav-open'));
    });
  }
  var overlay = document.querySelector('[data-nav-close]');
  if (overlay) overlay.addEventListener('click', function () { setNav(false); });

  /* ---------- Global keyboard shortcuts (Escape, Ctrl+K, /) ---------- */
  var searchInput = document.querySelector('[data-global-search]');
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      setNav(false);
      closeConfirmModal(false);
      document.querySelectorAll('details.profile-menu[open]').forEach(function (d) { d.open = false; });
    }
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && searchInput) {
      e.preventDefault();
      searchInput.focus();
      searchInput.select();
    } else if (e.key === '/' && searchInput && !/INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '')) {
      e.preventDefault();
      searchInput.focus();
    }
  });

  document.addEventListener('click', function (e) {
    document.querySelectorAll('details.profile-menu[open]').forEach(function (d) {
      if (!d.contains(e.target)) d.open = false;
    });
  });

  /* ---------- Button ripple micro-interaction ---------- */
  if (!reduce) {
    document.addEventListener('pointerdown', function (e) {
      var btn = e.target.closest('.ripple');
      if (!btn || btn.disabled) return;
      var r = btn.getBoundingClientRect();
      var wave = document.createElement('span');
      var size = Math.max(r.width, r.height) * 1.4;
      wave.className = 'ripple-wave';
      wave.style.width = wave.style.height = size + 'px';
      wave.style.left = (e.clientX - r.left - size / 2) + 'px';
      wave.style.top = (e.clientY - r.top - size / 2) + 'px';
      btn.appendChild(wave);
      setTimeout(function () { wave.remove(); }, 650);
    });
  }

  /* ---------- Toasts ---------- */
  document.querySelectorAll('.toast').forEach(function (t, i) {
    var life = 5200 + i * 400;
    var prog = t.querySelector('.toast-progress');
    if (prog && !reduce) {
      prog.style.transition = 'transform ' + life + 'ms linear';
      requestAnimationFrame(function () { prog.style.transform = 'scaleX(0)'; });
    }
    var close = function () {
      t.classList.add('is-leaving');
      setTimeout(function () { t.remove(); }, 320);
    };
    var btn = t.querySelector('.toast-close');
    if (btn) btn.addEventListener('click', close);
    setTimeout(close, life);
  });

  /* ---------- Scroll reveals ---------- */
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    reveals.forEach(function (el, idx) {
      el.style.transitionDelay = Math.min(idx % 5, 4) * 0.055 + 's';
      io.observe(el);
    });
  } else {
    reveals.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ---------- Staggered table & list entrance ---------- */
  if (!reduce) {
    document.querySelectorAll('table.data tbody tr, .notif-list .notif').forEach(function (row, idx) {
      row.style.setProperty('--row-delay', Math.min(idx, 12) * 38 + 'ms');
      row.classList.add('row-enter');
    });
  }

  /* ---------- Animated counters (pure rAF fallback works offline!) ---------- */
  function animateCounter(el) {
    var target = parseFloat(el.getAttribute('data-count')) || 0;
    var decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
    var prefix = el.getAttribute('data-prefix') || '';
    var suffix = el.getAttribute('data-suffix') || '';
    var format = function (v) {
      return prefix + v.toLocaleString(undefined, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
      }) + suffix;
    };
    if (reduce) { el.textContent = format(target); return; }

    var start = null;
    var duration = 1200;
    function step(ts) {
      if (!start) start = ts;
      var t = Math.min(1, (ts - start) / duration);
      var eased = 1 - Math.pow(1 - t, 3);
      el.textContent = format(target * eased);
      if (t < 1) requestAnimationFrame(step);
    }
    el.textContent = format(0);
    requestAnimationFrame(step);
  }
  document.querySelectorAll('[data-count]').forEach(animateCounter);

  /* ---------- Progress bars ---------- */
  document.querySelectorAll('[data-progress]').forEach(function (el) {
    var value = Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-progress')) || 0));
    el.style.width = '0%';
    requestAnimationFrame(function () {
      requestAnimationFrame(function () { el.style.width = value + '%'; });
    });
  });

  /* ---------- Range output for sliders ---------- */
  document.querySelectorAll('input[data-range-output]').forEach(function (range) {
    var out = document.getElementById(range.getAttribute('data-range-output'));
    if (!out) return;
    var sync = function () { out.textContent = range.value + '%'; };
    range.addEventListener('input', sync);
    sync();
  });

  /* ---------- Live password strength meter ---------- */
  document.querySelectorAll('[data-strength-input]').forEach(function (input) {
    var meter = document.getElementById(input.getAttribute('data-strength-input'));
    if (!meter) return;
    var bar = meter.querySelector('.pw-meter-bar span');
    var label = meter.querySelector('.pw-meter-label');
    var rules = {
      len: function (v) { return v.length >= 8; },
      letter: function (v) { return /[A-Za-z]/.test(v); },
      num: function (v) { return /\d/.test(v); },
      sym: function (v) { return /[^A-Za-z0-9]/.test(v); }
    };

    function update() {
      var v = input.value;
      var score = 0;
      Object.keys(rules).forEach(function (key) {
        var pass = rules[key](v);
        if (pass) score++;
        var li = meter.querySelector('[data-rule="' + key + '"]');
        if (li) {
          li.classList.toggle('is-pass', pass);
          var ic = li.querySelector('i');
          if (ic) ic.className = pass ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-dot';
        }
      });
      if (v.length >= 12) score = Math.min(5, score + 1);

      var pct = v.length === 0 ? 0 : Math.max(18, (score / 5) * 100);
      var states = ['Password strength', 'Weak', 'Fair', 'Good', 'Strong', 'Excellent'];
      var colors = ['transparent', '#fb7185', '#f97316', '#fbbf24', '#34d399', '#22d3ee'];
      var idx = v.length === 0 ? 0 : Math.min(5, Math.max(1, score));

      if (bar) {
        bar.style.width = pct + '%';
        bar.style.background = colors[idx];
      }
      if (label) {
        label.textContent = states[idx];
        label.style.color = idx === 0 ? '' : colors[idx];
      }
    }

    input.addEventListener('input', update);
    update();
  });

  /* ---------- Password visibility toggles (supports multiple fields) ---------- */
  document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-pw-toggle');
      var input = targetId ? document.getElementById(targetId) : btn.parentElement.querySelector('input');
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', String(show));
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      btn.innerHTML = show
        ? '<i class="fa-regular fa-eye-slash" aria-hidden="true"></i>'
        : '<i class="fa-regular fa-eye" aria-hidden="true"></i>';
    });
  });

  /* ---------- Custom animated confirmation modal ---------- */
  var modal = document.getElementById('confirmModal');
  var modalDesc = document.getElementById('confirmDesc');
  var modalOk = modal ? modal.querySelector('[data-confirm-ok]') : null;
  var modalCancel = modal ? modal.querySelector('[data-confirm-cancel]') : null;
  var pendingForm = null;
  var pendingSubmitter = null;

  function openConfirmModal(message, form, submitter) {
    if (!modal || !modalDesc) {
      if (window.confirm(message)) form.submit();
      return;
    }
    pendingForm = form;
    pendingSubmitter = submitter || null;
    modalDesc.textContent = message;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    if (modalOk) modalOk.focus();
  }

  function closeConfirmModal(confirmed) {
    if (!modal || !modal.classList.contains('is-open')) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    var form = pendingForm;
    var submitter = pendingSubmitter;
    pendingForm = null;
    pendingSubmitter = null;
    if (confirmed && form) {
      form.dataset.confirmed = '1';
      if (submitter && submitter.name) {
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = submitter.name;
        hidden.value = submitter.value;
        form.appendChild(hidden);
      }
      form.submit();
    }
  }

  if (modalOk) modalOk.addEventListener('click', function () { closeConfirmModal(true); });
  if (modalCancel) modalCancel.addEventListener('click', function () { closeConfirmModal(false); });
  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeConfirmModal(false);
    });
  }

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === '1') return;
      e.preventDefault();
      openConfirmModal(form.getAttribute('data-confirm') || 'Are you sure?', form, e.submitter);
    });
  });

  /* ---------- Cursor glow & subtle 3D tilt on cards ---------- */
  if (canFinePoint && !reduce) {
    document.querySelectorAll('.card').forEach(function (card) {
      card.addEventListener('pointermove', function (e) {
        var r = card.getBoundingClientRect();
        var px = (e.clientX - r.left) / r.width;
        var py = (e.clientY - r.top) / r.height;
        card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        card.style.setProperty('--my', (e.clientY - r.top) + 'px');
        if (card.classList.contains('tilt-card')) {
          var rx = (0.5 - py) * 5.5;
          var ry = (px - 0.5) * 6.5;
          card.style.transform = 'perspective(900px) rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg) translateY(-3px)';
        }
      });
      card.addEventListener('pointerleave', function () {
        if (card.classList.contains('tilt-card')) {
          card.style.transform = '';
        }
      });
    });
  }

  /* ---------- Skeleton removal once loaded ---------- */
  window.addEventListener('load', function () {
    document.querySelectorAll('.skeleton').forEach(function (el) {
      el.classList.add('is-ready');
    });
  });
})();
