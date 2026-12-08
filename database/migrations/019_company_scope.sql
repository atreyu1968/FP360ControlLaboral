ALTER TABLE users ADD COLUMN IF NOT EXISTS company_scope_id BIGINT UNSIGNED NULL REFERENCES companies(id);
UPDATE users u JOIN (SELECT user_id,MIN(company_id) AS cid FROM memberships GROUP BY user_id HAVING COUNT(*)=1) m ON m.user_id=u.id SET u.company_scope_id=m.cid WHERE u.platform_admin=0 AND u.company_scope_id IS NULL;
