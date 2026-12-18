<?php
require __DIR__ . '/../app/bootstrap.php';

$existing = current_user();
if ($existing !== null && is_admin($existing)) {
    redirect('admin.php');
}

$error = null;
$email = '';
$remember = false;

if (is_post()) {
    require_post_csrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid administrator email and password.';
    } else {
        $error = attempt_login($email, $password, $remember, 'admin');
        if ($error === null) {
            flash('success', 'Administrator session started. Welcome to Control Center.');
            redirect('admin.php');
        }
    }
}

$showDemo = (bool) config('demo_hints', true);
render_head('Admin Portal Sign In');
?>
<body class="auth-body auth-admin">
<canvas class="fx-canvas" id="fxCanvas" aria-hidden="true"></canvas>
<div class="bg-orbs" aria-hidden="true"><span class="orb orb-1 orb-admin-1"></span><span class="orb orb-2 orb-admin-2"></span><span class="orb orb-3"></span></div>

<button type="button" class="icon-btn auth-theme-btn" data-theme-toggle aria-label="Switch theme">
  <i class="fa-solid fa-moon" aria-hidden="true"></i><i class="fa-solid fa-sun" aria-hidden="true"></i>
</button>

<main class="auth-wrap">
  <?php render_auth_visual('admin'); ?>

  <section class="auth-panel glass auth-panel-admin" data-auth-card data-error="<?= $error ? '1' : '0' ?>">
    <div class="auth-head">
      <a class="brand" href="<?= e(url('admin-login.php')) ?>">
        <?= logo_svg('vlg-admin') ?>
        <span><?= e(config('app_name')) ?></span>
        <span class="role-badge role-admin"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Admin</span>
      </a>
      <?php render_auth_switcher('admin'); ?>
      <h1>Administrator sign in</h1>
      <p class="muted">Restricted portal for workspace administrators only.</p>
    </div>

    <?php if ($existing !== null && !is_admin($existing)): ?>
      <div class="form-alert form-alert-error" role="alert">
        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
        <span>You are currently signed in as a member (<?= e($existing['email']) ?>). Sign in with an admin account to switch.</span>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="form-alert form-alert-error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('admin-login.php')) ?>" class="auth-form" novalidate data-login-form>
      <?= csrf_field() ?>

      <div class="field" data-field>
        <label for="email">Admin email address</label>
        <div class="input-wrap">
          <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
          <input id="email" name="email" type="email" class="input" autocomplete="username" required
                 inputmode="email" value="<?= e($email) ?>" placeholder="admin@veloria.local"
                 aria-describedby="email-msg">
        </div>
        <p class="field-msg" id="email-msg" data-msg-for="email" aria-live="polite"></p>
      </div>

      <div class="field" data-field>
        <label for="password">Admin password</label>
        <div class="input-wrap">
          <i class="fa-solid fa-key" aria-hidden="true"></i>
          <input id="password" name="password" type="password" class="input" autocomplete="current-password" required
                 placeholder="Enter admin password" aria-describedby="password-msg">
          <button type="button" class="pw-toggle" data-pw-toggle="password" aria-pressed="false" aria-label="Show password">
            <i class="fa-regular fa-eye" aria-hidden="true"></i>
          </button>
        </div>
        <p class="field-msg" id="password-msg" data-msg-for="password" aria-live="polite"></p>
      </div>

      <div class="auth-row">
        <label class="check">
          <input type="checkbox" name="remember" value="1"<?= $remember ? ' checked' : '' ?>>
          <span class="check-ui" aria-hidden="true"></span>
          <span>Keep admin session active</span>
        </label>
      </div>

      <button type="submit" class="btn btn-admin btn-block btn-submit ripple" data-submit>
        <span class="btn-label">Sign in to Admin Panel</span>
        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
        <span class="btn-spinner" aria-hidden="true"></span>
      </button>
    </form>

    <?php if ($showDemo): ?>
      <details class="demo-box demo-box-admin">
        <summary><i class="fa-solid fa-key" aria-hidden="true"></i> Demo Admin Account (local)</summary>
        <div class="demo-list">
          <button type="button" class="demo-chip" data-fill-email="admin@veloria.local" data-fill-pass="Admin@1234">
            <span><strong>Veloria Admin</strong><small>admin@veloria.local · Admin@1234</small></span>
            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
          </button>
        </div>
        <p class="demo-note">Change this password immediately after setup or disable <code>demo_hints</code>.</p>
      </details>
    <?php endif; ?>

    <p class="auth-foot muted">
      <i class="fa-regular fa-user" aria-hidden="true"></i>
      Standard member? <a class="strong-link" href="<?= e(url('login.php')) ?>">Go to User Sign In</a>
    </p>
  </section>
</main>

<?php render_toasts(); ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/login.js')) ?>" defer></script>
</body>
</html>
