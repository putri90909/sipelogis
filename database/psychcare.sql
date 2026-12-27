CREATE DATABASE IF NOT EXISTS psychcare_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE psychcare_db;
CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, birth_date DATE NULL,
 gender ENUM('Perempuan','Laki-laki','Memilih tidak menjawab') NULL, phone VARCHAR(20) NULL, profile_photo VARCHAR(255) NULL, email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL, role ENUM('admin','user','counselor') NOT NULL DEFAULT 'user', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS password_reset_tokens (
 user_id INT NOT NULL PRIMARY KEY, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL,
 created_at DATETIME NOT NULL, INDEX idx_password_reset_tokens_expiry (expires_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS screenings (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, category ENUM('depresi','kecemasan','stres') NOT NULL,
 score INT NOT NULL DEFAULT 0, interpretation VARCHAR(80) NOT NULL, answers_json TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS screening_results (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 category ENUM('Depresi','Kecemasan','Stres','Umum') NOT NULL,
 instrument_code VARCHAR(20) NOT NULL DEFAULT 'legacy',
 total_score TINYINT UNSIGNED NOT NULL,
 answer_count TINYINT UNSIGNED NOT NULL,
 result_note TEXT NOT NULL,
 scores_json LONGTEXT NULL,
 answers_json LONGTEXT NULL,
 consent_json LONGTEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_screening_results_user_created (user_id, created_at),
 INDEX idx_screening_results_category_created (category, created_at),
 INDEX idx_screening_results_instrument_created (instrument_code, created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS screening_answers (
 id INT AUTO_INCREMENT PRIMARY KEY,
 result_id INT NOT NULL,
 question_id INT NOT NULL,
 answer_value TINYINT UNSIGNED NOT NULL,
 UNIQUE KEY uq_screening_answer (result_id, question_id),
 FOREIGN KEY(result_id) REFERENCES screening_results(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS screening_questions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 category ENUM('Depresi','Kecemasan','Stres') NOT NULL,
 question_text VARCHAR(500) NOT NULL,
 question_order INT NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_screening_question_order (category, question_order)
);
INSERT IGNORE INTO screening_questions (category, question_text, question_order) VALUES
('Depresi','Dalam dua minggu terakhir, seberapa sering kamu merasa sedih atau murung?',1),
('Depresi','Seberapa sering kamu kehilangan minat pada kegiatan yang biasanya kamu sukai?',2),
('Depresi','Seberapa sering kamu merasa sulit menikmati hal-hal yang terjadi?',3),
('Depresi','Seberapa sering kamu merasa kurang bersemangat menjalani hari?',4),
('Depresi','Seberapa sering kamu merasa lelah meskipun aktivitasmu tidak terlalu berat?',5),
('Depresi','Seberapa sering kamu merasa sulit berkonsentrasi saat melakukan kegiatan?',6),
('Depresi','Seberapa sering kamu merasa kurang percaya diri?',7),
('Depresi','Seberapa sering kamu merasa tidak berharga atau meragukan kemampuan diri?',8),
('Depresi','Seberapa sering kamu merasa masa depan tampak tidak menyenangkan?',9),
('Depresi','Seberapa sering kamu merasa kesulitan memulai tugas sehari-hari?',10),
('Depresi','Seberapa sering kamu menarik diri dari orang-orang di sekitarmu?',11),
('Depresi','Seberapa sering kamu merasa mudah menangis atau ingin menangis?',12),
('Depresi','Seberapa sering pola tidurmu terganggu oleh suasana hati?',13),
('Depresi','Seberapa sering perubahan nafsu makan memengaruhi keseharianmu?',14),
('Depresi','Seberapa sering kamu merasa kesulitan membuat keputusan sederhana?',15),
('Depresi','Seberapa sering aktivitas sehari-hari terasa lebih berat dari biasanya?',16),
('Depresi','Seberapa sering kamu merasa sulit membayangkan hal yang bisa membuatmu merasa lebih baik?',17),
('Depresi','Seberapa sering kamu merasa sendirian meskipun ada orang di sekitarmu?',18),
('Depresi','Seberapa sering suasana hatimu mengganggu rutinitas?',19),
('Depresi','Seberapa sering kamu merasa membutuhkan dukungan untuk menghadapi perasaanmu?',20),
('Kecemasan','Dalam dua minggu terakhir, seberapa sering kamu merasa khawatir berlebihan?',1),
('Kecemasan','Seberapa sering kamu merasa sulit menghentikan atau mengendalikan rasa khawatir?',2),
('Kecemasan','Seberapa sering kamu merasa gelisah tanpa mengetahui penyebab yang jelas?',3),
('Kecemasan','Seberapa sering pikiran tentang hal buruk yang mungkin terjadi mengganggu aktivitasmu?',4),
('Kecemasan','Seberapa sering kamu merasa tegang saat menghadapi kegiatan sehari-hari?',5),
('Kecemasan','Seberapa sering kamu merasa sulit untuk rileks?',6),
('Kecemasan','Seberapa sering kamu merasa tidak nyaman berada dalam situasi yang tidak pasti?',7),
('Kecemasan','Seberapa sering kekhawatiran membuatmu sulit berkonsentrasi?',8),
('Kecemasan','Seberapa sering kamu menghindari kegiatan karena merasa cemas?',9),
('Kecemasan','Seberapa sering kamu merasa jantung berdebar saat sedang khawatir?',10),
('Kecemasan','Seberapa sering napasmu menjadi pendek ketika merasa tegang?',11),
('Kecemasan','Seberapa sering kamu merasa takut melakukan kesalahan?',12),
('Kecemasan','Seberapa sering kamu memikirkan kembali kejadian yang membuatmu khawatir?',13),
('Kecemasan','Seberapa sering kamu merasa sulit tidur karena pikiran yang mengganggu?',14),
('Kecemasan','Seberapa sering kamu merasa waspada terhadap sesuatu yang mungkin berjalan tidak baik?',15),
('Kecemasan','Seberapa sering kamu merasa gugup ketika harus berbicara atau bertemu orang lain?',16),
('Kecemasan','Seberapa sering kekhawatiran membuatmu menunda keputusan?',17),
('Kecemasan','Seberapa sering tubuhmu terasa tegang saat menghadapi tekanan?',18),
('Kecemasan','Seberapa sering kamu sulit menikmati waktu luang karena banyak pikiran?',19),
('Kecemasan','Seberapa sering kamu merasa membutuhkan dukungan untuk mengelola kekhawatiran?',20),
('Stres','Dalam dua minggu terakhir, seberapa sering kamu merasa kewalahan dengan tuntutan sehari-hari?',1),
('Stres','Seberapa sering kamu merasa sulit mengendalikan hal-hal yang penting bagimu?',2),
('Stres','Seberapa sering kamu merasa terburu-buru atau dikejar banyak hal?',3),
('Stres','Seberapa sering kamu merasa mudah kesal ketika sesuatu tidak berjalan sesuai rencana?',4),
('Stres','Seberapa sering kamu merasa sulit beristirahat setelah menjalani aktivitas?',5),
('Stres','Seberapa sering tekanan mengganggu kemampuanmu menyelesaikan tugas?',6),
('Stres','Seberapa sering kamu merasa tidak punya cukup waktu untuk menyelesaikan tanggung jawab?',7),
('Stres','Seberapa sering kamu merasa tegang karena banyak hal yang harus dipikirkan?',8),
('Stres','Seberapa sering perubahan kecil dalam rencana membuatmu merasa tertekan?',9),
('Stres','Seberapa sering kamu merasa sulit menyeimbangkan pekerjaan, belajar, dan waktu pribadi?',10),
('Stres','Seberapa sering kamu merasa cepat lelah saat menghadapi tuntutan?',11),
('Stres','Seberapa sering kamu merasa mudah tersinggung saat sedang sibuk?',12),
('Stres','Seberapa sering tekanan membuatmu sulit fokus?',13),
('Stres','Seberapa sering kamu merasa tidak punya waktu untuk melakukan hal yang kamu nikmati?',14),
('Stres','Seberapa sering beban tanggung jawab terasa lebih besar dari kemampuanmu saat ini?',15),
('Stres','Seberapa sering kamu merasa sulit meminta bantuan ketika menghadapi banyak tekanan?',16),
('Stres','Seberapa sering tubuhmu terasa tegang setelah menjalani hari yang padat?',17),
('Stres','Seberapa sering tekanan memengaruhi hubunganmu dengan orang lain?',18),
('Stres','Seberapa sering kamu merasa sulit memulihkan energi setelah hari yang berat?',19),
('Stres','Seberapa sering kamu merasa membutuhkan dukungan untuk menghadapi tekanan?',20);
CREATE TABLE IF NOT EXISTS chat_rooms (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, counselor_id INT NOT NULL,
 scheduled_at DATETIME NULL, privacy_consented_at DATETIME NULL,
 attendance_status ENUM('pending','present','absent') NOT NULL DEFAULT 'pending',
 counselor_result TEXT NULL,
 followup_recommended TINYINT(1) NULL, confidential_followup_note TEXT NULL,
 consultation_completed_at DATETIME NULL,
 status ENUM('pending','active','closed','rejected') NOT NULL DEFAULT 'pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(counselor_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS chat_messages (
 id INT AUTO_INCREMENT PRIMARY KEY, room_id INT NOT NULL, sender_id INT NOT NULL, message TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE,
 FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS counselor_profiles (
 user_id INT NOT NULL PRIMARY KEY, professional_title VARCHAR(120) NOT NULL DEFAULT 'Psikolog PUSPAGA',
 bio VARCHAR(1000) NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS app_settings (
 setting_key VARCHAR(100) NOT NULL PRIMARY KEY, setting_value VARCHAR(500) NOT NULL DEFAULT '',
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES ('official_whatsapp', '');
CREATE TABLE IF NOT EXISTS consultation_followups (
 id INT AUTO_INCREMENT PRIMARY KEY,
 source_room_id INT NOT NULL, user_id INT NOT NULL, counselor_id INT NOT NULL,
 scheduled_at DATETIME NOT NULL,
 method ENUM('online','in_person') NOT NULL,
 location VARCHAR(255) NULL,
 purpose VARCHAR(500) NOT NULL,
 status ENUM('scheduled','pending_confirmation','completed','cancelled') NOT NULL DEFAULT 'scheduled',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_followups_user_schedule (user_id, scheduled_at),
 INDEX idx_followups_counselor_schedule (counselor_id, scheduled_at),
 FOREIGN KEY(source_room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(counselor_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS user_notifications (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL, followup_id INT NULL,
 message VARCHAR(500) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 read_at DATETIME NULL,
 INDEX idx_user_notifications_unread (user_id, read_at, created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(followup_id) REFERENCES consultation_followups(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS articles (
 id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(180) NOT NULL, body TEXT NOT NULL, image_filename VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT IGNORE INTO users(name,email,password,role) VALUES
('Administrator','admin@psychcare.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
('Psikolog PUSPAGA','psikolog@psychcare.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','counselor');
UPDATE users
SET name = 'Psikolog PUSPAGA'
WHERE email = 'psikolog@psychcare.local'
  AND role = 'counselor'
  AND name = 'Psikolog PUSPAGA';
INSERT INTO articles(title,body) SELECT 'Mengenali Stres Sehari-hari','Berikan waktu untuk beristirahat, menjaga rutinitas tidur, dan berbicara dengan orang tepercaya. Jika kesulitan berlanjut, pertimbangkan bantuan profesional.' WHERE NOT EXISTS (SELECT 1 FROM articles WHERE title='Mengenali Stres Sehari-hari');
