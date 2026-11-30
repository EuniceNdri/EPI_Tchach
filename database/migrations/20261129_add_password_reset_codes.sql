CREATE TABLE IF NOT EXISTS password_reset_codes (
    user_id         INT UNSIGNED PRIMARY KEY,
    code_hash       VARCHAR(255) NOT NULL,
    attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at      DATETIME NOT NULL,
    last_sent_at    DATETIME NOT NULL,
    verified_at     DATETIME DEFAULT NULL,
    CONSTRAINT fk_password_reset_codes_user
        FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_password_reset_codes_expiration (expires_at)
) ENGINE=InnoDB;
