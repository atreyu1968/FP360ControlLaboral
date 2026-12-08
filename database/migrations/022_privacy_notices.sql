CREATE TABLE IF NOT EXISTS privacy_notices (
 company_id BIGINT UNSIGNED NOT NULL,
 version INT UNSIGNED NOT NULL,
 controller VARCHAR(180) NOT NULL,
 contact VARCHAR(254) NOT NULL,
 purposes TEXT NOT NULL,
 recipients TEXT NOT NULL,
 retention TEXT NOT NULL,
 rights TEXT NOT NULL,
 location_info TEXT NULL,
 published_by BIGINT UNSIGNED NOT NULL,
 published_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(company_id,version),
 FOREIGN KEY(company_id) REFERENCES companies(id),
 FOREIGN KEY(published_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS privacy_receipts (
 company_id BIGINT UNSIGNED NOT NULL,
 version INT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 acknowledged_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(company_id,version,user_id),
 FOREIGN KEY(company_id,version) REFERENCES privacy_notices(company_id,version),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
