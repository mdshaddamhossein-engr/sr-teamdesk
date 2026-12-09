-- One-time data copy after importing employees_department.sql into a clean
-- sr_teamdesk database. The old employees_department database remains intact
-- as a backup. Run this only after role_based_management_migration.sql has
-- upgraded the source database to the role-based schema.
--
-- This replaces only the three generic starter departments in the new target.
-- Do not run against a target database that already contains application data.

DELETE FROM sr_teamdesk.departments;

-- Insert departments without manager links first, because employees reference
-- departments and department manager references are restored after employees.
INSERT INTO sr_teamdesk.departments
  (department_id, name, manager_employee_id)
SELECT department_id, name, NULL
FROM employees_department.departments;

INSERT INTO sr_teamdesk.employees
  (employee_id, name, email, department_id, phone_number, address, img_url,
   status, created_at, updated_at)
SELECT employee_id, name, email, department_id, phone_number, address, img_url,
       status, created_at, updated_at
FROM employees_department.employees;

UPDATE sr_teamdesk.departments target
JOIN employees_department.departments source
  ON source.department_id = target.department_id
SET target.manager_employee_id = source.manager_employee_id;

INSERT INTO sr_teamdesk.users
  (user_id, employee_id, name, email, password_hash, role, status,
   created_at, updated_at)
SELECT user_id, employee_id, name, email, password_hash, role, status,
       created_at, updated_at
FROM employees_department.users;
