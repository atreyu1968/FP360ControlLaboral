CREATE TABLE IF NOT EXISTS leave_allowances (
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 leave_year SMALLINT UNSIGNED NOT NULL,
 days_allowed SMALLINT UNSIGNED NOT NULL,
 PRIMARY KEY(company_id,user_id,leave_year),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS leave_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('vacation','paid','unpaid','other') NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NOT NULL,
 charged_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 note VARCHAR(500) NOT NULL DEFAULT '',
 status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
 requested_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 decided_by BIGINT UNSIGNED NULL,
 decided_at DATETIME(6) NULL,
 decision_note VARCHAR(500) NULL,
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id),
 FOREIGN KEY(decided_by) REFERENCES users(id),
 INDEX(company_id,user_id,start_date,end_date),
 INDEX(company_id,status,start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS workplace_holidays (
 company_id BIGINT UNSIGNED NOT NULL,
 workplace_id BIGINT UNSIGNED NOT NULL,
 holiday_date DATE NOT NULL,
 name VARCHAR(150) NOT NULL,
 scope ENUM('national','regional','island','municipal','company') NOT NULL,
 PRIMARY KEY(company_id,workplace_id,holiday_date),
 FOREIGN KEY(company_id,workplace_id) REFERENCES workplaces(company_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
