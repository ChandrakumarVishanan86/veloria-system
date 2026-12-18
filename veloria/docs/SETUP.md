# Veloria: WAMP / XAMPP Setup & Test Checklist

## 1. Requirements

- WAMP or XAMPP (Windows) with Apache 2.4, **PHP 8.0 or newer**, and **MySQL 8.0 or MariaDB 10.5+**.
- Internet is optional: Google Fonts, Font Awesome, GSAP and Chart.js load from CDNs when online, while core animations and charts fall back to built-in pure CSS, Vanilla JS, and HTML5 Canvas offline.

## 2. Install & Database Setup

1. Unzip `veloria.zip` and place the inner `veloria` folder at:
   - WAMP: `C:\wamp64\www\veloria`
   - XAMPP: `C:\xampp\htdocs\veloria`
2. Start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin` -> **Import** -> select `veloria/database/schema.sql` -> click **Go**.
   This creates the database, all tables, sample projects, metrics, notifications, activities, **1 Admin** and **2 Member accounts**.
4. Verify `veloria/app/config.php` (`user: root`, `pass: ''` by default).

## 3. Default Seeded Login Credentials

| Account | Portal | Email | Password |
|---|---|---|---|
| Veloria Admin | `admin-login.php` | `admin@veloria.local` | `Admin@1234` |
| Alex Rivera | `login.php` | `alex@veloria.local` | `User@1234` |
| Maya Nair | `login.php` | `maya@veloria.local` | `User@1234` |

To add extra accounts from CLI:

```bash
php scripts/create_admin.php "Full Name" user@example.com "StrongPass1" admin
php scripts/create_admin.php "Member Name" member@example.com "StrongPass1" member
```

## 4. Open the App

Visit `http://localhost/veloria/public/` (or run PHP built-in server: `php -S localhost:8000 -t public` inside `veloria/`).

## 5. Verification Checklist

### Authentication & Portals
- [ ] **User Sign In (`login.php`):** `alex@veloria.local` / `User@1234` opens `dashboard.php` with only Alex's projects.
- [ ] Admin email on `login.php` instructs you to use the Admin Portal.
- [ ] **Admin Sign In (`admin-login.php`):** `admin@veloria.local` / `Admin@1234` opens `admin.php` Control Center.
- [ ] Member email on `admin-login.php` is denied with an access message.
- [ ] **Create Account (`register.php`):** Live password strength meter updates, rejects duplicate emails, creates a `member` account, notifies admins, and signs in.
- [ ] **Forgot Password (`forgot-password.php`):** Sends a password reset request notification to active admins.
- [ ] Suspended user cannot sign in and active sessions are invalidated.

### Admin & Users Management
- [ ] `admin.php` shows totals, recent users, role chart, global audit log, and monthly revenue metric form.
- [ ] `users.php` supports search, role/status filter, add user, edit user, password reset, suspend/activate toggle, and delete (cannot suspend/delete yourself or the last active admin).
- [ ] `export.php?type=users` and `export.php?type=projects` download valid CSV files.

### Projects, Notifications & Profile
- [ ] Priority badges (`low`, `medium`, `high`, `urgent`) display and filter correctly.
- [ ] `project-view.php` shows budget summary, notes, and quick status buttons.
- [ ] `notifications.php` filters All/Unread, marks single read, deletes single, marks all read, clears read.
- [ ] `profile.php` updates display name, job title, phone, password (with strength meter), and revokes remembered devices.
- [ ] Custom animated confirmation modal replaces native browser alerts.
- [ ] `Ctrl+K` or `/` focuses the top search bar.
