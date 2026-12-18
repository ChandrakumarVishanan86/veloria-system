/* Auth pages: validation, shake feedback, quick-fill demo chips, crystal tilt & entrance motion. */
(function () {
  'use strict';

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var canFinePoint = window.matchMedia('(pointer: fine)').matches;
  var hasGSAP = typeof window.gsap !== 'undefined';
  var card = document.querySelector('[data-auth-card]');
  var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  function shake(el) {
    if (!el || reduce) return;
    el.classList.remove('is-shaking');
    void el.offsetWidth;
    el.classList.add('is-shaking');
    setTimeout(function () { el.classList.remove('is-shaking'); }, 580);
  }

  function setMessage(form, name, text) {
    var input = form.elements[name];
    if (!input) return true;
    var field = input.closest('[data-field]');
    var msg = form.querySelector('[data-msg-for="' + name + '"]');
    if (msg) msg.textContent = text;
    if (field) field.classList.toggle('has-error', text !== '');
    input.classList.toggle('is-invalid', text !== '');
    input.setAttribute('aria-invalid', String(text !== ''));
    return text === '';
  }

  /* ---------- Login & Admin Login ---------- */
  var loginForm = document.querySelector('[data-login-form]');
  if (loginForm) {
    var email = loginForm.elements.email;
    var password = loginForm.elements.password;

    var checkLoginEmail = function () {
      var v = email.value.trim();
      if (v === '') return setMessage(loginForm, 'email', 'Email is required.');
      if (!emailPattern.test(v)) return setMessage(loginForm, 'email', 'Enter a valid email address.');
      return setMessage(loginForm, 'email', '');
    };
    var checkLoginPass = function () {
      return setMessage(loginForm, 'password', password.value === '' ? 'Password is required.' : '');
    };

    email.addEventListener('blur', checkLoginEmail);
    password.addEventListener('blur', checkLoginPass);
    email.addEventListener('input', function () {
      if (email.closest('[data-field]').classList.contains('has-error')) checkLoginEmail();
    });
    password.addEventListener('input', function () {
      if (password.closest('[data-field]').classList.contains('has-error')) checkLoginPass();
    });

    loginForm.addEventListener('submit', function (e) {
      var eOk = checkLoginEmail();
      var pOk = checkLoginPass();
      if (!eOk || !pOk) {
        e.preventDefault();
        shake(card);
        (eOk ? password : email).focus();
        return;
      }
      var submit = loginForm.querySelector('[data-submit]');
      if (submit) {
        submit.classList.add('is-loading');
        submit.disabled = true;
      }
    });

    /* Demo credential quick-fill buttons */
    document.querySelectorAll('[data-fill-email]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        email.value = btn.getAttribute('data-fill-email') || '';
        password.value = btn.getAttribute('data-fill-pass') || '';
        checkLoginEmail();
        checkLoginPass();
        [email, password].forEach(function (inp) {
          inp.classList.remove('field-pulse');
          void inp.offsetWidth;
          inp.classList.add('field-pulse');
        });
        var submit = loginForm.querySelector('[data-submit]');
        if (submit) submit.focus();
      });
    });

    if (card && card.getAttribute('data-error') === '1') {
      shake(card);
      password.value = '';
      password.focus();
    }
  }

  /* ---------- Registration ---------- */
  var regForm = document.querySelector('[data-register-form]');
  if (regForm) {
    var rName = regForm.elements.name;
    var rEmail = regForm.elements.email;
    var rPass = regForm.elements.password;
    var rConfirm = regForm.elements.confirm_password;

    var vName = function () {
      var v = rName.value.trim();
      if (v.length < 2) return setMessage(regForm, 'name', 'Enter your full name (at least 2 characters).');
      return setMessage(regForm, 'name', '');
    };
    var vEmail = function () {
      var v = rEmail.value.trim();
      if (v === '') return setMessage(regForm, 'email', 'Email is required.');
      if (!emailPattern.test(v)) return setMessage(regForm, 'email', 'Enter a valid email address.');
      return setMessage(regForm, 'email', '');
    };
    var vPass = function () {
      var v = rPass.value;
      if (v.length < 8) return setMessage(regForm, 'password', 'Use at least 8 characters.');
      if (!/[A-Za-z]/.test(v) || !/\d/.test(v)) return setMessage(regForm, 'password', 'Include at least one letter and one number.');
      return setMessage(regForm, 'password', '');
    };
    var vConfirm = function () {
      if (rConfirm.value === '') return setMessage(regForm, 'confirm_password', 'Please confirm your password.');
      if (rConfirm.value !== rPass.value) return setMessage(regForm, 'confirm_password', 'Passwords do not match.');
      return setMessage(regForm, 'confirm_password', '');
    };

    rName.addEventListener('blur', vName);
    rEmail.addEventListener('blur', vEmail);
    rPass.addEventListener('blur', vPass);
    rConfirm.addEventListener('blur', vConfirm);
    rConfirm.addEventListener('input', function () {
      if (rConfirm.value !== '') vConfirm();
    });

    regForm.addEventListener('submit', function (e) {
      var ok1 = vName();
      var ok2 = vEmail();
      var ok3 = vPass();
      var ok4 = vConfirm();
      if (!ok1 || !ok2 || !ok3 || !ok4) {
        e.preventDefault();
        shake(card);
        (!ok1 ? rName : !ok2 ? rEmail : !ok3 ? rPass : rConfirm).focus();
        return;
      }
      var submit = regForm.querySelector('[data-submit]');
      if (submit) {
        submit.classList.add('is-loading');
        submit.disabled = true;
      }
    });

    if (card && card.getAttribute('data-error') === '1') {
      shake(card);
    }
  }

  /* ---------- 3D parallax crystal tilt ---------- */
  var stage = document.querySelector('.visual-stage');
  if (stage && canFinePoint && !reduce) {
    stage.addEventListener('pointermove', function (e) {
      var r = stage.getBoundingClientRect();
      var px = (e.clientX - r.left) / r.width - 0.5;
      var py = (e.clientY - r.top) / r.height - 0.5;
      var wrap = stage.querySelector('.crystal-wrap');
      if (wrap) {
        wrap.style.setProperty('--rx', (px * 18).toFixed(2) + 'deg');
        wrap.style.setProperty('--ry', (-py * 14).toFixed(2) + 'deg');
      }
    });
    stage.addEventListener('pointerleave', function () {
      var wrap = stage.querySelector('.crystal-wrap');
      if (wrap) {
        wrap.style.setProperty('--rx', '0deg');
        wrap.style.setProperty('--ry', '0deg');
      }
    });
  }

  /* ---------- Entrance choreography (CSS fallback built in!) ---------- */
  if (!reduce) {
    if (hasGSAP) {
      var tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
      tl.from('.auth-visual .crystal', { opacity: 0, scale: 0.72, rotate: -8, duration: 1.0 })
        .from('.float-chip', { y: 22, opacity: 0, stagger: 0.12, duration: 0.65 }, '-=0.65')
        .from('.auth-copy > *', { y: 18, opacity: 0, stagger: 0.08, duration: 0.6 }, '-=0.45')
        .from(card, { y: 30, opacity: 0, duration: 0.75 }, '-=0.8')
        .from('.auth-head > *, .auth-form > *', { y: 12, opacity: 0, stagger: 0.045, duration: 0.45, clearProps: 'transform,opacity' }, '-=0.45');
    } else if (card) {
      card.classList.add('auth-enter');
    }
  }
})();
