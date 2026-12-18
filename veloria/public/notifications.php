<?php
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();

if (is_post()) {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? 'read_all');
    $nid = (int) ($_POST['id'] ?? 0);

    if ($action === 'read_one' && $nid > 0) {
        mark_notification_read((int) $user['id'], $nid);
        flash('info', 'Notification marked as read.');
    } elseif ($action === 'delete_one' && $nid > 0) {
        delete_notification((int) $user['id'], $nid);
        flash('success', 'Notification deleted.');
    } elseif ($action === 'clear_read') {
        clear_read_notifications((int) $user['id']);
        flash('success', 'Read notifications cleared.');
    } else {
        mark_all_read((int) $user['id']);
        flash('success', 'All notifications marked as read.');
    }
    redirect('notifications.php' . (($_POST['filter'] ?? '') === 'unread' ? '?filter=unread' : ''));
}

$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : 'all';
$items = notifications_for((int) $user['id'], 50, $filter === 'unread');
$unread = unread_count((int) $user['id']);
$hasRead = scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 1', [(int) $user['id']]) > 0;

$typeIcons = [
    'info'    => 'fa-circle-info',
    'success' => 'fa-circle-check',
    'warning' => 'fa-triangle-exclamation',
    'danger'  => 'fa-circle-xmark',
];

render_head('Notifications');
render_shell_start($user, 'notifications');

$actions = '';
if ($unread > 0) {
    $actions .= '<form method="post" action="' . e(url('notifications.php')) . '">' . csrf_field()
        . '<input type="hidden" name="action" value="read_all">'
        . '<input type="hidden" name="filter" value="' . e($filter) . '">'
        . '<button type="submit" class="btn btn-primary btn-sm ripple"><i class="fa-solid fa-check-double" aria-hidden="true"></i> Mark all read</button></form>';
}
if ($hasRead) {
    $actions .= '<form method="post" action="' . e(url('notifications.php')) . '" data-confirm="Remove all read notifications?">' . csrf_field()
        . '<input type="hidden" name="action" value="clear_read">'
        . '<button type="submit" class="btn btn-ghost btn-sm"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Clear read</button></form>';
}

page_head(
    'Inbox',
    'Notifications',
    $unread > 0 ? $unread . ' unread ' . ($unread === 1 ? 'notification' : 'notifications') : 'You are all caught up',
    $actions
);
?>

<section class="card glass table-card reveal">
  <div class="toolbar">
    <div class="seg-group" role="tablist" aria-label="Filter notifications">
      <a class="seg-btn<?= $filter === 'all' ? ' is-active' : '' ?>" href="<?= e(url('notifications.php')) ?>">All</a>
      <a class="seg-btn<?= $filter === 'unread' ? ' is-active' : '' ?>" href="<?= e(url('notifications.php?filter=unread')) ?>">Unread<?= $unread > 0 ? ' (' . $unread . ')' : '' ?></a>
    </div>
  </div>

  <?php if (!$items): ?>
    <div class="empty">
      <div class="empty-art empty-art-cyan"><i class="fa-regular fa-bell" aria-hidden="true"></i></div>
      <h3><?= $filter === 'unread' ? 'No unread notifications' : 'No notifications' ?></h3>
      <p><?= $filter === 'unread' ? 'Nice work! You have read every alert.' : 'Project updates, assignments and alerts will appear here.' ?></p>
      <?php if ($filter === 'unread'): ?>
        <a class="btn btn-ghost" href="<?= e(url('notifications.php')) ?>">View all notifications</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <ul class="notif-list">
      <?php foreach ($items as $n):
        $icon = $typeIcons[$n['type']] ?? 'fa-circle-info';
        $isUnread = (int) $n['is_read'] === 0;
      ?>
        <li class="notif<?= $isUnread ? ' is-unread' : '' ?>">
          <span class="notif-icon notif-<?= e($n['type']) ?>"><i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i></span>
          <div class="notif-body">
            <p class="notif-title"><?= e($n['title']) ?></p>
            <p class="muted"><?= e($n['body']) ?></p>
            <time class="notif-time-inline" datetime="<?= e(date('c', strtotime($n['created_at']))) ?>"><?= e(time_ago($n['created_at'])) ?></time>
          </div>
          <div class="row-actions">
            <?php if ($isUnread): ?>
              <form method="post" action="<?= e(url('notifications.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                <input type="hidden" name="filter" value="<?= e($filter) ?>">
                <button type="submit" name="action" value="read_one" class="icon-btn icon-btn-sm" title="Mark as read" aria-label="Mark notification as read">
                  <i class="fa-solid fa-check" aria-hidden="true"></i>
                </button>
              </form>
            <?php endif; ?>
            <form method="post" action="<?= e(url('notifications.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
              <input type="hidden" name="filter" value="<?= e($filter) ?>">
              <button type="submit" name="action" value="delete_one" class="icon-btn icon-btn-sm icon-btn-danger" title="Delete notification" aria-label="Delete notification">
                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
              </button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php render_shell_end(); ?>
