-- One-time upgrade from the previous TeamDesk schema (department, employees,
-- admin_users). Back up the database before running this on existing data.
-- Run admin_access_migration.sql first only if your old database has no
-- employees.status column and no admin_users table.

-- Preserve employee references that pointed to missing departments.
ALTER TABLE department MODIFY manager_id varchar(255) DEFAULT NULL;
INSERT INTO department (department_id, name, manager_id)
SELECT DISTINCT e.department_id, CONCAT('Department ', e.department_id), NULL
FROM employees e
LEFT JOIN department d ON d.department_id = e.department_id
WHERE e.department_id IS NOT NULL AND e.department_id <> '' AND d.department_id IS NULL;

-- Clear legacy manager IDs that do not refer to an employee profile.
UPDATE department d
LEFT JOIN employees e ON e.employee_id = CAST(d.manager_id AS UNSIGNED)
SET d.manager_id = NULL
WHERE d.manager_id IS NOT NULL AND (d.manager_id NOT REGEXP '^[0-9]+$' OR e.employee_id IS NULL);

RENAME TABLE department TO departments;

ALTER TABLE departments
  MODIFY department_id int NOT NULL AUTO_INCREMENT,
  CHANGE manager_id manager_employee_id int DEFAULT NULL,
  ADD PRIMARY KEY (department_id),
  ADD UNIQUE KEY departments_name_unique (name),
  ADD KEY departments_manager_idx (manager_employee_id);

ALTER TABLE employees
  MODIFY department_id int DEFAULT NULL,
  ADD COLUMN created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD UNIQUE KEY employees_email_unique (email),
  ADD KEY employees_department_status_idx (department_id, status),
  ADD CONSTRAINT employees_department_fk FOREIGN KEY (department_id)
    REFERENCES departments (department_id) ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE departments
  ADD CONSTRAINT departments_manager_fk FOREIGN KEY (manager_employee_id)
    REFERENCES employees (employee_id) ON UPDATE CASCADE ON DELETE SET NULL;

-- Turn legacy employee-only logins into linked employee profiles when needed.
INSERT INTO employees (name, email, department_id, phone_number, address, img_url, status)
SELECT a.name, a.email, NULL, '', '', '', 'active'
FROM admin_users a
LEFT JOIN employees e ON e.email = a.email
WHERE a.role = 'employee' AND e.employee_id IS NULL;

CREATE TABLE users (
  user_id int NOT NULL AUTO_INCREMENT,
  employee_id int DEFAULT NULL,
  name varchar(160) NOT NULL,
  email varchar(190) NOT NULL,
  password_hash varchar(255) NOT NULL,
  role enum('super_admin','department_manager','employee') NOT NULL DEFAULT 'employee',
  status enum('active','inactive') NOT NULL DEFAULT 'active',
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY users_email_unique (email),
  UNIQUE KEY users_employee_unique (employee_id),
  KEY users_role_status_idx (role, status),
  CONSTRAINT users_employee_fk FOREIGN KEY (employee_id)
    REFERENCES employees (employee_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preserve existing admin credentials. Employee logins link to matching profiles.
INSERT INTO users (employee_id, name, email, password_hash, role, status)
SELECT e.employee_id, a.name, a.email, a.password_hash,
       CASE WHEN a.role = 'admin' THEN 'super_admin' ELSE 'employee' END,
       'active'
FROM admin_users a
LEFT JOIN employees e ON e.email = a.email;

-- The old admin_users table is retained as a rollback reference. The app now
-- authenticates exclusively through users.
