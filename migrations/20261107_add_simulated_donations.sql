-- Apply once to an existing resep_db database using phpMyAdmin's SQL tab.
-- Existing recipes are intentionally left without a creator attribution.
ALTER TABLE resep
    ADD COLUMN creator_user_id INT NULL AFTER id,
    ADD KEY idx_resep_creator_user_id (creator_user_id),
    ADD CONSTRAINT fk_resep_creator_user
        FOREIGN KEY (creator_user_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_code VARCHAR(40) NOT NULL UNIQUE,
    donor_user_id INT NOT NULL,
    recipe_id INT NULL,
    recipe_name VARCHAR(255) NOT NULL,
    recipe_creator_user_id INT NULL,
    purpose ENUM('orphanage') NOT NULL,
    amount DECIMAL(65,0) UNSIGNED NOT NULL,
    creator_amount DECIMAL(65,0) UNSIGNED NOT NULL DEFAULT 0,
    site_amount DECIMAL(65,0) UNSIGNED NOT NULL DEFAULT 0,
    orphanage_amount DECIMAL(65,0) UNSIGNED NOT NULL DEFAULT 0,
    message VARCHAR(500) NOT NULL DEFAULT '',
    status VARCHAR(40) NOT NULL DEFAULT 'Berhasil (Simulasi)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_donations_donor_created (donor_user_id, created_at),
    KEY idx_donations_creator_created (recipe_creator_user_id, created_at),
    KEY idx_donations_purpose_created (purpose, created_at),
    CONSTRAINT fk_donations_donor FOREIGN KEY (donor_user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_donations_recipe FOREIGN KEY (recipe_id) REFERENCES resep(id) ON DELETE SET NULL,
    CONSTRAINT fk_donations_recipe_creator FOREIGN KEY (recipe_creator_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
