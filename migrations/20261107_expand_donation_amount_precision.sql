-- Apply once to databases that already contain the donations table.
-- DECIMAL(65,0) stores whole-rupiah values without the former application cap.
ALTER TABLE donations
    MODIFY amount DECIMAL(65,0) UNSIGNED NOT NULL,
    MODIFY creator_amount DECIMAL(65,0) UNSIGNED NOT NULL DEFAULT 0,
    MODIFY site_amount DECIMAL(65,0) UNSIGNED NOT NULL DEFAULT 0;
