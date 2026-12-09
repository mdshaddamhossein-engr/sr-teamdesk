-- One-time normalization of the previous TeamDesk department catalog.
-- Apply to an upgraded sr_teamdesk database after project_database_migration.sql.
-- Known developer job-title entries are consolidated into Engineering & Development.
-- Employees linked to generated "Department 1200x" placeholders are left
-- unassigned for an administrator to classify accurately.

START TRANSACTION;

CREATE TEMPORARY TABLE teamdesk_known_engineering_employees AS
SELECT e.employee_id
FROM employees e
JOIN departments d ON d.department_id = e.department_id
WHERE d.name IN ('Sr. Software Developer', 'Programmer');

UPDATE employees SET department_id = NULL;
DELETE FROM departments;

INSERT INTO departments (name) VALUES
  ('Engineering & Development'),
  ('Product & UX Design'),
  ('Quality Assurance'),
  ('DevOps & Cloud Infrastructure'),
  ('Data & Analytics'),
  ('Sales & Client Success');

UPDATE employees e
JOIN teamdesk_known_engineering_employees known
  ON known.employee_id = e.employee_id
JOIN departments d ON d.name = 'Engineering & Development'
SET e.department_id = d.department_id;

DROP TEMPORARY TABLE teamdesk_known_engineering_employees;
COMMIT;
