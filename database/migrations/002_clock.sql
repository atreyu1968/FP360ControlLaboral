CREATE TABLE IF NOT EXISTS clock_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('entry','pause','resume','exit') NOT NULL,
 recorded_at DATETIME(6) NOT NULL,
 request_id CHAR(32) NOT NULL,
 UNIQUE KEY clock_request(company_id,user_id,request_id),
 INDEX clock_sequence(company_id,user_id,id),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
