CREATE TABLE IF NOT EXISTS notification_mail (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('document','message') NOT NULL,
 item_id BIGINT UNSIGNED NOT NULL,
 state ENUM('pending','sending','accepted','failed','cancelled') NOT NULL DEFAULT 'pending',
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 attempted_at DATETIME(6) NULL,
 UNIQUE KEY notification_once(company_id,user_id,kind,item_id),
 INDEX(state,id),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
