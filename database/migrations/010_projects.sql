CREATE TABLE IF NOT EXISTS project_clients (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 UNIQUE KEY client_tenant(company_id,id),
 UNIQUE KEY client_name(company_id,name),
 FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS work_projects (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 client_id BIGINT UNSIGNED NULL,
 code VARCHAR(40) NOT NULL,
 name VARCHAR(150) NOT NULL,
 budget_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
 active BOOLEAN NOT NULL DEFAULT TRUE,
 UNIQUE KEY project_tenant(company_id,id),
 UNIQUE KEY project_code(company_id,code),
 FOREIGN KEY(company_id) REFERENCES companies(id),
 FOREIGN KEY(company_id,client_id) REFERENCES project_clients(company_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS project_members (
 company_id BIGINT UNSIGNED NOT NULL,
 project_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 rate_cents INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(company_id,project_id,user_id),
 FOREIGN KEY(company_id,project_id) REFERENCES work_projects(company_id,id),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS project_time (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 project_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 work_date DATE NOT NULL,
 minutes SMALLINT UNSIGNED NOT NULL,
 rate_cents INT UNSIGNED NOT NULL,
 note VARCHAR(500) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 decided_by BIGINT UNSIGNED NULL,
 decided_at DATETIME(6) NULL,
 decision_note VARCHAR(500) NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 FOREIGN KEY(company_id,project_id,user_id) REFERENCES project_members(company_id,project_id,user_id),
 FOREIGN KEY(decided_by) REFERENCES users(id),
 INDEX(company_id,user_id,work_date),
 INDEX(company_id,project_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS integration_keys (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(100) NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expires_at DATETIME NOT NULL,
 revoked_at DATETIME NULL,
 FOREIGN KEY(company_id) REFERENCES companies(id),
 FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
