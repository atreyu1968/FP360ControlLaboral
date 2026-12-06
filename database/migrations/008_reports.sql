CREATE TABLE IF NOT EXISTS report_access (
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 valid_until DATETIME NOT NULL,
 range_start DATE NOT NULL,
 range_end DATE NOT NULL,
 granted_by BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(company_id,user_id),
 FOREIGN KEY(company_id,user_id) REFERENCES memberships(company_id,user_id),
 FOREIGN KEY(granted_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
