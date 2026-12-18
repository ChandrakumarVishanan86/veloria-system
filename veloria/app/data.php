<?php
/**
 * Data access for projects, metrics, users, notifications, activity, exports and profile.
 */

const PROJECT_STATUSES = [
    'planning'  => 'Planning',
    'active'    => 'Active',
    'on_hold'   => 'On hold',
    'completed' => 'Completed',
];

const PROJECT_PRIORITIES = [
    'low'    => 'Low',
    'medium' => 'Medium',
    'high'   => 'High',
    'urgent' => 'Urgent',
];

const USER_ROLES = [
    'member' => 'Member',
    'admin'  => 'Admin',
];

const USER_STATUSES = [
    'active'    => 'Active',
    'suspended' => 'Suspended',
];

const PROJECTS_PER_PAGE = 8;
const USERS_PER_PAGE = 10;

function money(float $amount): string
{
    return '$' . number_format($amount, 0);
}

function csv_safe(mixed $value): string
{
    $str = (string) $value;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

function time_ago(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return 'unknown';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return (int) ($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return (int) ($diff / 3600) . ' h ago';
    }
    if ($diff < 604800) {
        return (int) ($diff / 86400) . ' d ago';
    }
    return date('d M Y', $ts);
}

function can_access_project(array $user, array $project): bool
{
    if (is_admin($user)) {
        return true;
    }
    return (int) ($project['owner_id'] ?? 0) === (int) $user['id'];
}

/* ---------- Dashboard & Metrics ---------- */

function monthly_series(int $months = 12): array
{
    $limit = max(3, min(24, $months));
    $rows = array_reverse(
        fetch_all('SELECT month_start, revenue, new_clients, orders FROM monthly_metrics ORDER BY month_start DESC LIMIT ' . $limit)
    );
    return [
        'labels'  => array_map(fn($r) => date('M Y', strtotime($r['month_start'])), $rows),
        'values'  => array_map(fn($r) => (float) $r['revenue'], $rows),
        'clients' => array_map(fn($r) => (int) $r['new_clients'], $rows),
        'orders'  => array_map(fn($r) => (int) $r['orders'], $rows),
    ];
}

function list_monthly_metrics(int $limit = 12): array
{
    return fetch_all(
        'SELECT id, month_start, revenue, new_clients, orders FROM monthly_metrics ORDER BY month_start DESC LIMIT ' . max(1, $limit)
    );
}

function save_monthly_metric(string $monthStart, float $revenue, int $newClients, int $orders): void
{
    q(
        'INSERT INTO monthly_metrics (month_start, revenue, new_clients, orders)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE revenue = VALUES(revenue), new_clients = VALUES(new_clients), orders = VALUES(orders)',
        [$monthStart, max(0, $revenue), max(0, $newClients), max(0, $orders)]
    );
}

function dashboard_stats(?int $ownerFilter = null): array
{
    $revenue = 0.0;
    foreach (fetch_all('SELECT revenue FROM monthly_metrics ORDER BY month_start DESC LIMIT 12') as $r) {
        $revenue += (float) $r['revenue'];
    }

    $where = $ownerFilter !== null ? ' WHERE owner_id = ?' : '';
    $params = $ownerFilter !== null ? [$ownerFilter] : [];

    $counts = array_fill_keys(array_keys(PROJECT_STATUSES), 0);
    foreach (fetch_all('SELECT status, COUNT(*) AS c FROM projects' . $where . ' GROUP BY status', $params) as $r) {
        $counts[$r['status']] = (int) $r['c'];
    }

    $p = fetch_one(
        'SELECT COALESCE(AVG(progress), 0) AS avg_progress,
                COALESCE(SUM(budget), 0) AS budget,
                COALESCE(SUM(spent), 0) AS spent
         FROM projects' . $where,
        $params
    ) ?? [];
    $budget = (float) ($p['budget'] ?? 0);
    $spent = (float) ($p['spent'] ?? 0);

    $urgentCount = (int) scalar(
        "SELECT COUNT(*) FROM projects" . ($ownerFilter !== null ? " WHERE owner_id = ? AND" : " WHERE")
        . " status <> 'completed' AND priority = 'urgent'",
        $params
    );

    return [
        'revenue'       => $revenue,
        'active'        => $counts['active'],
        'total'         => array_sum($counts),
        'urgent'        => $urgentCount,
        'avg_progress'  => (int) round((float) ($p['avg_progress'] ?? 0)),
        'budget_total'  => $budget,
        'spent_total'   => $spent,
        'budget_used'   => $budget > 0 ? round($spent / $budget * 100, 1) : 0.0,
        'status_counts' => $counts,
    ];
}

function upcoming_deadlines(int $limit = 5, ?int $ownerFilter = null): array
{
    $sql = "SELECT id, name, client, status, priority, progress, due_date FROM projects WHERE status <> 'completed'";
    $params = [];
    if ($ownerFilter !== null) {
        $sql .= ' AND owner_id = ?';
        $params[] = $ownerFilter;
    }
    $sql .= ' ORDER BY due_date ASC LIMIT ' . max(1, $limit);
    return fetch_all($sql, $params);
}

function recent_activity(int $userId, int $limit = 6): array
{
    return fetch_all(
        'SELECT action, subject, created_at FROM activities WHERE user_id = ? ORDER BY created_at DESC LIMIT ' . max(1, $limit),
        [$userId]
    );
}

function global_activity(int $limit = 12): array
{
    return fetch_all(
        'SELECT a.action, a.subject, a.created_at, u.name AS user_name, u.role AS user_role
         FROM activities a
         JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC
         LIMIT ' . max(1, $limit)
    );
}

function log_activity(int $userId, string $action, string $subject): void
{
    q('INSERT INTO activities (user_id, action, subject) VALUES (?, ?, ?)', [
        $userId,
        mb_substr($action, 0, 120),
        mb_substr($subject, 0, 190),
    ]);
}

/* ---------- Projects ---------- */

function list_projects(array $f, ?int $ownerFilter = null): array
{
    $where = [];
    $params = [];

    if ($ownerFilter !== null) {
        $where[] = 'p.owner_id = ?';
        $params[] = $ownerFilter;
    }

    $term = mb_substr(trim((string) ($f['q'] ?? '')), 0, 80);
    if ($term !== '') {
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $where[] = '(p.name LIKE ? OR p.client LIKE ?)';
        $params[] = $like;
        $params[] = $like;
    }
    if (isset(PROJECT_STATUSES[$f['status'] ?? ''])) {
        $where[] = 'p.status = ?';
        $params[] = $f['status'];
    }
    if (isset(PROJECT_PRIORITIES[$f['priority'] ?? ''])) {
        $where[] = 'p.priority = ?';
        $params[] = $f['priority'];
    }

    $sorts = [
        'due_asc'       => 'p.due_date ASC',
        'due_desc'      => 'p.due_date DESC',
        'progress_desc' => 'p.progress DESC',
        'priority_desc' => "FIELD(p.priority, 'urgent', 'high', 'medium', 'low') ASC, p.due_date ASC",
        'name'          => 'p.name ASC',
        'newest'        => 'p.created_at DESC',
    ];
    $order = $sorts[$f['sort'] ?? 'due_asc'] ?? $sorts['due_asc'];

    $from = ' FROM projects p LEFT JOIN users u ON u.id = p.owner_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
    $total = (int) scalar('SELECT COUNT(*)' . $from, $params);
    $pages = max(1, (int) ceil($total / PROJECTS_PER_PAGE));
    $page = min(max(1, (int) ($f['page'] ?? 1)), $pages);

    $rows = fetch_all(
        'SELECT p.id, p.owner_id, p.name, p.client, p.status, p.priority, p.progress, p.budget, p.spent,
                p.start_date, p.due_date, p.updated_at, u.name AS owner_name'
        . $from
        . ' ORDER BY ' . $order . ' LIMIT ' . PROJECTS_PER_PAGE . ' OFFSET ' . (($page - 1) * PROJECTS_PER_PAGE),
        $params
    );

    return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

function all_projects_for_export(?int $ownerFilter = null): array
{
    $sql = 'SELECT p.id, p.name, p.client, p.status, p.priority, p.progress, p.budget, p.spent,
                   p.start_date, p.due_date, COALESCE(u.name, "Unassigned") AS owner_name
            FROM projects p
            LEFT JOIN users u ON u.id = p.owner_id';
    $params = [];
    if ($ownerFilter !== null) {
        $sql .= ' WHERE p.owner_id = ?';
        $params[] = $ownerFilter;
    }
    $sql .= ' ORDER BY p.due_date ASC';
    return fetch_all($sql, $params);
}

function find_project(int $id): ?array
{
    return fetch_one(
        'SELECT p.*, u.name AS owner_name, u.email AS owner_email
         FROM projects p
         LEFT JOIN users u ON u.id = p.owner_id
         WHERE p.id = ?',
        [$id]
    );
}

/** Returns [cleanData, errors]. */
function validate_project(array $in, bool $allowOwnerChange = false): array
{
    $budgetRaw = trim((string) ($in['budget'] ?? '0'));
    $spentRaw = trim((string) ($in['spent'] ?? '0'));
    $budgetValid = $budgetRaw === '' || is_numeric($budgetRaw);
    $spentValid = $spentRaw === '' || is_numeric($spentRaw);

    $clean = [
        'name'       => trim((string) ($in['name'] ?? '')),
        'client'     => trim((string) ($in['client'] ?? '')),
        'status'     => (string) ($in['status'] ?? ''),
        'priority'   => (string) ($in['priority'] ?? 'medium'),
        'progress'   => (int) ($in['progress'] ?? 0),
        'budget'     => $budgetRaw === '' ? 0.0 : (float) $budgetRaw,
        'spent'      => $spentRaw === '' ? 0.0 : (float) $spentRaw,
        'start_date' => (string) ($in['start_date'] ?? ''),
        'due_date'   => (string) ($in['due_date'] ?? ''),
        'notes'      => trim((string) ($in['notes'] ?? '')),
    ];

    if ($allowOwnerChange && isset($in['owner_id']) && $in['owner_id'] !== '') {
        $clean['owner_id'] = (int) $in['owner_id'];
    }

    $errors = [];
    if ($clean['name'] === '' || mb_strlen($clean['name']) > 120) {
        $errors['name'] = 'Project name is required (max 120 characters).';
    }
    if (mb_strlen($clean['client']) > 120) {
        $errors['client'] = 'Client name must be 120 characters or fewer.';
    }
    if (!isset(PROJECT_STATUSES[$clean['status']])) {
        $errors['status'] = 'Choose a valid status.';
    }
    if (!isset(PROJECT_PRIORITIES[$clean['priority']])) {
        $errors['priority'] = 'Choose a valid priority.';
    }
    if ($clean['progress'] < 0 || $clean['progress'] > 100) {
        $errors['progress'] = 'Progress must be between 0 and 100.';
    }
    if (!$budgetValid || $clean['budget'] < 0 || $clean['budget'] > 999999999.99) {
        $errors['budget'] = 'Enter a valid non-negative budget amount.';
    }
    if (!$spentValid || $clean['spent'] < 0 || $clean['spent'] > 999999999.99) {
        $errors['spent'] = 'Enter a valid non-negative spent amount.';
    }
    if (mb_strlen($clean['notes']) > 2000) {
        $errors['notes'] = 'Notes must be 2000 characters or fewer.';
    }

    if (isset($clean['owner_id']) && find_user($clean['owner_id']) === null) {
        $errors['owner_id'] = 'Choose a valid project owner.';
    }

    $start = DateTime::createFromFormat('Y-m-d', $clean['start_date']);
    $due = DateTime::createFromFormat('Y-m-d', $clean['due_date']);
    $startOk = $start && $start->format('Y-m-d') === $clean['start_date'];
    $dueOk = $due && $due->format('Y-m-d') === $clean['due_date'];

    if (!$startOk) {
        $errors['start_date'] = 'Enter a valid start date.';
    }
    if (!$dueOk) {
        $errors['due_date'] = 'Enter a valid due date.';
    } elseif ($startOk && $due < $start) {
        $errors['due_date'] = 'Due date must be on or after the start date.';
    }

    return [$clean, $errors];
}

function save_project(?int $id, array $c, int $userId, bool $isAdmin = false): int
{
    $ownerId = $isAdmin && array_key_exists('owner_id', $c) ? (int) $c['owner_id'] : $userId;
    $values = [
        $c['name'],
        $c['client'],
        $c['status'],
        $c['priority'],
        $c['progress'],
        $c['budget'],
        $c['spent'],
        $c['start_date'],
        $c['due_date'],
        $c['notes'],
    ];

    if ($id) {
        if ($isAdmin && array_key_exists('owner_id', $c)) {
            q(
                'UPDATE projects SET owner_id=?, name=?, client=?, status=?, priority=?, progress=?, budget=?, spent=?, start_date=?, due_date=?, notes=? WHERE id=?',
                [$ownerId, ...$values, $id]
            );
        } else {
            q(
                'UPDATE projects SET name=?, client=?, status=?, priority=?, progress=?, budget=?, spent=?, start_date=?, due_date=?, notes=? WHERE id=?',
                [...$values, $id]
            );
        }
        return $id;
    }

    q(
        'INSERT INTO projects (owner_id, name, client, status, priority, progress, budget, spent, start_date, due_date, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$ownerId, ...$values]
    );
    return (int) db()->lastInsertId();
}

function update_project_status(int $id, string $status): void
{
    if (!isset(PROJECT_STATUSES[$status])) {
        return;
    }
    if ($status === 'completed') {
        q('UPDATE projects SET status = ?, progress = 100 WHERE id = ?', [$status, $id]);
    } else {
        q('UPDATE projects SET status = ? WHERE id = ?', [$status, $id]);
    }
}

function delete_project(int $id): void
{
    q('DELETE FROM projects WHERE id = ?', [$id]);
}

/* ---------- Users Management (Admin) ---------- */

function all_users_simple(): array
{
    return fetch_all('SELECT id, name, email, role, status FROM users ORDER BY name ASC');
}

function user_stats(): array
{
    $row = fetch_one(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admins,
                SUM(CASE WHEN role = 'member' AND status = 'active' THEN 1 ELSE 0 END) AS active_members,
                SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) AS suspended
         FROM users"
    ) ?? [];
    return [
        'total'          => (int) ($row['total'] ?? 0),
        'admins'         => (int) ($row['admins'] ?? 0),
        'active_members' => (int) ($row['active_members'] ?? 0),
        'suspended'      => (int) ($row['suspended'] ?? 0),
    ];
}

function list_users(array $f): array
{
    $where = [];
    $params = [];

    $term = mb_substr(trim((string) ($f['q'] ?? '')), 0, 80);
    if ($term !== '') {
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.job_title LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if (isset(USER_ROLES[$f['role'] ?? ''])) {
        $where[] = 'u.role = ?';
        $params[] = $f['role'];
    }
    if (isset(USER_STATUSES[$f['status'] ?? ''])) {
        $where[] = 'u.status = ?';
        $params[] = $f['status'];
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = (int) scalar('SELECT COUNT(*) FROM users u' . $whereSql, $params);
    $pages = max(1, (int) ceil($total / USERS_PER_PAGE));
    $page = min(max(1, (int) ($f['page'] ?? 1)), $pages);

    $rows = fetch_all(
        'SELECT u.id, u.name, u.email, u.role, u.status, u.job_title, u.phone, u.created_at, u.last_login_at,
                (SELECT COUNT(*) FROM projects p WHERE p.owner_id = u.id) AS project_count
         FROM users u'
        . $whereSql
        . ' ORDER BY u.role ASC, u.created_at DESC LIMIT ' . USERS_PER_PAGE . ' OFFSET ' . (($page - 1) * USERS_PER_PAGE),
        $params
    );

    return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

function count_active_admins(): int
{
    return (int) scalar("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'");
}

function create_user_by_admin(array $in): array
{
    $name = trim((string) ($in['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($in['email'] ?? '')));
    $password = (string) ($in['password'] ?? '');
    $role = isset(USER_ROLES[$in['role'] ?? '']) ? $in['role'] : 'member';
    $status = isset(USER_STATUSES[$in['status'] ?? '']) ? $in['status'] : 'active';
    $jobTitle = trim((string) ($in['job_title'] ?? ''));
    $phone = trim((string) ($in['phone'] ?? ''));

    $errors = [];
    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Name must be between 2 and 120 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } elseif (fetch_one('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]) !== null) {
        $errors[] = 'A user with that email already exists.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if (mb_strlen($jobTitle) > 120) {
        $errors[] = 'Job title must be 120 characters or fewer.';
    }
    if (mb_strlen($phone) > 40) {
        $errors[] = 'Phone number must be 40 characters or fewer.';
    }

    if ($errors !== []) {
        return [null, $errors];
    }

    q(
        'INSERT INTO users (name, email, password_hash, role, status, job_title, phone)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $status, $jobTitle, $phone]
    );
    $newId = (int) db()->lastInsertId();
    add_notification($newId, 'Welcome to Veloria', 'An administrator created your account. Explore your workspace.', 'success');
    return [$newId, []];
}

function update_user_by_admin(int $id, array $in, int $actingAdminId): array
{
    $target = find_user($id);
    if ($target === null) {
        return [false, ['User not found.']];
    }

    $name = trim((string) ($in['name'] ?? $target['name']));
    $email = mb_strtolower(trim((string) ($in['email'] ?? $target['email'])));
    $role = isset(USER_ROLES[$in['role'] ?? '']) ? $in['role'] : $target['role'];
    $status = isset(USER_STATUSES[$in['status'] ?? '']) ? $in['status'] : $target['status'];
    $jobTitle = trim((string) ($in['job_title'] ?? $target['job_title']));
    $phone = trim((string) ($in['phone'] ?? $target['phone']));
    $newPassword = (string) ($in['new_password'] ?? '');

    $errors = [];
    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors[] = 'Name must be between 2 and 120 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } else {
        $dupe = fetch_one('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1', [$email, $id]);
        if ($dupe !== null) {
            $errors[] = 'Another account already uses that email.';
        }
    }
    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if ($id === $actingAdminId && $status === 'suspended') {
        $errors[] = 'You cannot suspend your own account.';
    }
    if ($id === $actingAdminId && $role !== 'admin') {
        $errors[] = 'You cannot remove your own admin role.';
    }
    if ($target['role'] === 'admin' && $target['status'] === 'active' && ($role !== 'admin' || $status !== 'active') && count_active_admins() <= 1) {
        $errors[] = 'At least one active administrator account must remain.';
    }

    if ($errors !== []) {
        return [false, $errors];
    }

    q(
        'UPDATE users SET name = ?, email = ?, role = ?, status = ?, job_title = ?, phone = ? WHERE id = ?',
        [$name, $email, $role, $status, mb_substr($jobTitle, 0, 120), mb_substr($phone, 0, 40), $id]
    );
    if ($newPassword !== '') {
        change_password($id, $newPassword);
        add_notification($id, 'Password reset by admin', 'Your password was updated by an administrator.', 'warning');
    }
    if ($status === 'suspended') {
        revoke_user_tokens($id);
    }

    return [true, []];
}

function delete_user_by_admin(int $id, int $actingAdminId): ?string
{
    $target = find_user($id);
    if ($target === null) {
        return 'User not found.';
    }
    if ($id === $actingAdminId) {
        return 'You cannot delete your own account.';
    }
    if ($target['role'] === 'admin' && $target['status'] === 'active' && count_active_admins() <= 1) {
        return 'Cannot delete the last active administrator.';
    }
    q('DELETE FROM users WHERE id = ?', [$id]);
    return null;
}

function user_project_stats(int $userId): array
{
    $row = fetch_one(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                COALESCE(AVG(progress), 0) AS avg_progress
         FROM projects WHERE owner_id = ?",
        [$userId]
    ) ?? [];
    return [
        'total'        => (int) ($row['total'] ?? 0),
        'completed'    => (int) ($row['completed'] ?? 0),
        'avg_progress' => (int) round((float) ($row['avg_progress'] ?? 0)),
    ];
}

/* ---------- Notifications ---------- */

function notifications_for(int $userId, int $limit = 50, bool $unreadOnly = false): array
{
    $sql = 'SELECT id, title, body, type, is_read, created_at FROM notifications WHERE user_id = ?';
    if ($unreadOnly) {
        $sql .= ' AND is_read = 0';
    }
    $sql .= ' ORDER BY created_at DESC LIMIT ' . max(1, $limit);
    return fetch_all($sql, [$userId]);
}

function unread_count(int $userId): int
{
    return (int) scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

function mark_all_read(int $userId): void
{
    q('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
}

function mark_notification_read(int $userId, int $notifId): void
{
    q('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$notifId, $userId]);
}

function delete_notification(int $userId, int $notifId): void
{
    q('DELETE FROM notifications WHERE id = ? AND user_id = ?', [$notifId, $userId]);
}

function clear_read_notifications(int $userId): void
{
    q('DELETE FROM notifications WHERE user_id = ? AND is_read = 1', [$userId]);
}

function add_notification(int $userId, string $title, string $body, string $type = 'info'): void
{
    q('INSERT INTO notifications (user_id, title, body, type) VALUES (?, ?, ?, ?)', [
        $userId,
        mb_substr($title, 0, 150),
        mb_substr($body, 0, 500),
        in_array($type, ['info', 'success', 'warning', 'danger'], true) ? $type : 'info',
    ]);
}

function notify_admins(string $title, string $body, string $type = 'info'): void
{
    $admins = fetch_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'");
    foreach ($admins as $a) {
        add_notification((int) $a['id'], $title, $body, $type);
    }
}

/* ---------- Profile ---------- */

function update_profile(int $userId, string $name, string $jobTitle = '', string $phone = ''): void
{
    q(
        'UPDATE users SET name = ?, job_title = ?, phone = ? WHERE id = ?',
        [$name, mb_substr($jobTitle, 0, 120), mb_substr($phone, 0, 40), $userId]
    );
}

function change_password(int $userId, string $newPassword): void
{
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    q('DELETE FROM remember_tokens WHERE user_id = ?', [$userId]);
}
