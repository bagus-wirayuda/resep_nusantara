-- Apply once to an existing resep_db database through phpMyAdmin.
-- Existing transaction statuses and payment details are preserved.
ALTER TABLE donations
    ADD COLUMN IF NOT EXISTS payment_method VARCHAR(40) NOT NULL DEFAULT 'Simulasi' AFTER message,
    ADD COLUMN IF NOT EXISTS paid_at DATETIME NULL;
