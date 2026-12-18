<?php
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$admin = is_admin($user);
$ownerFilter = $admin ? null : (int) $user['id'];

// Delete handler (POST only, CSRF protected, access checked).
if (is_post()) {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $project = $id > 0 ? find_project($id) : null;

    if ($project !== null && can_access_project($user, $project) && ($_POST['action'] ?? '') === 'delete') {
        delete_project($id);
        log_activity((int) $user['id'], 'Deleted project', $project['name']);
        flash('success', 'Project "' . $project['name'] . '" was deleted.');
    } else {
        flash('error', 'That project could not be found or you do not have permission.');
    }
    redirect('projects.php');
}

$filters = [
    'q'        => trim((string) ($_GET['q'] ?? '')),
    'status'   => (string) ($_GET['status'] ?? ''),
    'priority' => (string) ($_GET['priority'] ?? ''),
    'sort'     => (string) ($_GET['sort'] ?? 'due_asc'),
    'page'     => (int) ($_GET['page'] ?? 1),
];
$result = list_projects($filters, $ownerFilter);
$rows = $result['rows'];
$hasFilters = $filters['q'] !== '' || $filters['status'] !== '' || $filters['priority'] !== '';

$sortOptions = [
    'due_asc'       => 'Due date (soonest)',
    'due_desc'      => 'Due date (latest)',
    'priority_desc' => 'Priority (highest)',
    'progress_desc' => 'Progress (highest)',
    'name'          => 'Name (A to Z)',
    'newest'        => 'Newest first',
];

$pageQuery = fn(int $p) => url('projects.php?' . http_build_query(array_filter([
    'q'        => $filters['q'],
    'status'   => $filters['status'],
    'priority' => $filters['priority'],
    'sort'     => $filters['sort'],
    'page'     => $p,
], fn($v) => $v !== '' && $v !== null)));

render_head('Projects');
render_shell_start($user, 'projects');

page_head(
    'Portfolio',
    'Projects',
    $result['total'] . ' ' . ($result['total'] === 1 ? 'project' : 'projects') . ($admin ? ' across the workspace' : ' assigned to you'),
    '<a class="btn btn-ghost" href="' . e(url('export.php?type=projects')) . '"><i class="fa-solid fa-download" aria-hidden="true"></i> Export CSV</a>'
    . '<a class="btn btn-primary ripple" href="' . e(url('project-form.php')) . '"><i class="fa-solid fa-plus" aria-hidden="true"></i> New project</a>'
);
?>

<section class="card glass table-card reveal">
  <form class="toolbar" method="get" action="<?= e(url('projects.php')) ?>" role="search">
    <div class="filters">
      <label class="visually-hidden" for="f-q">Search</label>
      <div class="search-inline">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input id="f-q" class="input" type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="80" placeholder="Name or client">
      </div>
      <label class="visually-hidden" for="f-status">Status</label>
      <select id="f-status" class="input input-auto" name="status">
        <option value="">All statuses</option>
        <?php foreach (PROJECT_STATUSES as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="visually-hidden" for="f-priority">Priority</label>
      <select id="f-priority" class="input input-auto" name="priority">
        <option value="">All priorities</option>
        <?php foreach (PROJECT_PRIORITIES as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $filters['priority'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="visually-hidden" for="f-sort">Sort by</label>
      <select id="f-sort" class="input input-auto" name="sort">
        <?php foreach ($sortOptions as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $filters['sort'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filters">
      <button type="submit" class="btn btn-ghost"><i class="fa-solid fa-filter" aria-hidden="true"></i> Apply</button>
      <?php if ($hasFilters || $filters['sort'] !== 'due_asc'): ?>
        <a class="btn btn-ghost" href="<?= e(url('projects.php')) ?>">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if ($result['total'] === 0 && !$hasFilters): ?>
    <div class="empty">
      <div class="empty-art"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></div>
      <h3>No projects yet</h3>
      <p>Projects you create will show up here with progress, priority, budget and deadlines.</p>
      <a class="btn btn-primary ripple" href="<?= e(url('project-form.php')) ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> Create your first project</a>
    </div>
  <?php elseif (!$rows): ?>
    <div class="empty">
      <div class="empty-art empty-art-cyan"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></div>
      <h3>No matching projects</h3>
      <p>Try a different name, client, status or priority.</p>
      <a class="btn btn-ghost" href="<?= e(url('projects.php')) ?>">Clear filters</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th scope="col">Project</th>
            <th scope="col">Priority</th>
            <th scope="col">Status</th>
            <th scope="col">Progress</th>
            <th scope="col">Budget</th>
            <th scope="col">Due</th>
            <th scope="col"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $p): ?>
            <tr>
              <td data-label="Project">
                <div class="cell-title">
                  <span class="avatar-sm"><?= e(initials($p['name'])) ?></span>
                  <div>
                    <a class="strong-link" href="<?= e(url('project-view.php?id=' . (int) $p['id'])) ?>"><?= e($p['name']) ?></a>
                    <small class="muted"><?= e($p['client'] !== '' ? $p['client'] : 'No client') ?><?= $admin && !empty($p['owner_name']) ? ' · ' . e($p['owner_name']) : '' ?></small>
                  </div>
                </div>
              </td>
              <td data-label="Priority"><?= priority_pill($p['priority']) ?></td>
              <td data-label="Status"><?= status_pill($p['status']) ?></td>
              <td data-label="Progress">
                <div class="progress-cell">
                  <div class="bar"><span data-progress="<?= (int) $p['progress'] ?>"></span></div>
                  <small><?= (int) $p['progress'] ?>%</small>
                </div>
              </td>
              <td data-label="Budget">
                <strong><?= e(money((float) $p['budget'])) ?></strong>
                <small class="muted">Spent <?= e(money((float) $p['spent'])) ?></small>
              </td>
              <td data-label="Due"><?= e(date('d M Y', strtotime($p['due_date']))) ?></td>
              <td class="row-actions">
                <a class="icon-btn icon-btn-sm" href="<?= e(url('project-view.php?id=' . (int) $p['id'])) ?>" title="View details" aria-label="View <?= e($p['name']) ?>">
                  <i class="fa-regular fa-eye" aria-hidden="true"></i>
                </a>
                <a class="icon-btn icon-btn-sm" href="<?= e(url('project-form.php?id=' . (int) $p['id'])) ?>" title="Edit project" aria-label="Edit <?= e($p['name']) ?>">
                  <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                </a>
                <form method="post" action="<?= e(url('projects.php')) ?>" data-confirm="Delete project &quot;<?= e($p['name']) ?>&quot;? This cannot be undone.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" name="action" value="delete" class="icon-btn icon-btn-sm icon-btn-danger" title="Delete project" aria-label="Delete <?= e($p['name']) ?>">
                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                  </button>
                </form>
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
