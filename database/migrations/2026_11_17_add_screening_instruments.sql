ALTER TABLE screening_results
    ADD COLUMN instrument_code VARCHAR(20) NOT NULL DEFAULT 'legacy' AFTER category,
    ADD COLUMN scores_json LONGTEXT NULL AFTER result_note,
    ADD COLUMN answers_json LONGTEXT NULL AFTER scores_json,
    ADD COLUMN consent_json LONGTEXT NULL AFTER answers_json,
    ADD INDEX idx_screening_results_instrument_created (instrument_code, created_at);
