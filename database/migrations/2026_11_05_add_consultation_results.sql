ALTER TABLE chat_rooms
    ADD COLUMN counselor_result TEXT NULL AFTER attendance_status,
    ADD COLUMN consultation_completed_at DATETIME NULL AFTER counselor_result;
