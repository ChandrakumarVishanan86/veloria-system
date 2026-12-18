<?php
require __DIR__ . '/../app/bootstrap.php';

$sent = false;
$error = null;
$email = '';

if (is_post()) {
    require_post_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } else {
        // Throttle reset requests per session.
        $last = (int) ($_SESSION['last_reset_req'] ?? 0);
        if (time() - $last < 60) {
            $error = 'Please wait a minute before sending another request.';
        } else {
            $_SESSION['last_reset_req'] = time();
            $found = fetch_one('SELECT id, name, email FROM users WHERE email = ? LIMIT 1', [mb_strtolower($email)]);
            if ($found !== null) {
                notify_admins(
                    'Password reset requested',
                    $found['name'] . ' (' . $found['email'] . ') requested a password reset. Update it from Users Management.',
                    'warning'
                );
                log_activity((int) $found['id'], 'Password reset requested', 'Sent to administrators');
            }
            $sent = true;
        }
    }
}

render_head('Reset Password');
?>
<body class="auth-body">
<canvas class="fx-canvas" id="fxCanvas" aria-hidden="true"></canvas>
<div class="bg-orbs" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span></div>

<button type="button" class="icon-btn auth-theme-btn" data-theme-toggle aria-label="Switch theme">
  <i class="fa-solid fa-moon" aria-hidden="true"></i><i class="fa-solid fa-sun" aria-hidden="true"></i>
</button>

<main class="auth-single">
  <section class="auth-panel glass" data-auth-card>
    <div class="auth-head">
      <a class="brand" href="<?= e(url('login.php')) ?>">
        <?= logo_svg('vlg-reset') ?>
        <span><?= e(config('app_name')) ?></span>
      </a>
      <h1>Reset your password</h1>
      <p class="muted">Enter your account email and we will alert a workspace administrator to reset it.</p>
    </div>

    <?php if ($sent): ?>
      <div class="form-alert form-alert-success" role="status">
        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        <span>If an account matches that email, an administrator has received your reset request and can set a new password in Users Management.</span>
      </div>
      <a class="btn btn-primary btn-block" href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Sign in</a>
    <?php else: ?>
      <?php if ($error): ?>
        <div class="form-alert form-alert-error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span><?= e($error) ?></span></div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('forgot-password.php')) ?>" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <div class="field">
          <label for="fp-email">Account email</label>
          <div class="input-wrap">
            <i class="fa-regular fa-envelope" aria-hidden="true"></i>
            <input id="fp-email" name="email" type="email" class="input" required inputmode="email"
                   value="<?= e($email) ?>" placeholder="you@veloria.local">
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-submit ripple">
          <span class="btn-label">Request password reset</span>
          <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
        </button>
      </form>
      <p class="auth-alt muted"><a class="strong-link" href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to User Sign In</a></p>
    <?php endif; ?>
  </section>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/login.js')) ?>" defer></script>
</body>
</html>
