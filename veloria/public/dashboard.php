<?php
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$admin = is_admin($user);
$ownerFilter = $admin ? null : (int) $user['id'];

$stats = dashboard_stats($ownerFilter);
$series12 = monthly_series(12);
$series6 = monthly_series(6);
$activity = recent_activity((int) $user['id'], 6);
$deadlines = upcoming_deadlines(5, $ownerFilter);

$values = $series12['values'];
$n = count($values);
$delta = ($n >= 2 && $values[$n - 2] > 0)
    ? round(($values[$n - 1] - $values[$n - 2]) / $values[$n - 2] * 100, 1)
    : null;

$hour = (int) date('G');
$greeting = $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening');
$firstName = explode(' ', trim($user['name']))[0];

$chart = [
    'months12' => $series12['labels'],
    'rev12'    => $series12['values'],
    'months6'  => $series6['labels'],
    'rev6'     => $series6['values'],
    'status'   => [
        'labels' => array_values(PROJECT_STATUSES),
        'values' => array_values($stats['status_counts']),
    ],
    'budget'   => [
        'allocated' => $stats['budget_total'],
        'spent'     => $stats['spent_total'],
    ],
];

render_head('Dashboard');
render_shell_start($user, 'dashboard');

page_head(
    $admin ? 'Executive Overview' : 'My Workspace',
    'Good ' . $greeting . ', ' . $firstName,
    $admin
        ? 'Live overview of every project, budget and revenue trend across Veloria.'
        : 'Here is how your assigned projects and goals are progressing.',
    ($admin ? '<a class="btn btn-ghost" href="' . e(url('admin.php')) . '"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Admin Panel</a>' : '')
    . '<a class="btn btn-primary ripple" href="' . e(url('project-form.php')) . '"><i class="fa-solid fa-plus" aria-hidden="true"></i> New project</a>'
);
?>

<section class="kpi-grid" aria-label="Key metrics">
  <article class="card glass kpi tilt-card reveal">
    <div class="kpi-icon"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></div>
    <p class="label">Revenue, last 12 months</p>
    <p class="value"><span data-count="<?= (int) round($stats['revenue']) ?>" data-prefix="$">$<?= e(number_format($stats['revenue'])) ?></span></p>
    <p class="delta <?= $delta !== null && $delta < 0 ? 'is-down' : 'is-up' ?>">
      <?= $delta === null ? 'Not enough data yet' : (($delta >= 0 ? '▲ ' : '▼ ') . abs($delta) . '% vs previous month') ?>
    </p>
  </article>

  <article class="card glass kpi tilt-card reveal">
    <div class="kpi-icon kpi-icon-cyan"><i class="fa-solid fa-bolt" aria-hidden="true"></i></div>
    <p class="label">Active projects</p>
    <p class="value"><span data-count="<?= (int) $stats['active'] ?>">0</span></p>
    <p class="delta">Out of <?= (int) $stats['total'] ?> total<?= $stats['urgent'] > 0 ? ' · <strong class="urgent-txt">' . $stats['urgent'] . ' urgent</strong>' : '' ?></p>
  </article>

  <article class="card glass kpi tilt-card reveal">
    <div class="kpi-icon kpi-icon-pink"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i></div>
    <p class="label">Average progress</p>
    <p class="value"><span data-count="<?= (int) $stats['avg_progress'] ?>" data-suffix="%">0%</span></p>
    <div class="bar"><span data-progress="<?= (int) $stats['avg_progress'] ?>"></span></div>
  </article>

  <article class="card glass kpi tilt-card reveal">
    <div class="kpi-icon kpi-icon-amber"><i class="fa-solid fa-wallet" aria-hidden="true"></i></div>
    <p class="label">Budget used</p>
    <p class="value"><span data-count="<?= e($stats['budget_used']) ?>" data-suffix="%" data-decimals="1">0%</span></p>
    <div class="bar"><span data-progress="<?= e(min(100, $stats['budget_used'])) ?>"></span></div>
  </article>
</section>

<section class="grid-2">
  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>Revenue trend</h2>
        <p class="muted" id="revSubtitle">Monthly revenue across the last 12 months</p>
      </div>
      <?php if ($n > 0): ?>
        <div class="seg-group" role="group" aria-label="Chart range">
          <button type="button" class="seg-btn is-active" data-rev-range="12">12M</button>
          <button type="button" class="seg-btn" data-rev-range="6">6M</button>
        </div>
      <?php endif; ?>
    </div>
    <div class="chart-wrap skeleton" id="revenueWrap">
      <?php if ($n === 0): ?>
        <div class="empty empty-inline"><p>No revenue data yet. Metrics will appear here once recorded.</p></div>
      <?php else: ?>
        <canvas id="revenueChart" role="img" aria-label="Line chart of monthly revenue"></canvas>
      <?php endif; ?>
    </div>
  </article>

  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>Project status</h2>
        <p class="muted"><?= $admin ? 'Distribution across all users' : 'Distribution across your projects' ?></p>
      </div>
    </div>
    <div class="doughnut-wrap skeleton" id="statusWrap">
      <canvas id="statusChart" role="img" aria-label="Doughnut chart of project status counts"></canvas>
    </div>
    <ul class="legend">
      <?php foreach (PROJECT_STATUSES as $key => $label): ?>
        <li><span class="swatch swatch-<?= e($key) ?>"></span><?= e($label) ?><b><?= (int) $stats['status_counts'][$key] ?></b></li>
      <?php endforeach; ?>
    </ul>
  </article>
</section>

<section class="grid-2 equal">
  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>Upcoming deadlines</h2>
        <p class="muted">Open projects, soonest first</p>
      </div>
      <a class="link-btn" href="<?= e(url('projects.php')) ?>">View all</a>
    </div>

    <?php if (!$deadlines): ?>
      <div class="empty">
        <div class="empty-art"><i class="fa-solid fa-mug-hot" aria-hidden="true"></i></div>
        <h3>Nothing due right now</h3>
        <p>Create a project to start tracking progress and deadlines.</p>
        <a class="btn btn-ghost" href="<?= e(url('project-form.php')) ?>">Create a project</a>
      </div>
    <?php else: ?>
      <ul class="list">
        <?php foreach ($deadlines as $p):
          $days = (int) floor((strtotime($p['due_date']) - strtotime('today')) / 86400);
          $when = $days < 0 ? 'Overdue by ' . abs($days) . ' d' : ($days === 0 ? 'Due today' : 'Due in ' . $days . ' d');
        ?>
          <li class="list-item">
            <div class="list-main">
              <div class="inline-row">
                <a class="strong-link" href="<?= e(url('project-view.php?id=' . (int) $p['id'])) ?>"><?= e($p['name']) ?></a>
                <?php if ($p['priority'] === 'urgent' || $p['priority'] === 'high'): ?>
                  <?= priority_pill($p['priority']) ?>
                <?php endif; ?>
              </div>
              <small class="muted<?= $days < 0 ? ' is-overdue' : '' ?>"><?= e($p['client'] !== '' ? $p['client'] : 'No client') ?> · <?= e($when) ?></small>
            </div>
            <div class="list-side">
              <?= status_pill($p['status']) ?>
              <div class="bar bar-sm"><span data-progress="<?= (int) $p['progress'] ?>"></span></div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>

  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>Recent activity</h2>
        <p class="muted">Your latest actions in Veloria</p>
      </div>
    </div>

    <?php if (!$activity): ?>
      <div class="empty">
        <div class="empty-art empty-art-cyan"><i class="fa-solid fa-wave-square" aria-hidden="true"></i></div>
        <h3>No activity yet</h3>
        <p>Create or update a project and your timeline will appear here.</p>
      </div>
    <?php else: ?>
      <ol class="timeline">
        <?php foreach ($activity as $a): ?>
          <li>
            <span class="dot" aria-hidden="true"></span>
            <div>
              <p><strong><?= e($a['action']) ?></strong><?= $a['subject'] !== '' ? ' · ' . e($a['subject']) : '' ?></p>
              <small class="muted"><?= e(time_ago($a['created_at'])) ?></small>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </article>
</section>

<script type="application/json" id="chart-data"><?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<?php
render_shell_end([
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
    url('assets/js/dashboard.js'),
]);
