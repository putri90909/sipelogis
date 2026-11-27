ALTER TABLE users
    ADD COLUMN birth_date DATE NULL AFTER name,
    ADD COLUMN gender ENUM('Perempuan', 'Laki-laki', 'Memilih tidak menjawab') NULL AFTER birth_date,
    ADD COLUMN phone VARCHAR(20) NULL AFTER gender;
