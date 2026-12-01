-- Apply once to an existing database when enabling Panti Asuhan as the only
-- destination for new donations. Historical destination values remain intact.
ALTER TABLE donations
    MODIFY purpose ENUM('creator', 'site', 'both', 'orphanage') NOT NULL,
    ADD COLUMN IF NOT EXISTS orphanage_amount DECIMAL(65,0) UNSIGNED NOT NULL DEFAULT 0 AFTER site_amount;

UPDATE donations
SET orphanage_amount = amount
WHERE purpose = 'orphanage'
  AND orphanage_amount = 0
  AND creator_amount = 0
  AND site_amount = 0;
