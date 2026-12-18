-- ============================================================================
-- Veloria database schema and sample data
-- MySQL 8.0+ / MariaDB 10.5+ (WAMP / XAMPP default is fine)
--
-- Import with phpMyAdmin (Import tab) or:
--   mysql -u root -p < database/schema.sql
--
-- Default accounts created for local testing (CHANGE PASSWORDS IN PRODUCTION!):
--   Admin  -> admin@veloria.local  /  Admin@1234
--   Member -> alex@veloria.local   /  User@1234
--   Member -> maya@veloria.local   /  User@1234
-- ============================================================================

CREATE DATABASE IF NOT EXISTS veloria CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE veloria;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS remember_tokens;
DROP TABLE IF EXISTS activities;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS monthly_metrics;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120)  NOT NULL,
    email         VARCHAR(190)  NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('admin', 'member') NOT NULL DEFAULT 'member',
    status        ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    job_title     VARCHAR(120)  NOT NULL DEFAULT '',
    phone         VARCHAR(40)   NOT NULL DEFAULT '',
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at DATETIME      NULL,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_status (role, status)
) ENGINE = InnoDB;

CREATE TABLE remember_tokens (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    selector   CHAR(24)     NOT NULL,
    token_hash CHAR(64)     NOT NULL,
    expires_at DATETIME     NOT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_remember_selector (selector),
    KEY idx_remember_expires (expires_at),
    CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE projects (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id    INT UNSIGNED  NULL,
    name        VARCHAR(120)  NOT NULL,
    client      VARCHAR(120)  NOT NULL DEFAULT '',
    status      ENUM('planning', 'active', 'on_hold', 'completed') NOT NULL DEFAULT 'planning',
    priority    ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    progress    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    budget      DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    spent       DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    start_date  DATE          NOT NULL,
    due_date    DATE          NOT NULL,
    notes       TEXT          NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_projects_status (status),
    KEY idx_projects_priority (priority),
    KEY idx_projects_due (due_date),
    KEY idx_projects_owner (owner_id),
    CONSTRAINT chk_projects_progress CHECK (progress <= 100),
    CONSTRAINT fk_projects_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB;

CREATE TABLE activities (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    action     VARCHAR(120) NOT NULL,
    subject    VARCHAR(190) NOT NULL DEFAULT '',
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activities_user (user_id, created_at),
    KEY idx_activities_created (created_at),
    CONSTRAINT fk_activities_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE notifications (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    title      VARCHAR(150) NOT NULL,
    body       VARCHAR(500) NOT NULL DEFAULT '',
    type       ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notifications_user (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE monthly_metrics (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    month_start DATE          NOT NULL,
    revenue     DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    new_clients INT UNSIGNED  NOT NULL DEFAULT 0,
    orders      INT UNSIGNED  NOT NULL DEFAULT 0,
    UNIQUE KEY uq_metrics_month (month_start)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------------
-- Seeded Users (bcrypt hashes generated via PHP password_hash PASSWORD_DEFAULT)
--   Admin:  admin@veloria.local  /  Admin@1234
--   Member: alex@veloria.local   /  User@1234
--   Member: maya@veloria.local   /  User@1234
-- ---------------------------------------------------------------------------

INSERT INTO users (id, name, email, password_hash, role, status, job_title, phone, created_at, last_login_at) VALUES
(1, 'Veloria Admin', 'admin@veloria.local', '$2y$10$npG52mB.Dig.H.zYngF6XOxrbahN2pMhFDDtOG0X2GRDl/B0JXggW', 'admin',  'active', 'Workspace Administrator', '+94 77 100 0001', '2026-01-05 09:00:00', '2026-12-18 14:20:00'),
(2, 'Alex Rivera',   'alex@veloria.local',  '$2y$10$ZWb4JjvhVqL30Rbavj4IROrt9Ynj0W6FMkh.w0NA0eX1oS/pi08Zq', 'member', 'active', 'Lead Product Manager',    '+94 77 200 0002', '2026-02-12 10:30:00', '2026-12-18 11:05:00'),
(3, 'Maya Nair',     'maya@veloria.local',  '$2y$10$uPgA6Dmk7VkMp1kj9Wo4u.2W7Cmo1CQfwRfuCko1U9dOT8xDYFTni', 'member', 'active', 'Senior Project Engineer', '+94 77 300 0003', '2026-03-18 15:45:00', '2026-12-17 18:40:00');

-- ---------------------------------------------------------------------------
-- Sample metrics (fictional figures, for demonstration only)
-- ---------------------------------------------------------------------------

INSERT INTO monthly_metrics (month_start, revenue, new_clients, orders) VALUES
('2026-01-01', 41200.00,  8, 112),
('2026-02-01', 44850.00,  9, 121),
('2026-03-01', 39800.00,  6, 104),
('2026-04-01', 52300.00, 12, 138),
('2026-05-01', 58100.00, 11, 149),
('2026-06-01', 61250.00, 14, 157),
('2026-07-01', 57400.00,  7, 143),
('2026-08-01', 63900.00, 13, 166),
('2026-09-01', 66750.00, 15, 171),
('2026-10-01', 62400.00, 10, 158),
('2026-11-01', 70100.00, 16, 182),
('2026-12-01', 78300.00, 18, 199);

-- ---------------------------------------------------------------------------
-- Sample projects (assigned across seeded users)
-- ---------------------------------------------------------------------------

INSERT INTO projects (owner_id, name, client, status, priority, progress, budget, spent, start_date, due_date, notes) VALUES
(2, 'Atlas Analytics Platform',  'Northwind Labs',    'active',    'high',   72, 85000.00,  61200.00, '2026-03-01', '2027-01-30', 'Core data pipeline and reporting layer with scheduled exports.'),
(2, 'Mobile Banking Redesign',   'Crescent Bank',     'active',    'urgent', 45, 120000.00, 52000.00, '2026-05-10', '2027-02-28', 'Biometric sign-in and new card dashboard UI.'),
(3, 'Retail Insights Dashboard', 'Maple and Co.',     'planning',  'medium', 10, 32000.00,  2400.00,  '2026-12-01', '2027-03-15', 'Discovery phase with store managers.'),
(3, 'Fleet Tracking Portal',     'Oceanic Logistics', 'on_hold',   'low',    38, 64000.00,  24500.00, '2026-02-15', '2027-01-10', 'Paused pending GPS hardware delivery.'),
(2, 'Brand Identity Refresh',    'Lumen Studio',      'completed', 'medium', 100, 18000.00, 17250.00, '2026-06-01', '2026-10-30', 'Final logo suite and style guide delivered.'),
(3, 'Customer Portal v2',        'Helix Health',      'active',    'urgent', 88, 47000.00,  41000.00, '2026-04-01', '2026-12-30', 'Final UAT in progress with QA team.'),
(1, 'Warehouse Automation',      'Titan Freight',     'planning',  'high',   5, 150000.00,  0.00,     '2027-01-05', '2027-08-31', 'Architecture blueprint approved.'),
(2, 'Payments Gateway Upgrade',  'Nimbus Pay',        'completed', 'high',   100, 73000.00, 70400.00, '2026-01-12', '2026-09-18', 'Zero-downtime migration completed.'),
(3, 'Learning Hub LMS',          'Aurora Academy',    'active',    'medium', 60, 39000.00,  22800.00, '2026-07-01', '2027-02-14', 'Video streaming modules live on staging.'),
(1, 'Internal HR Suite',         'Vertex Group',      'on_hold',   'low',    25, 56000.00,  12000.00, '2026-08-03', '2027-04-20', 'Waiting on legal review for payroll specs.');

-- ---------------------------------------------------------------------------
-- Sample notifications & activity feed
-- ---------------------------------------------------------------------------

INSERT INTO notifications (user_id, title, body, type, is_read, created_at) VALUES
(1, 'Welcome to Veloria Admin', 'Administrator console is active with 3 users and 10 projects.', 'success', 0, '2026-12-18 10:00:00'),
(1, 'Deadline approaching',     'Customer Portal v2 is due on 30 Dec 2026 (88% complete).',     'warning', 0, '2026-12-18 11:30:00'),
(1, 'New member onboarded',     'Maya Nair joined the workspace as Senior Project Engineer.',   'info',    1, '2026-12-17 15:00:00'),
(2, 'Welcome to Veloria',       'You have 4 assigned projects ready to track.',                 'success', 0, '2026-12-18 09:15:00'),
(2, 'Priority alert',           'Mobile Banking Redesign is marked Urgent.',                    'warning', 0, '2026-12-18 12:00:00'),
(3, 'Welcome to Veloria',       'Your member workspace is ready with live analytics.',          'success', 0, '2026-12-18 09:20:00'),
(3, 'Final UAT reminder',       'Customer Portal v2 is due soon. Review remaining tasks.',      'warning', 0, '2026-12-18 13:10:00');

INSERT INTO activities (user_id, action, subject, created_at) VALUES
(1, 'System initialized',     'Admin workspace ready',            '2026-12-18 09:00:00'),
(1, 'Reviewed metrics',       'December revenue report',          '2026-12-18 14:20:00'),
(2, 'Updated project',        'Atlas Analytics Platform (72%)',   '2026-12-18 11:05:00'),
(2, 'Completed milestone',    'Brand Identity Refresh',           '2026-12-17 16:40:00'),
(3, 'Updated project',        'Customer Portal v2 (88%)',         '2026-12-17 18:40:00'),
(3, 'Created draft',          'Retail Insights Dashboard',        '2026-12-16 12:15:00');
