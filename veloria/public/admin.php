<?php
require __DIR__ . '/../app/bootstrap.php';

$admin = require_admin();
$metricErrors = [];

if (is_post()) {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_metric') {
        $monthInput = trim((string) ($_POST['month'] ?? ''));
        $revenueRaw = trim((string) ($_POST['revenue'] ?? '0'));
        $clientsRaw = trim((string) ($_POST['new_clients'] ?? '0'));
        $ordersRaw = trim((string) ($_POST['orders'] ?? '0'));

        if (!preg_match('/^\d{4}-\d{2}$/', $monthInput)) {
            $metricErrors[] = 'Select a valid month (YYYY-MM).';
        }
        if (!is_numeric($revenueRaw) || (float) $revenueRaw < 0) {
            $metricErrors[] = 'Enter a valid non-negative revenue amount.';
        }
        if (!ctype_digit($clientsRaw)) {
            $metricErrors[] = 'New clients must be a whole number.';
        }
        if (!ctype_digit($ordersRaw)) {
            $metricErrors[] = 'Orders must be a whole number.';
        }

        if ($metricErrors === []) {
            $monthStart = $monthInput . '-01';
            save_monthly_metric($monthStart, (float) $revenueRaw, (int) $clientsRaw, (int) $ordersRaw);
            log_activity((int) $admin['id'], 'Updated revenue metric', date('M Y', strtotime($monthStart)));
            flash('success', 'Revenue metric saved for ' . date('M Y', strtotime($monthStart)) . '.');
            redirect('admin.php');
        }
    }
}

$uStats = user_stats();
$pStats = dashboard_stats(null);
$recentUsers = fetch_all(
    'SELECT id, name, email, role, status, job_title, created_at, last_login_at
     FROM users ORDER BY created_at DESC LIMIT 5'
);
$audit = global_activity(12);
$metrics = list_monthly_metrics(6);

$chart = [
    'roles' => [
        'labels' => ['Admins', 'Active Members', 'Suspended'],
        'values' => [$uStats['admins'], $uStats['active_members'], $uStats['suspended']],
    ],
];

render_head('Admin Control Center');
render_shell_start($admin, 'admin');

page_head(
    'Administration',
    'Control Center',
    'Monitor system health, manage accounts, inspect audit logs and record monthly metrics.',
    '<a class="btn btn-ghost" href="' . e(url('export.php?type=users')) . '"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> Export users</a>'
    . '<a class="btn btn-primary ripple" href="' . e(url('users.php?new=1')) . '"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Add user</a>'
);
?>

<section class="kpi-grid" aria-label="System metrics">
  <article class="card glass kpi tilt-card reveal">
    <div class="kpi-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
    <p class="label">Total users</p>
    <p class="value"><span data-count="<?= $uStats['total'] ?>">0</span></p>
    <p class="delta is-up"><?= $uStats['admins'] ?> admin · <?= $uStats['active_members'] ?> active member<?= $uStats['active_members'] === 1 ? '' : 's' ?></p>
  </article>

  <article class="card glass kpi tilt-card reveal">
    <div class="kpi-icon kpi-icon-cyan"><i class="fa-solid fa-diagram-project" aria-hidden="true"></i></div>
    <p class="label">All projects</p>
    <p class="value"><span data-count="<?= $pStats['total'] ?>">0</span></p>
    <p class="delta"><?= $pStats['active'] ?> active · <?= $pStats['urgent'] ?> urgent</p>
  </article>

  <article class="card glass kpi tilt-card reveal">
    <div class="kpi-icon kpi-icon-pink"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></div>
    <p class="label">12-month revenue</p>
    <p class="value"><span data-count="<?= (int) round($pStats['revenue']) ?>" data-prefix="$">$0</span></p>
    <p class="delta">Budget used: <?= e($pStats['budget_used']) ?>%</p>
  </article>

  <article class="card glass kpi tilt-card reveal">
    <div class="kpi-icon kpi-icon-amber"><i class="fa-solid fa-user-lock" aria-hidden="true"></i></div>
    <p class="label">Suspended accounts</p>
    <p class="value"><span data-count="<?= $uStats['suspended'] ?>">0</span></p>
    <p class="delta"><?= $uStats['suspended'] === 0 ? 'All accounts healthy' : 'Review in Users panel' ?></p>
  </article>
</section>

<section class="grid-2">
  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>Recent users</h2>
        <p class="muted">Newest accounts registered in Veloria</p>
      </div>
      <a class="link-btn" href="<?= e(url('users.php')) ?>">Manage all</a>
    </div>
    <ul class="list">
      <?php foreach ($recentUsers as $ru): ?>
        <li class="list-item">
          <div class="cell-title">
            <span class="avatar-sm<?= $ru['role'] === 'admin' ? ' avatar-admin' : '' ?>"><?= e(initials($ru['name'])) ?></span>
            <div>
              <strong><?= e($ru['name']) ?></strong>
              <small class="muted"><?= e($ru['email']) ?><?= $ru['job_title'] !== '' ? ' · ' . e($ru['job_title']) : '' ?></small>
            </div>
          </div>
          <div class="list-side list-side-row">
            <?= role_badge($ru['role']) ?>
            <?= user_status_pill($ru['status']) ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </article>

  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>User breakdown</h2>
        <p class="muted">Account roles and status</p>
      </div>
    </div>
    <div class="doughnut-wrap doughnut-wrap-sm" id="roleWrap">
      <canvas id="roleChart" role="img" aria-label="Doughnut chart of user roles and status"></canvas>
    </div>
    <ul class="legend">
      <li><span class="swatch swatch-admin"></span>Admins<b><?= $uStats['admins'] ?></b></li>
      <li><span class="swatch swatch-active"></span>Active Members<b><?= $uStats['active_members'] ?></b></li>
      <li><span class="swatch swatch-suspended"></span>Suspended<b><?= $uStats['suspended'] ?></b></li>
    </ul>
  </article>
</section>

<section class="grid-2 equal">
  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>Record monthly metric</h2>
        <p class="muted">Add or update dashboard revenue figures</p>
      </div>
    </div>

    <?php if ($metricErrors): ?>
      <div class="form-alert form-alert-error" role="alert">
        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
        <span><?= e(implode(' ', $metricErrors)) ?></span>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('admin.php')) ?>" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_metric">
      <div class="form-field">
        <label for="m-month">Month *</label>
        <input id="m-month" name="month" type="month" class="input" required value="<?= e(date('Y-m')) ?>">
      </div>
      <div class="form-field">
        <label for="m-rev">Revenue (USD) *</label>
        <input id="m-rev" name="revenue" type="number" min="0" step="0.01" class="input" required placeholder="82500">
      </div>
      <div class="form-field">
        <label for="m-cli">New clients</label>
        <input id="m-cli" name="new_clients" type="number" min="0" step="1" class="input" value="0">
      </div>
      <div class="form-field">
        <label for="m-ord">Orders</label>
        <input id="m-ord" name="orders" type="number" min="0" step="1" class="input" value="0">
      </div>
      <div class="form-actions full">
        <button type="submit" class="btn btn-primary ripple"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save metric</button>
      </div>
    </form>

    <?php if ($metrics): ?>
      <div class="mini-metrics">
        <?php foreach ($metrics as $m): ?>
          <div class="mini-metric">
            <span><?= e(date('M Y', strtotime($m['month_start']))) ?></span>
            <strong><?= e(money((float) $m['revenue'])) ?></strong>
            <small class="muted"><?= (int) $m['new_clients'] ?> clients · <?= (int) $m['orders'] ?> orders</small>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </article>

  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>Global audit log</h2>
        <p class="muted">Latest events across all accounts</p>
      </div>
    </div>

    <?php if (!$audit): ?>
      <div class="empty">
        <div class="empty-art empty-art-cyan"><i class="fa-solid fa-scroll" aria-hidden="true"></i></div>
        <h3>No events recorded</h3>
        <p>User logins, sign-ups and project edits will show up here.</p>
      </div>
    <?php else: ?>
      <ol class="timeline timeline-scroll">
        <?php foreach ($audit as $ev): ?>
          <li>
            <span class="dot<?= $ev['user_role'] === 'admin' ? ' dot-admin' : '' ?>" aria-hidden="true"></span>
            <div>
              <p><strong><?= e($ev['user_name']) ?></strong> · <?= e($ev['action']) ?><?= $ev['subject'] !== '' ? ' <span class="muted">(' . e($ev['subject']) . ')</span>' : '' ?></p>
              <small class="muted"><?= e(time_ago($ev['created_at'])) ?></small>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </article>
</section>

<script type="application/json" id="admin-chart-data"><?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<?php
render_shell_end([
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
    url('assets/js/admin.js'),
]);
