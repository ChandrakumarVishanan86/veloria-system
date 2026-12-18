<?php
/**
 * Shared layout: document head, app shell (role-aware sidebar + top bar),
 * custom animated confirm modal, toasts, and error page.
 */

const MEMBER_NAV_ITEMS = [
    'dashboard'     => ['label' => 'Dashboard',     'href' => 'dashboard.php',     'icon' => 'fa-solid fa-chart-pie'],
    'projects'      => ['label' => 'Projects',      'href' => 'projects.php',      'icon' => 'fa-solid fa-diagram-project'],
    'notifications' => ['label' => 'Notifications', 'href' => 'notifications.php', 'icon' => 'fa-regular fa-bell'],
    'profile'       => ['label' => 'Profile',       'href' => 'profile.php',       'icon' => 'fa-regular fa-user'],
];

const ADMIN_NAV_ITEMS = [
    'admin'         => ['label' => 'Admin Panel',   'href' => 'admin.php',         'icon' => 'fa-solid fa-shield-halved'],
    'users'         => ['label' => 'Users',         'href' => 'users.php',         'icon' => 'fa-solid fa-users'],
];

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $letters = array_map(fn($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));
    return implode('', $letters) ?: 'U';
}

function logo_svg(string $id = 'vlg'): string
{
    $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?: 'vlg';
    return '<svg class="logo-mark" viewBox="0 0 40 40" aria-hidden="true" focusable="false">'
        . '<defs><linearGradient id="' . $safeId . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#7c5cff"/>'
        . '<stop offset="1" stop-color="#22d3ee"/></linearGradient></defs>'
        . '<rect x="3" y="3" width="34" height="34" rx="11" fill="url(#' . $safeId . ')"/>'
        . '<path d="M11 13 L20 29 L29 13" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
}

function status_pill(string $status): string
{
    return '<span class="pill pill-' . e($status) . '"><span class="pill-dot"></span>'
        . e(PROJECT_STATUSES[$status] ?? $status) . '</span>';
}

function priority_pill(string $priority): string
{
    $icons = [
        'low'    => 'fa-angle-down',
        'medium' => 'fa-minus',
        'high'   => 'fa-angle-up',
        'urgent' => 'fa-fire',
    ];
    $icon = $icons[$priority] ?? 'fa-minus';
    return '<span class="prio prio-' . e($priority) . '"><i class="fa-solid ' . $icon . '" aria-hidden="true"></i> '
        . e(PROJECT_PRIORITIES[$priority] ?? ucfirst($priority)) . '</span>';
}

function role_badge(string $role): string
{
    $label = $role === 'admin' ? 'Admin' : 'Member';
    $icon = $role === 'admin' ? 'fa-shield-halved' : 'fa-user';
    return '<span class="role-badge role-' . e($role) . '"><i class="fa-solid ' . $icon . '" aria-hidden="true"></i> ' . $label . '</span>';
}

function user_status_pill(string $status): string
{
    return '<span class="pill pill-user-' . e($status) . '"><span class="pill-dot"></span>'
        . e(USER_STATUSES[$status] ?? ucfirst($status)) . '</span>';
}

function page_head(string $eyebrow, string $title, string $subtitle = '', string $actions = ''): void
{
    echo '<header class="page-head reveal"><div>'
        . '<p class="eyebrow">' . e($eyebrow) . '</p>'
        . '<h1>' . e($title) . '</h1>'
        . ($subtitle !== '' ? '<p class="muted">' . e($subtitle) . '</p>' : '')
        . '</div>' . ($actions !== '' ? '<div class="page-actions">' . $actions . '</div>' : '') . '</header>';
}

function render_head(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="dark light">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · <?= e(config('app_name')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
  <script src="<?= e(url('assets/js/theme-init.js')) ?>"></script>
</head>
    <?php
}

function render_toasts(): void
{
    $icons = ['success' => 'fa-circle-check', 'error' => 'fa-circle-exclamation', 'info' => 'fa-circle-info'];
    echo '<div class="toast-stack" aria-live="polite">';
    foreach (take_flashes() as $f) {
        $type = array_key_exists($f['type'], $icons) ? $f['type'] : 'info';
        echo '<div class="toast toast-' . e($type) . '" role="status">'
            . '<i class="fa-solid ' . $icons[$type] . '" aria-hidden="true"></i>'
            . '<span>' . e($f['message']) . '</span>'
            . '<button type="button" class="toast-close" aria-label="Dismiss notification"><i class="fa-solid fa-xmark"></i></button>'
            . '<div class="toast-progress" aria-hidden="true"></div>'
            . '</div>';
    }
    echo '</div>';
}

function render_confirm_modal(): void
{
    ?>
<div class="modal-backdrop" id="confirmModal" aria-hidden="true">
  <div class="modal-card glass" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmDesc">
    <div class="modal-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></div>
    <h2 id="confirmTitle">Please confirm</h2>
    <p class="muted" id="confirmDesc">Are you sure you want to continue?</p>
    <div class="modal-actions">
      <button type="button" class="btn btn-ghost" data-confirm-cancel>Cancel</button>
      <button type="button" class="btn btn-danger" data-confirm-ok><i class="fa-solid fa-check" aria-hidden="true"></i> Confirm</button>
    </div>
  </div>
</div>
    <?php
}

function render_shell_start(array $user, string $active): void
{
    $unread = unread_count((int) $user['id']);
    $admin = is_admin($user);
    ?>
<body class="app-body">
<div class="bg-orbs" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span><span class="orb orb-3"></span></div>
<div class="bg-grid" aria-hidden="true"></div>
<div class="page-loader" id="pageLoader" aria-hidden="true">
  <div class="loader-orbit"><div class="loader-mark">V</div></div>
  <div class="loader-bar"><span></span></div>
  <p class="loader-text">Launching Veloria</p>
</div>

<div class="app-shell">
  <aside class="sidebar glass" id="sidebar" aria-label="Main navigation">
    <a class="brand" href="<?= e(url($admin ? 'admin.php' : 'dashboard.php')) ?>">
      <?= logo_svg('vlg-nav') ?>
      <span><?= e(config('app_name')) ?></span>
    </a>

    <p class="nav-label">Workspace</p>
    <nav>
      <ul class="nav-list">
        <?php foreach (MEMBER_NAV_ITEMS as $key => $item): $on = $key === $active; ?>
          <li>
            <a class="nav-link<?= $on ? ' is-active' : '' ?>" href="<?= e(url($item['href'])) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
              <i class="<?= e($item['icon']) ?>" aria-hidden="true"></i>
              <span><?= e($item['label']) ?></span>
              <?php if ($key === 'notifications' && $unread > 0): ?><b class="nav-badge"><?= $unread ?></b><?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>

      <?php if ($admin): ?>
        <p class="nav-label nav-label-admin">Administration</p>
        <ul class="nav-list">
          <?php foreach (ADMIN_NAV_ITEMS as $key => $item): $on = $key === $active; ?>
            <li>
              <a class="nav-link<?= $on ? ' is-active' : '' ?>" href="<?= e(url($item['href'])) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
                <i class="<?= e($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= e($item['label']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
          <li>
            <a class="nav-link" href="<?= e(url('export.php?type=projects')) ?>">
              <i class="fa-solid fa-file-csv" aria-hidden="true"></i>
              <span>Export CSV</span>
            </a>
          </li>
        </ul>
      <?php endif; ?>
    </nav>

    <div class="sidebar-foot glass-soft">
      <i class="fa-solid <?= $admin ? 'fa-shield-halved' : 'fa-lock' ?>" aria-hidden="true"></i>
      <div>
        <strong><?= $admin ? 'Admin session' : 'Member session' ?></strong>
        <p>Encrypted password hash, CSRF &amp; HTTP-only session active.</p>
      </div>
    </div>
  </aside>
  <div class="nav-overlay" data-nav-close></div>

  <div class="main">
    <header class="topbar glass">
      <button type="button" class="icon-btn menu-btn" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Open navigation">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
      <form class="search" action="<?= e(url('projects.php')) ?>" method="get" role="search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" maxlength="80" data-global-search
               placeholder="Search projects or clients..." aria-label="Search projects or clients">
        <kbd class="search-kbd" aria-hidden="true">Ctrl K</kbd>
      </form>
      <div class="top-actions">
        <span class="top-role-hide"><?= role_badge($user['role']) ?></span>
        <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch theme">
          <i class="fa-solid fa-moon" aria-hidden="true"></i><i class="fa-solid fa-sun" aria-hidden="true"></i>
        </button>
        <a class="icon-btn" href="<?= e(url('notifications.php')) ?>" aria-label="Notifications, <?= $unread ?> unread">
          <i class="fa-regular fa-bell" aria-hidden="true"></i>
          <?php if ($unread > 0): ?><span class="dot-badge"><?= min($unread, 9) ?><?= $unread > 9 ? '+' : '' ?></span><?php endif; ?>
        </a>
        <details class="profile-menu">
          <summary class="avatar<?= $admin ? ' avatar-admin' : '' ?>" aria-label="Account menu"><?= e(initials($user['name'])) ?></summary>
          <div class="menu-panel glass">
            <div class="menu-who">
              <strong><?= e($user['name']) ?></strong>
              <span><?= e($user['email']) ?></span>
              <div class="menu-role"><?= role_badge($user['role']) ?></div>
            </div>
            <a href="<?= e(url('profile.php')) ?>"><i class="fa-regular fa-user" aria-hidden="true"></i> Profile and security</a>
            <a href="<?= e(url('notifications.php')) ?>"><i class="fa-regular fa-bell" aria-hidden="true"></i> Notifications</a>
            <?php if ($admin): ?>
              <a href="<?= e(url('admin.php')) ?>"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Admin control panel</a>
              <a href="<?= e(url('users.php')) ?>"><i class="fa-solid fa-users" aria-hidden="true"></i> Manage users</a>
            <?php endif; ?>
            <form method="post" action="<?= e(url('logout.php')) ?>">
              <?= csrf_field() ?>
              <button type="submit" class="menu-danger"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Sign out</button>
            </form>
          </div>
        </details>
      </div>
    </header>

    <main class="content" id="main">
    <?php
}

function render_shell_end(array $scripts = []): void
{
    echo '</main></div></div>';
    render_confirm_modal();
    render_toasts();
    echo '<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>';
    foreach ($scripts as $src) {
        echo '<script src="' . e($src) . '" defer></script>';
    }
    echo '<script src="' . e(url('assets/js/app.js')) . '" defer></script></body></html>';
}

function render_auth_visual(string $mode = 'user'): void
{
    $isAdminMode = $mode === 'admin';
    $eyebrow = $isAdminMode ? 'Administrator Portal' : ($mode === 'register' ? 'Join Veloria' : 'Veloria Workspace');
    $heading = $isAdminMode
        ? 'Command the entire <span class="grad-text-admin">workspace.</span>'
        : ($mode === 'register'
            ? 'Build smarter from <span class="grad-text">day one.</span>'
            : 'Shape the work that <span class="grad-text">shapes you.</span>');
    $sub = $isAdminMode
        ? 'Manage users, permissions, revenue metrics, security alerts and project portfolios.'
        : ($mode === 'register'
            ? 'Create your free member account in seconds and start tracking projects with clarity.'
            : 'Track projects, budgets, deadlines and live team analytics in one calm, animated place.');
    $chip1 = $isAdminMode
        ? '<i class="fa-solid fa-users"></i><span>Role-based <strong>Access</strong></span>'
        : '<i class="fa-solid fa-arrow-trend-up"></i><span>Revenue <strong>+11.7%</strong></span>';
    $chip2 = $isAdminMode
        ? '<i class="fa-solid fa-shield-halved"></i><span><strong>Admin</strong> Control</span>'
        : '<i class="fa-solid fa-bolt"></i><span><strong>Live</strong> Analytics</span>';
    $chip3 = $isAdminMode
        ? '<i class="fa-solid fa-chart-line"></i><span>Global <strong>Audit Log</strong></span>'
        : '<i class="fa-solid fa-lock"></i><span><strong>bcrypt</strong> Secured</span>';
    ?>
  <section class="auth-visual" aria-hidden="true">
    <div class="visual-stage">
      <div class="orbit-ring orbit-ring-1"></div>
      <div class="orbit-ring orbit-ring-2"></div>
      <div class="crystal-wrap">
        <svg class="crystal<?= $isAdminMode ? ' crystal-admin' : '' ?>" viewBox="0 0 320 320" focusable="false">
          <defs>
            <?php if ($isAdminMode): ?>
              <linearGradient id="gTop" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fde68a"/><stop offset="1" stop-color="#f59e0b"/></linearGradient>
              <linearGradient id="gLeft" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7c3aed"/><stop offset="1" stop-color="#1e1b4b"/></linearGradient>
              <linearGradient id="gRight" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#10b981"/><stop offset="1" stop-color="#0f766e"/></linearGradient>
            <?php else: ?>
              <linearGradient id="gTop" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e9ddff"/><stop offset="1" stop-color="#7c5cff"/></linearGradient>
              <linearGradient id="gLeft" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7c3aed"/><stop offset="1" stop-color="#2e1065"/></linearGradient>
              <linearGradient id="gRight" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#22d3ee"/><stop offset="1" stop-color="#3730a3"/></linearGradient>
            <?php endif; ?>
            <filter id="glow" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="8" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
          </defs>
          <ellipse cx="160" cy="300" rx="120" ry="14" fill="<?= $isAdminMode ? '#f59e0b' : '#7c5cff' ?>" opacity=".28" filter="url(#glow)"/>
          <polygon points="160,50 262,108 160,166 58,108" fill="url(#gTop)" opacity=".96"/>
          <polygon points="58,108 160,166 160,286 58,228" fill="url(#gLeft)" opacity=".92"/>
          <polygon points="160,166 262,108 262,228 160,286" fill="url(#gRight)" opacity=".88"/>
          <g class="slats" stroke="#ffffff" stroke-opacity=".45" stroke-width="2" fill="none">
            <path d="M88 150 L160 190 L160 204 L88 164 Z" fill="#ffffff" fill-opacity=".18"/>
            <path d="M88 178 L160 218 L160 232 L88 192 Z" fill="#ffffff" fill-opacity=".14"/>
            <path d="M190 190 L232 166 L232 180 L190 204 Z" fill="#ffffff" fill-opacity=".22"/>
            <path d="M190 214 L232 190 L232 204 L190 228 Z" fill="#ffffff" fill-opacity=".16"/>
            <path d="M160 92 L200 114 L160 136 L120 114 Z" fill="#ffffff" fill-opacity=".12"/>
          </g>
        </svg>
      </div>
      <div class="float-chip chip-a glass"><?= $chip1 ?></div>
      <div class="float-chip chip-b glass"><?= $chip2 ?></div>
      <div class="float-chip chip-c glass"><?= $chip3 ?></div>
    </div>
    <div class="auth-copy">
      <p class="eyebrow"><?= e($eyebrow) ?></p>
      <h2><?= $heading ?></h2>
      <p class="muted"><?= e($sub) ?></p>
    </div>
  </section>
    <?php
}

function render_auth_switcher(string $active): void
{
    $allowReg = (bool) config('allow_registration', true);
    ?>
    <nav class="auth-switch" aria-label="Authentication portal">
      <a href="<?= e(url('login.php')) ?>" class="auth-tab<?= $active === 'user' ? ' is-active' : '' ?>"<?= $active === 'user' ? ' aria-current="page"' : '' ?>>
        <i class="fa-regular fa-user" aria-hidden="true"></i> User
      </a>
      <a href="<?= e(url('admin-login.php')) ?>" class="auth-tab auth-tab-admin<?= $active === 'admin' ? ' is-active' : '' ?>"<?= $active === 'admin' ? ' aria-current="page"' : '' ?>>
        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Admin
      </a>
      <?php if ($allowReg): ?>
        <a href="<?= e(url('register.php')) ?>" class="auth-tab<?= $active === 'register' ? ' is-active' : '' ?>"<?= $active === 'register' ? ' aria-current="page"' : '' ?>>
          <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Sign up
        </a>
      <?php endif; ?>
    </nav>
    <?php
}

function render_error_page(string $title, string $message, int $code = 500): void
{
    if (!headers_sent()) {
        http_response_code($code);
    }
    $home = current_user() ? (is_admin(current_user()) ? 'admin.php' : 'dashboard.php') : 'login.php';
    echo '<!DOCTYPE html><html lang="en" data-theme="dark"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . ' · ' . e(config('app_name')) . '</title>'
        . '<link rel="stylesheet" href="' . e(url('assets/css/app.css')) . '">'
        . '<script src="' . e(url('assets/js/theme-init.js')) . '"></script></head>'
        . '<body class="auth-body"><div class="bg-orbs" aria-hidden="true"><span class="orb orb-1"></span><span class="orb orb-2"></span></div>'
        . '<main class="error-card glass">'
        . '<p class="eyebrow">Error ' . (int) $code . '</p>'
        . '<h1>' . e($title) . '</h1>'
        . '<p class="muted">' . e($message) . '</p>'
        . '<a class="btn btn-primary" href="' . e(url($home)) . '">Go back home</a>'
        . '</main></body></html>';
}
