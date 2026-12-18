<?php
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$admin = is_admin($user);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$project = null;
if ($id > 0) {
    $project = find_project($id);
    if ($project === null) {
        render_error_page('Project not found', 'It may have been deleted.', 404);
        exit;
    }
    if (!can_access_project($user, $project)) {
        render_error_page('Access denied', 'You do not have permission to edit this project.', 403);
        exit;
    }
}

$values = [
    'owner_id'   => (int) $user['id'],
    'name'       => '',
    'client'     => '',
    'status'     => 'planning',
    'priority'   => 'medium',
    'progress'   => 0,
    'budget'     => '',
    'spent'      => '',
    'start_date' => date('Y-m-d'),
    'due_date'   => date('Y-m-d', strtotime('+3 months')),
    'notes'      => '',
];
if ($project !== null) {
    $values = array_merge($values, $project);
}

$errors = [];

if (is_post()) {
    require_post_csrf();

    [$clean, $errors] = validate_project($_POST, $admin);
    $values = array_merge($values, $clean);

    if ($errors === []) {
        $savedId = save_project($id ?: null, $clean, (int) $user['id'], $admin);

        if ($id > 0) {
            log_activity((int) $user['id'], 'Updated project', $clean['name']);
            flash('success', 'Project updated.');
            redirect('project-view.php?id=' . $savedId);
        } else {
            log_activity((int) $user['id'], 'Created project', $clean['name']);
            add_notification((int) $user['id'], 'Project created', $clean['name'] . ' is ready to track.', 'success');
            if ($admin && isset($clean['owner_id']) && $clean['owner_id'] !== (int) $user['id']) {
                add_notification((int) $clean['owner_id'], 'New project assigned', $clean['name'] . ' was assigned to you by an administrator.', 'info');
            }
            flash('success', 'Project created.');
            redirect('project-view.php?id=' . $savedId);
        }
    }
}

$usersList = $admin ? all_users_simple() : [];
$isEdit = $id > 0;
$formAction = url('project-form.php' . ($isEdit ? '?id=' . $id : ''));

$fieldError = fn(string $key) => isset($errors[$key])
    ? '<p class="err" role="alert">' . e($errors[$key]) . '</p>'
    : '';
$invalid = fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';

render_head($isEdit ? 'Edit project' : 'New project');
render_shell_start($user, 'projects');

page_head(
    $isEdit ? 'Edit project' : 'New project',
    $isEdit ? $values['name'] : 'Start a new project',
    'Fields marked with * are required.',
    '<a class="btn btn-ghost" href="' . e(url($isEdit ? 'project-view.php?id=' . $id : 'projects.php')) . '"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back</a>'
);
?>

<section class="card glass form-card reveal">
  <?php if ($errors): ?>
    <div class="form-alert form-alert-error" role="alert">
      <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
      <span>Please fix the highlighted fields and try again.</span>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e($formAction) ?>" class="form-grid" novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

    <div class="form-field full">
      <label for="name">Project name *</label>
      <input id="name" name="name" class="input<?= $invalid('name') ?>" type="text" maxlength="120" required
             value="<?= e($values['name']) ?>" placeholder="e.g. Customer onboarding revamp">
      <?= $fieldError('name') ?>
    </div>

    <div class="form-field">
      <label for="client">Client</label>
      <input id="client" name="client" class="input<?= $invalid('client') ?>" type="text" maxlength="120"
             value="<?= e($values['client']) ?>" placeholder="Client or team">
      <?= $fieldError('client') ?>
    </div>

    <?php if ($admin): ?>
      <div class="form-field">
        <label for="owner_id">Assigned owner</label>
        <select id="owner_id" name="owner_id" class="input<?= $invalid('owner_id') ?>">
          <?php foreach ($usersList as $u): ?>
            <option value="<?= (int) $u['id'] ?>"<?= (int) ($values['owner_id'] ?? 0) === (int) $u['id'] ? ' selected' : '' ?>>
              <?= e($u['name']) ?> (<?= e($u['role']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <?= $fieldError('owner_id') ?>
      </div>
    <?php endif; ?>

    <div class="form-field">
      <label for="status">Status *</label>
      <select id="status" name="status" class="input<?= $invalid('status') ?>" required>
        <?php foreach (PROJECT_STATUSES as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $values['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $fieldError('status') ?>
    </div>

    <div class="form-field">
      <label for="priority">Priority *</label>
      <select id="priority" name="priority" class="input<?= $invalid('priority') ?>" required>
        <?php foreach (PROJECT_PRIORITIES as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $values['priority'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $fieldError('priority') ?>
    </div>

    <div class="form-field full">
      <label for="progress">Progress (%) *</label>
      <div class="range-row">
        <input id="progress" name="progress" class="range<?= $invalid('progress') ?>" type="range" min="0" max="100" step="1"
               value="<?= (int) $values['progress'] ?>" data-range-output="progress-out">
        <output id="progress-out" for="progress"><?= (int) $values['progress'] ?>%</output>
      </div>
      <?= $fieldError('progress') ?>
    </div>

    <div class="form-field">
      <label for="budget">Budget (USD)</label>
      <input id="budget" name="budget" class="input<?= $invalid('budget') ?>" type="number" min="0" step="0.01"
             inputmode="decimal" value="<?= e($values['budget']) ?>" placeholder="0.00">
      <?= $fieldError('budget') ?>
    </div>

    <div class="form-field">
      <label for="spent">Spent so far (USD)</label>
      <input id="spent" name="spent" class="input<?= $invalid('spent') ?>" type="number" min="0" step="0.01"
             inputmode="decimal" value="<?= e($values['spent']) ?>" placeholder="0.00">
      <?= $fieldError('spent') ?>
    </div>

    <div class="form-field">
      <label for="start_date">Start date *</label>
      <input id="start_date" name="start_date" class="input<?= $invalid('start_date') ?>" type="date" required
             value="<?= e($values['start_date']) ?>">
      <?= $fieldError('start_date') ?>
    </div>

    <div class="form-field">
      <label for="due_date">Due date *</label>
      <input id="due_date" name="due_date" class="input<?= $invalid('due_date') ?>" type="date" required
             value="<?= e($values['due_date']) ?>">
      <?= $fieldError('due_date') ?>
    </div>

    <div class="form-field full">
      <label for="notes">Notes</label>
      <textarea id="notes" name="notes" class="input<?= $invalid('notes') ?>" rows="4" maxlength="2000"
                placeholder="Scope, risks or anything the team should know"><?= e($values['notes']) ?></textarea>
      <?= $fieldError('notes') ?>
    </div>

    <div class="form-actions full">
      <a class="btn btn-ghost" href="<?= e(url('projects.php')) ?>">Cancel</a>
      <button type="submit" class="btn btn-primary ripple"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= $isEdit ? 'Save changes' : 'Create project' ?></button>
    </div>
  </form>
</section>
<?php render_shell_end(); ?>
