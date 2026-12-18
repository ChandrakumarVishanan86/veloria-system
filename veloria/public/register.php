<?php
require __DIR__ . '/../app/bootstrap.php';

if (!config('allow_registration', true)) {
    render_error_page('Registration disabled', 'Self-service registration is currently turned off. Contact an administrator.', 403);
    exit;
}

$existing = current_user();
if ($existing !== null) {
    redirect(is_admin($existing) ? 'admin.php' : 'dashboard.php');
}

$errors = [];
$values = [
    'name'      => '',
    'job_title' => '',
    'email'     => '',
];

if (is_post()) {
    require_post_csrf();

    $values['name'] = trim((string) ($_POST['name'] ?? ''));
    $values['job_title'] = trim((string) ($_POST['job_title'] ?? ''));
    $values['email'] = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    [$userId, $errors] = register_user($values['name'], $values['email'], $password, $confirm, $values['job_title']);
    if ($userId !== null) {
        $first = explode(' ', $values['name'])[0];
        flash('success', 'Account created! Welcome to Veloria, ' . $first . '.');
        redirect('dashboard.php');
    }
}

$errText = fn(string $key) => isset($errors[$key]) ? e($errors[$key]) : '';
$fieldErr = fn(string $key) => isset($errors[$key]) ? ' has-error' : '';
$inputErr = fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';

render_head('Create Account');
?>
<body class="auth-body">
<canvas class="fx-canvas" id="fxCanvas" aria-hidden="true"></canvas>
<div class="bg-orbs" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span><span class="orb orb-3"></span></div>

<button type="button" class="icon-btn auth-theme-btn" data-theme-toggle aria-label="Switch theme">
  <i class="fa-solid fa-moon" aria-hidden="true"></i><i class="fa-solid fa-sun" aria-hidden="true"></i>
</button>

<main class="auth-wrap">
  <?php render_auth_visual('register'); ?>

  <section class="auth-panel glass" data-auth-card data-error="<?= $errors ? '1' : '0' ?>">
    <div class="auth-head">
      <a class="brand" href="<?= e(url('login.php')) ?>">
        <?= logo_svg('vlg-reg') ?>
        <span><?= e(config('app_name')) ?></span>
      </a>
      <?php render_auth_switcher('register'); ?>
      <h1>Create account</h1>
      <p class="muted">Join the workspace as a member in less than a minute.</p>
    </div>

    <?php if ($errors): ?>
      <div class="form-alert form-alert-error" role="alert">
        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
        <span>Please check the highlighted fields below.</span>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('register.php')) ?>" class="auth-form" novalidate data-register-form>
      <?= csrf_field() ?>

      <div class="field<?= $fieldErr('name') ?>" data-field>
        <label for="r-name">Full name *</label>
        <div class="input-wrap">
          <i class="fa-regular fa-user" aria-hidden="true"></i>
          <input id="r-name" name="name" type="text" class="input<?= $inputErr('name') ?>" required maxlength="120"
                 autocomplete="name" value="<?= e($values['name']) ?>" placeholder="e.g. Priya Kumar"
                 aria-describedby="r-name-msg">
        </div>
        <p class="field-msg" id="r-name-msg" data-msg-for="name" aria-live="polite"><?= $errText('name') ?></p>
      </div>

      <div class="field<?= $fieldErr('job_title') ?>" data-field>
        <label for="r-job">Role / Job title <span class="opt-tag">Optional</span></label>
        <div class="input-wrap">
          <i class="fa-solid fa-briefcase" aria-hidden="true"></i>
          <input id="r-job" name="job_title" type="text" class="input<?= $inputErr('job_title') ?>" maxlength="120"
                 value="<?= e($values['job_title']) ?>" placeholder="e.g. UI Designer, Developer">
        </div>
        <p class="field-msg" data-msg-for="job_title" aria-live="polite"><?= $errText('job_title') ?></p>
      </div>

      <div class="field<?= $fieldErr('email') ?>" data-field>
        <label for="r-email">Email address *</label>
        <div class="input-wrap">
          <i class="fa-regular fa-envelope" aria-hidden="true"></i>
          <input id="r-email" name="email" type="email" class="input<?= $inputErr('email') ?>" required maxlength="190"
                 autocomplete="email" inputmode="email" value="<?= e($values['email']) ?>" placeholder="you@company.com"
                 aria-describedby="r-email-msg">
        </div>
        <p class="field-msg" id="r-email-msg" data-msg-for="email" aria-live="polite"><?= $errText('email') ?></p>
      </div>

      <div class="field<?= $fieldErr('password') ?>" data-field>
        <label for="r-password">Password *</label>
        <div class="input-wrap">
          <i class="fa-solid fa-lock" aria-hidden="true"></i>
          <input id="r-password" name="password" type="password" class="input<?= $inputErr('password') ?>" required minlength="8"
                 autocomplete="new-password" placeholder="Min 8 chars with letter &amp; number"
                 data-strength-input="regStrength" aria-describedby="r-password-msg">
          <button type="button" class="pw-toggle" data-pw-toggle="r-password" aria-pressed="false" aria-label="Show password">
            <i class="fa-regular fa-eye" aria-hidden="true"></i>
          </button>
        </div>
        <div class="pw-meter" id="regStrength" aria-live="polite">
          <div class="pw-meter-bar"><span></span></div>
          <div class="pw-meter-meta">
            <small class="pw-meter-label">Password strength</small>
            <ul class="pw-rules">
              <li data-rule="len"><i class="fa-solid fa-circle-dot"></i> 8+ chars</li>
              <li data-rule="letter"><i class="fa-solid fa-circle-dot"></i> Letter</li>
              <li data-rule="num"><i class="fa-solid fa-circle-dot"></i> Number</li>
              <li data-rule="sym"><i class="fa-solid fa-circle-dot"></i> Symbol</li>
            </ul>
          </div>
        </div>
        <p class="field-msg" id="r-password-msg" data-msg-for="password" aria-live="polite"><?= $errText('password') ?></p>
      </div>

      <div class="field<?= $fieldErr('confirm_password') ?>" data-field>
        <label for="r-confirm">Confirm password *</label>
        <div class="input-wrap">
          <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
          <input id="r-confirm" name="confirm_password" type="password" class="input<?= $inputErr('confirm_password') ?>" required minlength="8"
                 autocomplete="new-password" placeholder="Re-enter your password"
                 aria-describedby="r-confirm-msg">
          <button type="button" class="pw-toggle" data-pw-toggle="r-confirm" aria-pressed="false" aria-label="Show confirm password">
            <i class="fa-regular fa-eye" aria-hidden="true"></i>
          </button>
        </div>
        <p class="field-msg" id="r-confirm-msg" data-msg-for="confirm_password" aria-live="polite"><?= $errText('confirm_password') ?></p>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-submit ripple" data-submit>
        <span class="btn-label">Create my account</span>
        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        <span class="btn-spinner" aria-hidden="true"></span>
      </button>
    </form>

    <p class="auth-alt muted">Already have an account? <a class="strong-link grad-link" href="<?= e(url('login.php')) ?>">Sign in</a></p>
  </section>
</main>

<?php render_toasts(); ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/login.js')) ?>" defer></script>
</body>
</html>
