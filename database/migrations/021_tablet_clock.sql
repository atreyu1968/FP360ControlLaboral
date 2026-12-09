ALTER TABLE clock_events MODIFY COLUMN channel ENUM('web','qr','tablet') NOT NULL DEFAULT 'web',
 ADD COLUMN IF NOT EXISTS tablet_device_id BIGINT UNSIGNED NULL;
