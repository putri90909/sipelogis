ALTER TABLE chat_rooms
    ADD COLUMN scheduled_at DATETIME NULL AFTER counselor_id,
    ADD COLUMN attendance_status ENUM('pending', 'present', 'absent') NOT NULL DEFAULT 'pending' AFTER scheduled_at;