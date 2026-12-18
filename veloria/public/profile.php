<?php
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$errors = [];
$name = $user['name'];
$jobTitle = $user['job_title'] ?? '';
$phone = $user['phone'] ?? '';

if (is_post()) {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'profile') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $jobTitle = trim((string) ($_POST['job_title'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = 'Name is required (2 to 120 characters).';
        } elseif (mb_strlen($jobTitle) > 120) {
            $errors['job_title'] = 'Job title must be 120 characters or fewer.';
        } elseif (mb_strlen($phone) > 40) {
            $errors['phone'] = 'Phone number must be 40 characters or fewer.';
        } else {
            update_profile((int) $user['id'], $name, $jobTitle, $phone);
            log_activity((int) $user['id'], 'Updated profile', 'Personal details');
            flash('success', 'Profile updated.');
            redirect('profile.php');
        }
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $row = fetch_one('SELECT password_hash FROM users WHERE id = ?', [(int) $user['id']]);

        if ($row === null || !password_verify($current, $row['password_hash'])) {
            $errors['current_password'] = 'Your current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors['new_password'] = 'Use at least 8 characters.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'Choose a password you have not used just now.';
        } elseif (!hash_equals($new, $confirm)) {
            $errors['confirm_password'] = 'The passwords do not match.';
        } else {
            change_password((int) $user['id'], $new);
            session_regenerate_id(true);
            log_activity((int) $user['id'], 'Changed password', 'Other devices signed out');
            flash('success', 'Password updated. Other remembered devices have been signed out.');
            redirect('profile.php');
        }
    } elseif ($action === 'revoke_sessions') {
        revoke_user_tokens((int) $user['id']);
        clear_remember_cookie();
        log_activity((int) $user['id'], 'Revoked sessions', 'Cleared remember-me tokens');
        flash('success', 'All remembered devices have been signed out.');
        redirect('profile.php');
    }
}

$me = find_user((int) $user['id']) ?? $user;
$member = date('d M Y', strtotime($me['created_at']));
$lastLogin = $me['last_login_at'] ? time_ago($me['last_login_at']) : 'First sign-in';
$sessions = count_active_sessions((int) $user['id']);
$myStats = user_project_stats((int) $user['id']);
$err = fn(string $key) => isset($errors[$key]) ? '<p class="err" role="alert">' . e($errors[$key]) . '</p>' : '';

render_head('Profile');
render_shell_start($user, 'profile');

page_head('Account', 'Profile and security', 'Manage your personal details, password strength and active sessions.');
?>

<section class="profile-grid">
  <div class="stack">
    <article class="card glass reveal">
      <h2>Personal details</h2>
      <form method="post" action="<?= e(url('profile.php')) ?>" class="form-grid" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <div class="form-field full">
          <label for="p-name">Display name *</label>
          <input id="p-name" name="name" class="input<?= isset($errors['name']) ? ' is-invalid' : '' ?>" type="text" maxlength="120" required value="<?= e($name) ?>">
          <?= $err('name') ?>
        </div>
        <div class="form-field">
          <label for="p-job">Job title</label>
          <input id="p-job" name="job_title" class="input<?= isset($errors['job_title']) ? ' is-invalid' : '' ?>" type="text" maxlength="120" value="<?= e($jobTitle) ?>" placeholder="e.g. Product Designer">
          <?= $err('job_title') ?>
        </div>
        <div class="form-field">
          <label for="p-phone">Phone</label>
          <input id="p-phone" name="phone" class="input<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" type="text" maxlength="40" value="<?= e($phone) ?>" placeholder="+94 77 000 0000">
          <?= $err('phone') ?>
        </div>
        <div class="form-field full">
          <label for="p-email">Email (read-only)</label>
          <input id="p-email" class="input" type="email" value="<?= e($me['email']) ?>" disabled>
        </div>
        <div class="form-actions full">
          <button type="submit" class="btn btn-primary ripple"><i class="fa-solid fa-check" aria-hidden="true"></i> Save profile</button>
        </div>
      </form>
    </article>

    <article class="card glass reveal">
      <h2>Change password</h2>
      <form method="post" action="<?= e(url('profile.php')) ?>" class="form-grid one-col" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="form-field">
          <label for="p-current">Current password</label>
          <input id="p-current" name="current_password" class="input<?= isset($errors['current_password']) ? ' is-invalid' : '' ?>" type="password" autocomplete="current-password" required>
          <?= $err('current_password') ?>
        </div>
        <div class="form-field">
          <label for="p-new">New password</label>
          <input id="p-new" name="new_password" class="input<?= isset($errors['new_password']) ? ' is-invalid' : '' ?>" type="password" autocomplete="new-password" minlength="8" required data-strength-input="profileStrength">
          <div class="pw-meter" id="profileStrength" aria-live="polite">
            <div class="pw-meter-bar"><span></span></div>
            <div class="pw-meter-meta"><small class="pw-meter-label">Password strength</small></div>
          </div>
          <?= $err('new_password') ?>
        </div>
        <div class="form-field">
          <label for="p-confirm">Confirm new password</label>
          <input id="p-confirm" name="confirm_password" class="input<?= isset($errors['confirm_password']) ? ' is-invalid' : '' ?>" type="password" autocomplete="new-password" minlength="8" required>
          <?= $err('confirm_password') ?>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary ripple"><i class="fa-solid fa-key" aria-hidden="true"></i> Update password</button>
        </div>
      </form>
    </article>
  </div>

  <aside class="stack">
    <article class="card glass reveal account-card">
      <div class="avatar avatar-lg<?= $me['role'] === 'admin' ? ' avatar-admin' : '' ?>"><?= e(initials($me['name'])) ?></div>
      <h2><?= e($me['name']) ?></h2>
      <p class="muted"><?= e($me['email']) ?></p>
      <div class="profile-role-wrap"><?= role_badge($me['role']) ?> <?= user_status_pill($me['status']) ?></div>
      <ul class="meta-list">
        <li><span>Title</span><strong><?= e($me['job_title'] !== '' ? $me['job_title'] : '—') ?></strong></li>
        <li><span>My projects</span><strong><?= $myStats['total'] ?> (<?= $myStats['completed'] ?> done)</strong></li>
        <li><span>Avg progress</span><strong><?= $myStats['avg_progress'] ?>%</strong></li>
        <li><span>Member since</span><strong><?= e($member) ?></strong></li>
        <li><span>Last sign-in</span><strong><?= e($lastLogin) ?></strong></li>
      </ul>
      <form method="post" action="<?= e(url('logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost btn-block"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Sign out</button>
      </form>
    </article>

    <article class="card glass reveal">
      <h2>Active sessions</h2>
      <p class="muted">Remember-me tokens allow quick sign-in on trusted browsers.</p>
      <p class="session-count"><strong><?= $sessions ?></strong> remembered <?= $sessions === 1 ? 'device' : 'devices' ?></p>
      <?php if ($sessions > 0): ?>
        <form method="post" action="<?= e(url('profile.php')) ?>" data-confirm="Sign out all remembered devices?">
          <?= csrf_field() ?>
          <button type="submit" name="action" value="revoke_sessions" class="btn btn-danger btn-sm btn-block">
            <i class="fa-solid fa-power-off" aria-hidden="true"></i> Sign out all devices
          </button>
        </form>
      <?php endif; ?>
    </article>
  </aside>
</section>
<?php render_shell_end(); ?>
