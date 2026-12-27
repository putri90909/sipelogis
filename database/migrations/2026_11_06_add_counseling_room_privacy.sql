ALTER TABLE chat_rooms
    ADD COLUMN followup_recommended TINYINT(1) NULL,
    ADD COLUMN counselor_private_notes TEXT NULL;

ALTER TABLE users
    ADD COLUMN counselor_bio TEXT NULL;

ALTER TABLE consultation_followups
    ADD COLUMN meeting_link VARCHAR(500) NULL;

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT IGNORE INTO app_settings (setting_key, setting_value)
VALUES ('admin_whatsapp', '');
