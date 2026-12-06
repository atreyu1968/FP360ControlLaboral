ALTER TABLE employee_documents ADD COLUMN IF NOT EXISTS acceptance_requested BOOLEAN NOT NULL DEFAULT FALSE;
CREATE TABLE IF NOT EXISTS document_acceptances (
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 document_id BIGINT UNSIGNED NOT NULL,
 sha256 CHAR(64) NOT NULL,
 statement_version VARCHAR(40) NOT NULL,
 statement_text VARCHAR(500) NOT NULL,
 accepted_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(company_id,user_id,document_id),
 FOREIGN KEY(company_id,user_id,document_id) REFERENCES employee_documents(company_id,user_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
