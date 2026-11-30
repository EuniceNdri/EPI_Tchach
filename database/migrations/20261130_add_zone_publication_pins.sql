-- Add local zone-admin pinning without changing publication status semantics.
SET @publication_pin_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'publications'
      AND COLUMN_NAME = 'est_epingle'
);
SET @migration_sql = IF(
    @publication_pin_exists = 0,
    'ALTER TABLE publications ADD COLUMN est_epingle BOOLEAN NOT NULL DEFAULT FALSE AFTER commentaires_fermes',
    'DO 0'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
