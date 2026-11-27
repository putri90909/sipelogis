ALTER TABLE screening_results
    MODIFY COLUMN category ENUM('Depresi', 'Kecemasan', 'Stres', 'Umum') NOT NULL;
