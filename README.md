# SR StaffDesk

SR StaffDesk is a lightweight employee management system built with PHP and MySQL. It provides a central place to register employees, browse the team directory, and review department information.

## Features

- Overview dashboard with employee and department totals and recently added team members
- Employee registration with department selection and profile photo upload
- Searchable employee directory with contact and department details
- Department overview with employee counts and manager IDs
- Responsive interface with a consistent green visual theme
- Prepared SQL statements for employee registration and escaped output in page views

## Requirements

- PHP 7.4 or later with the MySQLi extension enabled
- MySQL or MariaDB
- Apache (Laragon is supported)

## Local setup

1. Start Apache and MySQL in Laragon.
2. Create/import the database by importing [`sr-db/employees_department.sql`](sr-db/employees_department.sql) in phpMyAdmin or the MySQL command line. The SQL file creates the `employees_department` database tables and sample records.
3. Check the database connection values in [`dbcon.php`](dbcon.php). The defaults are `localhost`, user `root`, a blank password, and database `employees_department`.
4. Open the project in a browser through Laragon, for example `http://localhost/sr-staffdesk/` or `http://sr-staffdesk.test/`, then visit `index.php`.

## Employee photos

Registration accepts JPG, PNG, GIF, and WebP images up to 3 MB. New photos are saved in `uploads/` with generated filenames. The upload directory blocks directory listings and PHP script execution. Uploaded photos are runtime data and are excluded from Git.

## Pages

- `index.php` — dashboard and project entry page
- `login.php` — employee registration form (kept at its original URL)
- `select.php` — employee directory and search
- `department.php` — department overview

This project does not currently include account sign-in, roles, or access control. The filename `login.php` is retained for compatibility with the original project; it serves the employee registration form.

## Repository details

- **Suggested repository name:** `sr-staffdesk`
- **Suggested description:** `A lightweight PHP and MySQL employee management system for employee registration, team directory search, and department overviews.`
