CREATE TABLE zone_join_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zone_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    demande_par INT UNSIGNED NOT NULL,
    statut ENUM('en_attente', 'acceptee', 'refusee') NOT NULL DEFAULT 'en_attente',
    date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    traite_par INT UNSIGNED DEFAULT NULL,
    date_traitement DATETIME DEFAULT NULL,
    UNIQUE KEY uq_zone_join_request (zone_id, utilisateur_id),
    KEY idx_zone_join_request_status (zone_id, statut, date_demande),
    CONSTRAINT fk_zone_join_request_zone FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE CASCADE,
    CONSTRAINT fk_zone_join_request_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_zone_join_request_requested_by FOREIGN KEY (demande_par) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_zone_join_request_reviewed_by FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE zone_invite_links (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zone_id INT UNSIGNED NOT NULL,
    token CHAR(64) NOT NULL,
    cree_par INT UNSIGNED NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_zone_invite_link_zone (zone_id),
    UNIQUE KEY uq_zone_invite_link_token (token),
    CONSTRAINT fk_zone_invite_link_zone FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE CASCADE,
    CONSTRAINT fk_zone_invite_link_creator FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;
