-- Restore custom-zone administration after delegation roles were constrained.
ALTER TABLE appartenance_zones
    MODIFY role_dans_zone ENUM(
        'membre',
        'admin_zone',
        'delegue_de_classe',
        'delegue_general'
    ) NOT NULL DEFAULT 'membre';
