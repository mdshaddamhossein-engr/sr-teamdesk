# SR TeamDesk

SR TeamDesk is a role-based employee and department management app built with PHP and MySQL. Employees register their profiles and sign in to a personal workspace. Super administrators use a separate management dashboard.

## Features

- Employee registration with password-hashed accounts
- Role-aware sign-in and separate employee and administrator workspaces
- Department manager accounts with department-scoped team views
- Employee status and role management
- Department management and manager assignment
- Searchable employee and department directories for signed-in users
- CSRF-protected forms, prepared database statements, and session ID rotation
- Optional employee photos (JPG, PNG, GIF, or WebP; up to 3 MB)
- Responsive pages and password visibility controls
- Homepage workplace gallery, role and department highlights, and an animated SR Stars partner strip

## Roles

| Role | Workspace | Access |
| --- | --- | --- |
| `super_admin` | `admin.php` | Manage employees, roles, account status, departments, and department managers |
| `department_manager` | `employee-dashboard.php` | View a personal profile and the team assigned to their department |
| `employee` | `employee-dashboard.php` | View a personal workspace, update contact details/password, and browse directories |

New employee registrations receive the `employee` role and require a password of at least 8 characters. A super administrator can promote an employee to `department_manager` or deactivate an account. Initial super admin setup requires at least 12 characters.

## Requirements

- PHP 7.4+ with MySQLi and file upload support
- MySQL 5.7+ or MariaDB 10.3+
- Apache (Laragon is supported)

## Local setup

1. Start Apache and MySQL.
2. Import [`sr-db/employees_department.sql`](sr-db/employees_department.sql). Despite the retained legacy filename, it creates the project database named `sr_teamdesk`, the role-based tables, and six software-company departments. It contains no employee profiles or default credentials.
3. Configure `DB_HOST`, `DB_USER`, `DB_PASSWORD`, and `DB_NAME` in the Apache/PHP environment. Defaults target a local Laragon install (`localhost`, `root`, blank password, `sr_teamdesk`). See [`.env.example`](.env.example) for the variable names; PHP does not load `.env` automatically.
4. Open the app through Laragon, such as `http://localhost/sr-teamdesk/` or `http://sr-teamdesk.test/`.
5. Visit `setup-admin.php` once and create the first super administrator with a unique password of at least 12 characters. Setup closes after the first super admin exists. There is no shared/default password.
6. Employees can register at `register.php` or use **Join our team** from the landing page. Employee and administrator accounts sign in at `login.php`; the account role selects the workspace.

## Upgrade an existing database

Back up the existing database before upgrading. For the previous `employees_department` schema:

1. If `employees.status` or `admin_users` is missing, apply [`sr-db/admin_access_migration.sql`](sr-db/admin_access_migration.sql) once. If the old `admin_users` table has no `role` column, also apply [`sr-db/role_access_migration.sql`](sr-db/role_access_migration.sql) once.
2. In the existing `employees_department` database, apply [`sr-db/role_based_management_migration.sql`](sr-db/role_based_management_migration.sql) once. It preserves employee profiles and copies administrator password hashes into the role-based `users` table. The old `admin_users` table remains as a backup.
3. Import [`sr-db/employees_department.sql`](sr-db/employees_department.sql) to create a clean `sr_teamdesk` database.
4. With both databases on the same MySQL server, select `sr_teamdesk` in phpMyAdmin and run [`sr-db/project_database_migration.sql`](sr-db/project_database_migration.sql) once. It copies departments, employees, account roles, and password hashes from `employees_department`. The old database is left intact as a backup.
5. In `sr_teamdesk`, run [`sr-db/department_catalog_migration.sql`](sr-db/department_catalog_migration.sql) once to replace legacy department labels with the six software-company departments. Known developer records move to Engineering & Development; records tied to generated placeholder departments are left unassigned for an administrator to review.
6. Set `DB_NAME=sr_teamdesk` in the Apache/PHP environment and reload the app.

The data-copy script expects a clean target created from the supplied starter schema. Do not run it against a target that already contains application data or run it twice. Do not run upgrade scripts against a fresh installation.

## Main pages

- `index.php` — public overview
- `register.php` — employee profile and login registration
- `login.php` — role-aware sign-in
- `employee-dashboard.php` — employee and department manager workspace
- `employee-profile.php` — employee contact details and password settings
- `admin.php` — separate super admin dashboard
- `admin-employees.php` — employee records, status, and role management
- `admin-departments.php` — department and manager management
- `select.php` — active employee directory
- `department.php` — signed-in department directory
- `setup-admin.php` — one-time first super admin setup
- `logout.php` — sign out

The employee and department directories require a signed-in account. The public landing page shows organization and per-department active employee counts without exposing employee contact details. Signed-in users can filter the employee directory by department.

## Data and privacy

The starter SQL contains a department catalog only. Employee profiles, photos, and credentials are runtime data. Uploaded photos are kept under `uploads/`, which is excluded from Git and configured to block script execution. Never commit production data, passwords, database backups, or personal employee photos to a public repository.

The landing page uses workplace photography hosted by Unsplash: a woman working in a modern office with her team by [Vitaly Gariev](https://unsplash.com/photos/woman-working-on-laptop-in-modern-office-with-team-sOwh2ZHMGRQ), an office interior by [Aalo Lens](https://unsplash.com/photos/modern-office-lounge-area-with-contemporary-furniture-QVVHV24DA_o), and two women collaborating by [Vitaly Gariev](https://unsplash.com/photos/two-women-collaborate-over-a-laptop-in-an-office-irfWcn-sF48), under the [Unsplash License](https://unsplash.com/license).

## Repository

- **Repository name:** `sr-teamdesk`
- **Database name:** `sr_teamdesk`
- **Description:** `Role-based employee and department management with separate administrator and employee workspaces.`
