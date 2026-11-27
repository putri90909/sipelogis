ALTER TABLE chat_rooms
    ADD COLUMN privacy_consented_at DATETIME NULL,
    ADD COLUMN followup_recommended TINYINT(1) NULL,
    ADD COLUMN confidential_followup_note TEXT NULL;

CREATE TABLE IF NOT EXISTS counselor_profiles (
    user_id INT NOT NULL PRIMARY KEY,
    professional_title VARCHAR(120) NOT NULL DEFAULT 'Psikolog PUSPAGA',
    bio VARCHAR(1000) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_counselor_profiles_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
);

INSERT IGNORE INTO counselor_profiles (user_id)
SELECT id FROM users WHERE role = 'counselor';

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(500) NOT NULL DEFAULT '',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT IGNORE INTO app_settings (setting_key, setting_value)
VALUES ('official_whatsapp', '');
