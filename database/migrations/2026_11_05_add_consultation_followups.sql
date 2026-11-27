CREATE TABLE IF NOT EXISTS consultation_followups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_room_id INT NOT NULL,
    user_id INT NOT NULL,
    counselor_id INT NOT NULL,
    scheduled_at DATETIME NOT NULL,
    method ENUM('online', 'in_person') NOT NULL,
    location VARCHAR(255) NULL,
    purpose VARCHAR(500) NOT NULL,
    status ENUM('scheduled', 'pending_confirmation', 'completed', 'cancelled')
        NOT NULL DEFAULT 'scheduled',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_followups_user_schedule (user_id, scheduled_at),
    INDEX idx_followups_counselor_schedule (counselor_id, scheduled_at),
    CONSTRAINT fk_followups_source_room FOREIGN KEY (source_room_id)
        REFERENCES chat_rooms(id) ON DELETE CASCADE,
    CONSTRAINT fk_followups_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_followups_counselor FOREIGN KEY (counselor_id)
        REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    followup_id INT NULL,
    message VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    INDEX idx_user_notifications_unread (user_id, read_at, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_followup FOREIGN KEY (followup_id)
        REFERENCES consultation_followups(id) ON DELETE SET NULL
);
