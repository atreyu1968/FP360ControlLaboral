CREATE TABLE IF NOT EXISTS shift_templates (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(100) NOT NULL,
 mode ENUM('fixed','flexible','off') NOT NULL,
 start_min SMALLINT UNSIGNED NULL,
 end_min SMALLINT UNSIGNED NULL,
 second_start_min SMALLINT UNSIGNED NULL,
 second_end_min SMALLINT UNSIGNED NULL,
 target_min SMALLINT UNSIGNED NOT NULL,
 UNIQUE KEY shift_company_id(company_id,id),
 UNIQUE KEY shift_company_name(company_id,name),
 FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS shift_assignments (
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 work_date DATE NOT NULL,
 shift_id BIGINT UNSIGNED NOT NULL,
 assigned_by BIGINT UNSIGNED NOT NULL,
 assigned_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(company_id,user_id,work_date),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id),
 FOREIGN KEY(company_id,shift_id) REFERENCES shift_templates(company_id,id),
 FOREIGN KEY(assigned_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
