CREATE TABLE IF NOT EXISTS zone_administrators (
    zone_id         INT UNSIGNED NOT NULL,
    utilisateur_id  INT UNSIGNED NOT NULL,
    attribue_par    INT UNSIGNED DEFAULT NULL,
    date_attribution DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (zone_id, utilisateur_id),
    INDEX idx_zone_administrators_user (utilisateur_id),
    FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (attribue_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO zone_administrators (zone_id, utilisateur_id, attribue_par)
SELECT id, createur_id, createur_id
FROM zones
WHERE createur_id IS NOT NULL;

INSERT IGNORE INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
SELECT createur_id, id, 'membre', NOW()
FROM zones
WHERE createur_id IS NOT NULL;

INSERT IGNORE INTO zone_administrators (zone_id, utilisateur_id)
SELECT zone_id, utilisateur_id
FROM appartenance_zones
WHERE role_dans_zone = 'admin_zone';

UPDATE appartenance_zones
SET role_dans_zone = 'membre'
WHERE role_dans_zone = 'admin_zone';
