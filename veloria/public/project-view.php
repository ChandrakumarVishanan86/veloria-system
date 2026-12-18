<?php
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$project = $id > 0 ? find_project($id) : null;

if ($project === null) {
    render_error_page('Project not found', 'It may have been removed or the link is invalid.', 404);
    exit;
}
if (!can_access_project($user, $project)) {
    render_error_page('Access denied', 'You do not have permission to view this project.', 403);
    exit;
}

if (is_post()) {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'status') {
        $next = (string) ($_POST['status'] ?? '');
        if (isset(PROJECT_STATUSES[$next])) {
            update_project_status($id, $next);
            log_activity((int) $user['id'], 'Changed status', $project['name'] . ' -> ' . PROJECT_STATUSES[$next]);
            add_notification((int) $user['id'], 'Status updated', $project['name'] . ' is now ' . PROJECT_STATUSES[$next] . '.', 'info');
            flash('success', 'Project status updated to ' . PROJECT_STATUSES[$next] . '.');
        }
        redirect('project-view.php?id=' . $id);
    } elseif ($action === 'delete') {
        delete_project($id);
        log_activity((int) $user['id'], 'Deleted project', $project['name']);
        flash('success', 'Project "' . $project['name'] . '" was deleted.');
        redirect('projects.php');
    }
}

$budget = (float) $project['budget'];
$spent = (float) $project['spent'];
$remaining = $budget - $spent;
$budgetPct = $budget > 0 ? round($spent / $budget * 100, 1) : 0.0;
$daysLeft = (int) floor((strtotime($project['due_date']) - strtotime('today')) / 86400);
$dueLabel = $project['status'] === 'completed'
    ? 'Completed'
    : ($daysLeft < 0 ? 'Overdue by ' . abs($daysLeft) . ' days' : ($daysLeft === 0 ? 'Due today' : $daysLeft . ' days remaining'));

render_head($project['name']);
render_shell_start($user, 'projects');

page_head(
    'Project detail',
    $project['name'],
    ($project['client'] !== '' ? $project['client'] . ' · ' : '') . $dueLabel,
    '<a class="btn btn-ghost" href="' . e(url('projects.php')) . '"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back</a>'
    . '<a class="btn btn-primary ripple" href="' . e(url('project-form.php?id=' . $id)) . '"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Edit project</a>'
);
?>

<section class="kpi-grid">
  <article class="card glass kpi reveal">
    <div class="kpi-icon"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i></div>
    <p class="label">Progress</p>
    <p class="value"><span data-count="<?= (int) $project['progress'] ?>" data-suffix="%">0%</span></p>
    <div class="bar"><span data-progress="<?= (int) $project['progress'] ?>"></span></div>
  </article>
  <article class="card glass kpi reveal">
    <div class="kpi-icon kpi-icon-cyan"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></div>
    <p class="label">Total budget</p>
    <p class="value"><span data-count="<?= (int) round($budget) ?>" data-prefix="$">$0</span></p>
    <p class="delta"><?= $remaining >= 0 ? e(money($remaining)) . ' remaining' : e(money(abs($remaining))) . ' over budget' ?></p>
  </article>
  <article class="card glass kpi reveal">
    <div class="kpi-icon kpi-icon-pink"><i class="fa-solid fa-wallet" aria-hidden="true"></i></div>
    <p class="label">Budget spent</p>
    <p class="value"><span data-count="<?= e($budgetPct) ?>" data-suffix="%" data-decimals="1">0%</span></p>
    <div class="bar"><span data-progress="<?= e(min(100, $budgetPct)) ?>"></span></div>
  </article>
  <article class="card glass kpi reveal">
    <div class="kpi-icon kpi-icon-amber"><i class="fa-regular fa-calendar" aria-hidden="true"></i></div>
    <p class="label">Due date</p>
    <p class="value value-md"><?= e(date('d M Y', strtotime($project['due_date']))) ?></p>
    <p class="delta <?= $daysLeft < 0 && $project['status'] !== 'completed' ? 'is-down' : '' ?>"><?= e($dueLabel) ?></p>
  </article>
</section>

<section class="profile-grid">
  <article class="card glass reveal">
    <div class="card-head">
      <div>
        <h2>Summary &amp; Notes</h2>
        <p class="muted">Project scope, status and updates</p>
      </div>
      <div class="pill-pair">
        <?= priority_pill($project['priority']) ?>
        <?= status_pill($project['status']) ?>
      </div>
    </div>

    <div class="detail-notes">
      <?= $project['notes'] !== null && trim($project['notes']) !== '' ? nl2br(e($project['notes'])) : '<p class="muted">No notes added for this project yet. Click Edit project to document scope, risks or milestones.</p>' ?>
    </div>

    <div class="quick-status-bar">
      <p class="muted">Quick status update</p>
      <form method="post" action="<?= e(url('project-view.php?id=' . $id)) ?>" class="status-pills-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="status">
        <?php foreach (PROJECT_STATUSES as $key => $label): ?>
          <button type="submit" name="status" value="<?= e($key) ?>"
                  class="btn btn-sm <?= $project['status'] === $key ? 'btn-primary' : 'btn-ghost' ?>">
            <?= e($label) ?>
          </button>
        <?php endforeach; ?>
      </form>
    </div>
  </article>

  <aside class="card glass reveal account-card">
    <h2>Details</h2>
    <ul class="meta-list">
      <li><span>Client</span><strong><?= e($project['client'] !== '' ? $project['client'] : '—') ?></strong></li>
      <li><span>Owner</span><strong><?= e($project['owner_name'] ?? 'Unassigned') ?></strong></li>
      <li><span>Priority</span><strong><?= e(PROJECT_PRIORITIES[$project['priority']] ?? ucfirst($project['priority'])) ?></strong></li>
      <li><span>Start date</span><strong><?= e(date('d M Y', strtotime($project['start_date']))) ?></strong></li>
      <li><span>Due date</span><strong><?= e(date('d M Y', strtotime($project['due_date']))) ?></strong></li>
      <li><span>Last updated</span><strong><?= e(time_ago($project['updated_at'])) ?></strong></li>
    </ul>

    <form method="post" action="<?= e(url('project-view.php?id=' . $id)) ?>" data-confirm="Delete this project permanently? This cannot be undone.">
      <?= csrf_field() ?>
      <button type="submit" name="action" value="delete" class="btn btn-danger btn-block">
        <i class="fa-regular fa-trash-can" aria-hidden="true"></i> Delete project
      </button>
    </form>
  </aside>
</section>
<?php render_shell_end(); ?>
