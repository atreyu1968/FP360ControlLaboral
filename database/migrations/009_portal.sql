CREATE TABLE IF NOT EXISTS employee_documents (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 category ENUM('payroll','contract','certificate','other') NOT NULL,
 title VARCHAR(180) NOT NULL,
 storage_key CHAR(64) NOT NULL UNIQUE,
 sha256 CHAR(64) NOT NULL,
 byte_size INT UNSIGNED NOT NULL,
 receipt_required BOOLEAN NOT NULL DEFAULT TRUE,
 uploaded_by BIGINT UNSIGNED NOT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY doc_recipient(company_id,user_id,id),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id),
 FOREIGN KEY(uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS document_receipts (
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 document_id BIGINT UNSIGNED NOT NULL,
 sha256 CHAR(64) NOT NULL,
 statement_version VARCHAR(20) NOT NULL,
 received_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(company_id,user_id,document_id),
 FOREIGN KEY(company_id,user_id,document_id) REFERENCES employee_documents(company_id,user_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS portal_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 company_id BIGINT UNSIGNED NOT NULL,
 author_id BIGINT UNSIGNED NOT NULL,
 recipient_id BIGINT UNSIGNED NULL,
 subject VARCHAR(150) NOT NULL,
 body TEXT NOT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 UNIQUE KEY message_company(company_id,id),
 FOREIGN KEY(company_id,author_id) REFERENCES memberships(company_id,user_id),
 FOREIGN KEY(company_id,recipient_id) REFERENCES employees(company_id,user_id),
 INDEX(company_id,recipient_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS portal_message_reads (
 company_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 message_id BIGINT UNSIGNED NOT NULL,
 read_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(company_id,user_id,message_id),
 FOREIGN KEY(company_id,user_id) REFERENCES employees(company_id,user_id),
 FOREIGN KEY(company_id,message_id) REFERENCES portal_messages(company_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
