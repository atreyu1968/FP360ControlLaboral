CREATE TABLE IF NOT EXISTS company_brand (
 company_id BIGINT UNSIGNED PRIMARY KEY,
 display_name VARCHAR(100) NOT NULL,
 initials VARCHAR(4) NOT NULL,
 palette ENUM('blue','teal','navy','plum') NOT NULL DEFAULT 'blue',
 FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS company_departments (
 company_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 PRIMARY KEY(company_id,name),
 FOREIGN KEY(company_id) REFERENCES companies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
