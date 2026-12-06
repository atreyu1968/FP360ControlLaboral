ALTER TABLE memberships MODIFY COLUMN role ENUM('company_admin','hr','employee','auditor','advisor') NOT NULL;
