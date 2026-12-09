-- SR TeamDesk starter schema. Safe demo data only; admin accounts are created at setup.
CREATE DATABASE IF NOT EXISTS sr_teamdesk
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sr_teamdesk;

CREATE TABLE departments (
  department_id int NOT NULL AUTO_INCREMENT,
  name varchar(120) NOT NULL,
  manager_employee_id int DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (department_id),
  UNIQUE KEY departments_name_unique (name),
  KEY departments_manager_idx (manager_employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employees (
  employee_id int NOT NULL AUTO_INCREMENT,
  name varchar(160) NOT NULL,
  email varchar(190) NOT NULL,
  department_id int DEFAULT NULL,
  phone_number varchar(40) NOT NULL DEFAULT '',
  address varchar(255) NOT NULL DEFAULT '',
  img_url varchar(255) NOT NULL DEFAULT '',
  status enum('active','inactive') NOT NULL DEFAULT 'active',
  created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (employee_id),
  UNIQUE KEY employees_email_unique (email),
  KEY employees_department_status_idx (department_id, status),
  CONSTRAINT employees_department_fk FOREIGN KEY (department_id)
    REFERENCES departments (department_id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE departments
  ADD CONSTRAINT departments_manager_fk FOREIGN KEY (manager_employee_id)
    REFERENCES employees (employee_id) ON UPDATE CASCADE ON DELETE SET NULL;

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

INSERT INTO departments (name) VALUES
  ('Engineering & Development'),
  ('Product & UX Design'),
  ('Quality Assurance'),
  ('DevOps & Cloud Infrastructure'),
  ('Data & Analytics'),
  ('Sales & Client Success');
