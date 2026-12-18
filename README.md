# Veloria

A modern, animated analytics & project management workspace built with **plain HTML5, CSS3, Vanilla JavaScript, PHP 8+, and MySQL** (no Bootstrap, no heavy frameworks).
Includes separate **User & Admin login portals**, **self-service Create Account (Sign up)**, **Password Reset Requests**, **Admin Control Center & User Management**, **Projects with priority/detail view/CSV export**, **Notifications inbox**, **Profile & session management**, and a smooth custom animation engine with **optional GSAP & Chart.js enhancement (plus pure JS/Canvas offline fallbacks)**.

## Default Accounts (seeded by `database/schema.sql`)

| Role | Portal URL | Email | Password |
|---|---|---|---|
| **Admin** | `public/admin-login.php` | `admin@veloria.local` | `Admin@1234` |
| **Member (User)** | `public/login.php` | `alex@veloria.local` | `User@1234` |
| **Member (User)** | `public/login.php` | `maya@veloria.local` | `User@1234` |

> **Important:** Change these passwords and set `'demo_hints' => false` in `app/config.php` before deploying to production.

## Key Features

- **Separate Authentication Portals:**
  - **User Sign In (`login.php`):** Restricted to `member` accounts; redirects to the member workspace dashboard.
  - **Admin Portal (`admin-login.php`):** Restricted to `admin` accounts; distinct amber/emerald theme; redirects to Admin Control Center.
  - **Create Account (`register.php`):** Public signup always creates a standard `member` account, with live password strength meter, requirement checklist, validation, welcome notification, and admin alert.
  - **Password Reset Request (`forgot-password.php`):** Sends a real alert notification to administrators (no SMTP required for local WAMP/XAMPP).
- **Security:** `password_hash` / `password_verify` (bcrypt), session-ID regeneration, selector/validator remember-me tokens, per-portal sign-in throttling, account suspension enforcement, CSRF tokens on every POST form, formula-safe CSV export, strict CSP & HTTP-only cookies, output escaping, PHP 8.0+ compatible.
- **Admin Control Center (`admin.php`) & User Management (`users.php`):**
  - Search, filter by role/status, pagination, add user, edit user (role, status, title, phone, password reset), suspend/activate toggle, delete user (self-protection & last-admin guard), user role chart, global audit log, and **monthly revenue metric editor**.
- **Dashboard (`dashboard.php`):**
  - Role-aware metrics, animated counters, **12M / 6M** revenue trend chart toggle, project status doughnut, priority-tagged upcoming deadlines, activity timeline.
- **Projects (`projects.php`, `project-form.php`, `project-view.php`):**
  - Search, status filter, priority filter (`low`/`medium`/`high`/`urgent`), sorting, pagination, owner assignment (admin), dedicated detail view with quick status buttons, budget utilization, edit, animated delete modal, and **CSV Export (`export.php`)**.
- **Notifications (`notifications.php`):** Filter (`All` / `Unread`), single mark-as-read, delete individual, mark all read, clear read.
- **Profile & Security (`profile.php`):** Edit display name, job title, phone; change password with live strength meter; view personal project stats; view & revoke active remember-me sessions.
- **Pure CSS + Vanilla JS Animation Engine (works offline!):**
  - Interactive particle constellation canvas on auth pages, orbiting loader splash, 3D tilt KPI cards with cursor spotlight glow, button ripples, shimmer progress bars, staggered row entrances, custom animated confirmation modal, toast progress timer, `Ctrl+K` / `/` quick search shortcut, dark/light theme toggle, and full `prefers-reduced-motion` support.

## Folder Structure

```text
veloria/
├── app/
│   ├── config.php         Database, demo hints & app settings
│   ├── bootstrap.php      Session, CSP headers, helpers, error handler
│   ├── db.php             PDO connection & prepared statement helpers
│   ├── auth.php           Login, role portals, signup, remember-me, logout
│   ├── data.php           Projects, users, metrics, notifications, exports
│   └── layout.php         Role-aware shell, auth visuals, modal, toasts
├── database/
│   └── schema.sql         Schema + seeded Admin/Users + sample data
├── scripts/
│   └── create_admin.php   CLI tool to create admin or member accounts
├── public/                Web root
│   ├── index.php, login.php, admin-login.php, register.php, forgot-password.php, logout.php
│   ├── dashboard.php, admin.php, users.php
│   ├── projects.php, project-form.php, project-view.php, export.php
│   ├── notifications.php, profile.php
│   ├── .htaccess
│   └── assets/css/app.css, assets/js/*.js
└── docs/SETUP.md          Step-by-step WAMP / XAMPP setup & test checklist
```

## Quick Start (WAMP / XAMPP)

1. Copy the `veloria` folder into `C:\wamp64\www\` (or `C:\xampp\htdocs\`).
2. Start **Apache** and **MySQL**.
3. Import `database/schema.sql` in `http://localhost/phpmyadmin`.
4. Check `app/config.php` matches your MySQL credentials (default: `root`, empty password).
5. Open `http://localhost/veloria/public/` in your browser.
   - Sign in as a **User** (`alex@veloria.local` / `User@1234`), **Create Account**, or switch to the **Admin** tab (`admin@veloria.local` / `Admin@1234`).
   - Quick CLI alternative: `php scripts/create_admin.php "Name" email@example.com "Password123" admin`


#Author

Chandrakuamr vishanan ( SLIATE )
