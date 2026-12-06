CREATE TABLE IF NOT EXISTS time_bank_entries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 work_date DATE NOT NULL,
 kind ENUM('credit','paid','compensation','reversal') NOT NULL,
 minutes INT UNSIGNED NOT NULL,
 source_id BIGINT UNSIGNED NULL,
 decision_snapshot JSON NOT NULL,
 reason VARCHAR(500) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY bank_reversal(source_id),
 INDEX bank_employee(company_id,user_id,work_date),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id),
 FOREIGN KEY(actor_id) REFERENCES users(id),
 FOREIGN KEY(source_id) REFERENCES time_bank_entries(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
