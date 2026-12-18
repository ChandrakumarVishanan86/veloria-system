<?php
require __DIR__ . '/../app/bootstrap.php';

$user = require_login();
$type = (string) ($_GET['type'] ?? 'projects');

if ($type === 'users') {
    if (!is_admin($user)) {
        render_error_page('Admin access required', 'Only administrators can export user records.', 403);
        exit;
    }
    $rows = fetch_all(
        'SELECT id, name, email, role, status, job_title, phone, created_at, last_login_at FROM users ORDER BY id ASC'
    );
    log_activity((int) $user['id'], 'Exported CSV', 'Users directory (' . count($rows) . ' rows)');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="veloria-users-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Name', 'Email', 'Role', 'Status', 'Job Title', 'Phone', 'Joined', 'Last Login']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            csv_safe($r['name']),
            csv_safe($r['email']),
            $r['role'],
            $r['status'],
            csv_safe($r['job_title']),
            csv_safe($r['phone']),
            $r['created_at'],
            $r['last_login_at'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

// Default: projects export (admins get all projects, members get their own).
$ownerFilter = is_admin($user) ? null : (int) $user['id'];
$rows = all_projects_for_export($ownerFilter);
log_activity((int) $user['id'], 'Exported CSV', 'Projects report (' . count($rows) . ' rows)');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="veloria-projects-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['ID', 'Project Name', 'Client', 'Owner', 'Status', 'Priority', 'Progress (%)', 'Budget (USD)', 'Spent (USD)', 'Start Date', 'Due Date']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['id'],
        csv_safe($r['name']),
        csv_safe($r['client']),
        csv_safe($r['owner_name']),
        PROJECT_STATUSES[$r['status']] ?? $r['status'],
        PROJECT_PRIORITIES[$r['priority']] ?? $r['priority'],
        $r['progress'],
        $r['budget'],
        $r['spent'],
        $r['start_date'],
        $r['due_date'],
    ]);
}
fclose($out);
exit;
