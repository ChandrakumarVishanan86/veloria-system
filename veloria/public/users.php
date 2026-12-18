<?php
require __DIR__ . '/../app/bootstrap.php';

$admin = require_admin();
$modalErrors = [];
$openNew = isset($_GET['new']);
$editUser = null;

if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editUser = $editId > 0 ? find_user($editId) : null;
}

if (is_post()) {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        [$newId, $errs] = create_user_by_admin($_POST);
        if ($newId !== null) {
            log_activity((int) $admin['id'], 'Created user', trim((string) ($_POST['email'] ?? '')));
            flash('success', 'New user account created.');
            redirect('users.php');
        }
        $modalErrors = $errs;
        $openNew = true;
    } elseif ($action === 'update') {
        $uid = (int) ($_POST['id'] ?? 0);
        [$ok, $errs] = update_user_by_admin($uid, $_POST, (int) $admin['id']);
        if ($ok) {
            log_activity((int) $admin['id'], 'Updated user', 'User #' . $uid);
            flash('success', 'User account updated.');
            redirect('users.php');
        }
        $modalErrors = $errs;
        $editUser = find_user($uid);
    } elseif ($action === 'toggle_status') {
        $uid = (int) ($_POST['id'] ?? 0);
        $target = $uid > 0 ? find_user($uid) : null;
        if ($target === null) {
            flash('error', 'User not found.');
        } else {
            $nextStatus = $target['status'] === 'active' ? 'suspended' : 'active';
            [$ok, $errs] = update_user_by_admin($uid, ['status' => $nextStatus], (int) $admin['id']);
            if ($ok) {
                log_activity((int) $admin['id'], $nextStatus === 'suspended' ? 'Suspended user' : 'Reactivated user', $target['email']);
                flash('success', $target['name'] . ' is now ' . $nextStatus . '.');
            } else {
                flash('error', implode(' ', $errs));
            }
        }
        redirect('users.php');
    } elseif ($action === 'delete') {
        $uid = (int) ($_POST['id'] ?? 0);
        $target = $uid > 0 ? find_user($uid) : null;
        $err = delete_user_by_admin($uid, (int) $admin['id']);
        if ($err === null) {
            log_activity((int) $admin['id'], 'Deleted user', $target['email'] ?? ('#' . $uid));
            flash('success', 'User account deleted.');
        } else {
            flash('error', $err);
        }
        redirect('users.php');
    }
}

$filters = [
    'q'      => trim((string) ($_GET['q'] ?? '')),
    'role'   => (string) ($_GET['role'] ?? ''),
    'status' => (string) ($_GET['status'] ?? ''),
    'page'   => (int) ($_GET['page'] ?? 1),
];
$stats = user_stats();
$result = list_users($filters);
$rows = $result['rows'];
$hasFilters = $filters['q'] !== '' || $filters['role'] !== '' || $filters['status'] !== '';

$pageQuery = fn(int $p) => url('users.php?' . http_build_query(array_filter([
    'q' => $filters['q'], 'role' => $filters['role'], 'status' => $filters['status'], 'page' => $p,
], fn($v) => $v !== '' && $v !== null)));

render_head('User Management');
render_shell_start($admin, 'users');

page_head(
    'Administration',
    'Users Management',
    $stats['total'] . ' total accounts · Create members, promote admins, reset passwords or suspend access.',
    '<a class="btn btn-ghost" href="' . e(url('export.php?type=users')) . '"><i class="fa-solid fa-download" aria-hidden="true"></i> Export CSV</a>'
    . '<a class="btn btn-primary ripple" href="' . e(url('users.php?new=1')) . '"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Add user</a>'
);
?>

<section class="kpi-grid" aria-label="User counts">
  <article class="card glass kpi reveal">
    <div class="kpi-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
    <p class="label">Total Accounts</p>
    <p class="value"><span data-count="<?= $stats['total'] ?>">0</span></p>
  </article>
  <article class="card glass kpi reveal">
    <div class="kpi-icon kpi-icon-amber"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></div>
    <p class="label">Administrators</p>
    <p class="value"><span data-count="<?= $stats['admins'] ?>">0</span></p>
  </article>
  <article class="card glass kpi reveal">
    <div class="kpi-icon kpi-icon-cyan"><i class="fa-solid fa-user-check" aria-hidden="true"></i></div>
    <p class="label">Active Members</p>
    <p class="value"><span data-count="<?= $stats['active_members'] ?>">0</span></p>
  </article>
  <article class="card glass kpi reveal">
    <div class="kpi-icon kpi-icon-pink"><i class="fa-solid fa-user-slash" aria-hidden="true"></i></div>
    <p class="label">Suspended</p>
    <p class="value"><span data-count="<?= $stats['suspended'] ?>">0</span></p>
  </article>
</section>

<?php if ($openNew || $editUser !== null):
  $isEdit = $editUser !== null;
  $fName = $isEdit ? ($editUser['name'] ?? '') : (string) ($_POST['name'] ?? '');
  $fEmail = $isEdit ? ($editUser['email'] ?? '') : (string) ($_POST['email'] ?? '');
  $fRole = $isEdit ? ($editUser['role'] ?? 'member') : (string) ($_POST['role'] ?? 'member');
  $fStatus = $isEdit ? ($editUser['status'] ?? 'active') : (string) ($_POST['status'] ?? 'active');
  $fJob = $isEdit ? ($editUser['job_title'] ?? '') : (string) ($_POST['job_title'] ?? '');
  $fPhone = $isEdit ? ($editUser['phone'] ?? '') : (string) ($_POST['phone'] ?? '');
?>
<section class="card glass form-card reveal form-card-accent">
  <div class="card-head">
    <div>
      <h2><?= $isEdit ? 'Edit user: ' . e($editUser['name']) : 'Add a new user' ?></h2>
      <p class="muted"><?= $isEdit ? 'Leave password blank to keep their current password.' : 'Choose whether this account is a standard Member or Administrator.' ?></p>
    </div>
    <a class="icon-btn icon-btn-sm" href="<?= e(url('users.php')) ?>" aria-label="Close form"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
  </div>

  <?php if ($modalErrors): ?>
    <div class="form-alert form-alert-error" role="alert">
      <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
      <span><?= e(implode(' ', $modalErrors)) ?></span>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('users.php')) ?>" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $editUser['id'] ?>"><?php endif; ?>

    <div class="form-field">
      <label for="u-name">Full name *</label>
      <input id="u-name" name="name" class="input" type="text" required maxlength="120" value="<?= e($fName) ?>" placeholder="e.g. Karthik Selvam">
    </div>

    <div class="form-field">
      <label for="u-email">Email address *</label>
      <input id="u-email" name="email" class="input" type="email" required maxlength="190" value="<?= e($fEmail) ?>" placeholder="user@veloria.local">
    </div>

    <div class="form-field">
      <label for="u-role">Account role *</label>
      <select id="u-role" name="role" class="input" required>
        <?php foreach (USER_ROLES as $rk => $rl): ?>
          <option value="<?= e($rk) ?>"<?= $fRole === $rk ? ' selected' : '' ?>><?= e($rl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-field">
      <label for="u-status">Status *</label>
      <select id="u-status" name="status" class="input" required>
        <?php foreach (USER_STATUSES as $sk => $sl): ?>
          <option value="<?= e($sk) ?>"<?= $fStatus === $sk ? ' selected' : '' ?>><?= e($sl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-field">
      <label for="u-job">Job title</label>
      <input id="u-job" name="job_title" class="input" type="text" maxlength="120" value="<?= e($fJob) ?>" placeholder="e.g. Software Engineer">
    </div>

    <div class="form-field">
      <label for="u-phone">Phone</label>
      <input id="u-phone" name="phone" class="input" type="text" maxlength="40" value="<?= e($fPhone) ?>" placeholder="+94 77 000 0000">
    </div>

    <div class="form-field full">
      <label for="u-pass"><?= $isEdit ? 'Reset password (optional, min 8 chars)' : 'Temporary password * (min 8 chars)' ?></label>
      <input id="u-pass" name="<?= $isEdit ? 'new_password' : 'password' ?>" class="input" type="password"
             <?= $isEdit ? '' : 'required' ?> minlength="8" autocomplete="new-password" placeholder="<?= $isEdit ? 'Leave blank to keep existing password' : 'Set a strong password' ?>">
    </div>

    <div class="form-actions full">
      <a class="btn btn-ghost" href="<?= e(url('users.php')) ?>">Cancel</a>
      <button type="submit" class="btn btn-primary ripple"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= $isEdit ? 'Save changes' : 'Create user' ?></button>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="card glass table-card reveal">
  <form class="toolbar" method="get" action="<?= e(url('users.php')) ?>" role="search">
    <div class="filters">
      <div class="search-inline">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="80" placeholder="Search name, email or title">
      </div>
      <select class="input input-auto" name="role" aria-label="Filter by role">
        <option value="">All roles</option>
        <?php foreach (USER_ROLES as $rk => $rl): ?>
          <option value="<?= e($rk) ?>"<?= $filters['role'] === $rk ? ' selected' : '' ?>><?= e($rl) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="input input-auto" name="status" aria-label="Filter by status">
        <option value="">All statuses</option>
        <?php foreach (USER_STATUSES as $sk => $sl): ?>
          <option value="<?= e($sk) ?>"<?= $filters['status'] === $sk ? ' selected' : '' ?>><?= e($sl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filters">
      <button type="submit" class="btn btn-ghost"><i class="fa-solid fa-filter" aria-hidden="true"></i> Apply</button>
      <?php if ($hasFilters): ?>
        <a class="btn btn-ghost" href="<?= e(url('users.php')) ?>">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$rows): ?>
    <div class="empty">
      <div class="empty-art empty-art-cyan"><i class="fa-solid fa-users-slash" aria-hidden="true"></i></div>
      <h3>No matching users</h3>
      <p>Try clearing your search or status filter.</p>
      <a class="btn btn-ghost" href="<?= e(url('users.php')) ?>">Clear filters</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data data-users">
        <thead>
          <tr>
            <th scope="col">User</th>
            <th scope="col">Role</th>
            <th scope="col">Status</th>
            <th scope="col">Projects</th>
            <th scope="col">Last sign-in</th>
            <th scope="col"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $u): $isSelf = (int) $u['id'] === (int) $admin['id']; ?>
            <tr>
              <td data-label="User">
                <div class="cell-title">
                  <span class="avatar-sm<?= $u['role'] === 'admin' ? ' avatar-admin' : '' ?>"><?= e(initials($u['name'])) ?></span>
                  <div>
                    <strong><?= e($u['name']) ?><?= $isSelf ? ' <span class="you-tag">You</span>' : '' ?></strong>
                    <small class="muted"><?= e($u['email']) ?><?= $u['job_title'] !== '' ? ' · ' . e($u['job_title']) : '' ?></small>
                  </div>
                </div>
              </td>
              <td data-label="Role"><?= role_badge($u['role']) ?></td>
              <td data-label="Status"><?= user_status_pill($u['status']) ?></td>
              <td data-label="Projects"><strong><?= (int) $u['project_count'] ?></strong></td>
              <td data-label="Last sign-in">
                <span><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : 'Never' ?></span>
                <small class="muted">Joined <?= e(date('d M Y', strtotime($u['created_at']))) ?></small>
              </td>
              <td class="row-actions">
                <a class="icon-btn icon-btn-sm" href="<?= e(url('users.php?edit=' . (int) $u['id'])) ?>" aria-label="Edit <?= e($u['name']) ?>" title="Edit user">
                  <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                </a>
                <?php if (!$isSelf): ?>
                  <form method="post" action="<?= e(url('users.php')) ?>" data-confirm="<?= $u['status'] === 'active' ? 'Suspend this user account? They will be signed out immediately.' : 'Reactivate this user account?' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <button type="submit" name="action" value="toggle_status" class="icon-btn icon-btn-sm" title="<?= $u['status'] === 'active' ? 'Suspend user' : 'Activate user' ?>" aria-label="<?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?> <?= e($u['name']) ?>">
                      <i class="fa-solid <?= $u['status'] === 'active' ? 'fa-ban' : 'fa-circle-check' ?>" aria-hidden="true"></i>
                    </button>
                  </form>
                  <form method="post" action="<?= e(url('users.php')) ?>" data-confirm="Permanently delete <?= e($u['name']) ?>? Their projects will be kept as unassigned.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <button type="submit" name="action" value="delete" class="icon-btn icon-btn-sm icon-btn-danger" title="Delete user" aria-label="Delete <?= e($u['name']) ?>">
                      <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                    </button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <nav class="pager" aria-label="Pagination">
      <span class="muted">Page <?= (int) $result['page'] ?> of <?= (int) $result['pages'] ?></span>
      <?php if ($result['page'] > 1): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e($pageQuery($result['page'] - 1)) ?>">Previous</a>
      <?php endif; ?>
      <?php if ($result['page'] < $result['pages']): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e($pageQuery($result['page'] + 1)) ?>">Next</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
<?php render_shell_end(); ?>
