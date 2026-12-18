<?php
require __DIR__ . '/../app/bootstrap.php';

$existing = current_user();
if ($existing !== null) {
    redirect(is_admin($existing) ? 'admin.php' : 'dashboard.php');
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
        $error = 'Enter a valid email address and password.';
    } else {
        $error = attempt_login($email, $password, $remember, 'member');
        if ($error === null) {
            $u = current_user();
            $firstName = explode(' ', trim($u['name'] ?? 'there'))[0];
            flash('success', 'Welcome back, ' . $firstName . '. Here is your workspace.');
            redirect('dashboard.php');
        }
    }
}

$signedOut = isset($_GET['bye']);
$showDemo = (bool) config('demo_hints', true);
render_head('User Sign In');
?>
<body class="auth-body">
<canvas class="fx-canvas" id="fxCanvas" aria-hidden="true"></canvas>
<div class="bg-orbs" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span><span class="orb orb-3"></span></div>

<button type="button" class="icon-btn auth-theme-btn" data-theme-toggle aria-label="Switch theme">
  <i class="fa-solid fa-moon" aria-hidden="true"></i><i class="fa-solid fa-sun" aria-hidden="true"></i>
</button>

<main class="auth-wrap">
  <?php render_auth_visual('user'); ?>

  <section class="auth-panel glass" data-auth-card data-error="<?= $error ? '1' : '0' ?>">
    <div class="auth-head">
      <a class="brand" href="<?= e(url('login.php')) ?>">
        <?= logo_svg('vlg-login') ?>
        <span><?= e(config('app_name')) ?></span>
      </a>
      <?php render_auth_switcher('user'); ?>
      <h1>Welcome back</h1>
      <p class="muted">Sign in to your member workspace.</p>
    </div>

    <?php if ($signedOut && !$error): ?>
      <div class="form-alert form-alert-success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>You have been signed out safely.</span></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="form-alert form-alert-error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>" class="auth-form" novalidate data-login-form>
      <?= csrf_field() ?>

      <div class="field" data-field>
        <label for="email">Email address</label>
        <div class="input-wrap">
          <i class="fa-regular fa-envelope" aria-hidden="true"></i>
          <input id="email" name="email" type="email" class="input" autocomplete="username" required
                 inputmode="email" value="<?= e($email) ?>" placeholder="alex@veloria.local"
                 aria-describedby="email-msg">
        </div>
        <p class="field-msg" id="email-msg" data-msg-for="email" aria-live="polite"></p>
      </div>

      <div class="field" data-field>
        <div class="label-row">
          <label for="password">Password</label>
          <a class="mini-link" href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a>
        </div>
        <div class="input-wrap">
          <i class="fa-solid fa-lock" aria-hidden="true"></i>
          <input id="password" name="password" type="password" class="input" autocomplete="current-password" required
                 placeholder="Enter your password" aria-describedby="password-msg">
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
          <span>Remember me (<?= (int) config('remember_days', 30) ?> days)</span>
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-submit ripple" data-submit>
        <span class="btn-label">Sign in as User</span>
        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        <span class="btn-spinner" aria-hidden="true"></span>
      </button>
    </form>

    <?php if (config('allow_registration', true)): ?>
      <p class="auth-alt muted">New to Veloria? <a class="strong-link grad-link" href="<?= e(url('register.php')) ?>">Create an account</a></p>
    <?php endif; ?>

    <?php if ($showDemo): ?>
      <details class="demo-box">
        <summary><i class="fa-solid fa-key" aria-hidden="true"></i> Demo Member Accounts (local)</summary>
        <div class="demo-list">
          <button type="button" class="demo-chip" data-fill-email="alex@veloria.local" data-fill-pass="User@1234">
            <span><strong>Alex Rivera</strong><small>alex@veloria.local · User@1234</small></span>
            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
          </button>
          <button type="button" class="demo-chip" data-fill-email="maya@veloria.local" data-fill-pass="User@1234">
            <span><strong>Maya Nair</strong><small>maya@veloria.local · User@1234</small></span>
            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
          </button>
        </div>
        <p class="demo-note">Set <code>demo_hints</code> to <code>false</code> in <code>app/config.php</code> before production.</p>
      </details>
    <?php endif; ?>

    <p class="auth-foot muted">
      <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
      Are you an administrator? <a class="strong-link" href="<?= e(url('admin-login.php')) ?>">Open Admin Portal</a>
    </p>
  </section>
</main>

<?php render_toasts(); ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/login.js')) ?>" defer></script>
</body>
</html>
