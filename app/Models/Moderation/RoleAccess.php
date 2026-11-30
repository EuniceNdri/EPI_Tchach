<?php

class RoleAccess
{
    public static function isAdministrator(PDO $pdo, int $userId): bool
    {
        return in_array(self::accountRole($pdo, $userId), ['administrateur', 'admin'], true);
    }

    public static function isGlobalDelegate(PDO $pdo, int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $statement = $pdo->prepare(
            "SELECT 1
             FROM appartenance_zones membership
             JOIN zones zone ON zone.id = membership.zone_id
             WHERE membership.utilisateur_id = :user_id
               AND membership.role_dans_zone = 'delegue_general'
               AND zone.type_zone = 'delegation'
               AND zone.est_active = 1
               AND EXISTS (
                   SELECT 1 FROM utilisateurs account
                   WHERE account.id = membership.utilisateur_id AND account.role = 'etudiant'
               )
             LIMIT 1"
        );
        $statement->execute(['user_id' => $userId]);

        return (bool)$statement->fetchColumn();
    }

    public static function isClassDelegate(PDO $pdo, int $userId): bool
    {
        return self::classDelegateZoneIds($pdo, $userId) !== [];
    }

    /**
     * @return int[]
     */
    public static function classDelegateZoneIds(PDO $pdo, int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $statement = $pdo->prepare(
            "SELECT membership.zone_id
             FROM appartenance_zones membership
             JOIN zones zone ON zone.id = membership.zone_id
             WHERE membership.utilisateur_id = :user_id
               AND membership.role_dans_zone = 'delegue_de_classe'
               AND zone.type_zone = 'filiere'
               AND zone.est_active = 1
               AND EXISTS (
                   SELECT 1 FROM utilisateurs account
                   WHERE account.id = membership.utilisateur_id AND account.role = 'etudiant'
               )"
        );
        $statement->execute(['user_id' => $userId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function canViewAllZones(PDO $pdo, int $userId): bool
    {
        return self::isAdministrator($pdo, $userId);
    }

    public static function canManageZone(PDO $pdo, int $userId, int $zoneId): bool
    {
        return self::canAdministerZone($pdo, $userId, $zoneId);
    }

    public static function canAdministerZone(PDO $pdo, int $userId, int $zoneId): bool
    {
        if ($userId <= 0 || $zoneId <= 0) {
            return false;
        }
        if (self::isAdministrator($pdo, $userId)) {
            return true;
        }

        $statement = $pdo->prepare(
            "SELECT 1
             FROM zones zone
             LEFT JOIN appartenance_zones membership
               ON membership.zone_id = zone.id AND membership.utilisateur_id = :user_id
             LEFT JOIN zone_administrators zone_admin
               ON zone_admin.zone_id = zone.id AND zone_admin.utilisateur_id = :admin_user
             WHERE zone.id = :zone_id AND zone.est_active = 1
               AND (zone.createur_id = :creator_id OR zone_admin.utilisateur_id IS NOT NULL)
             LIMIT 1"
        );
        $statement->execute([
            'user_id' => $userId,
            'admin_user' => $userId,
            'zone_id' => $zoneId,
            'creator_id' => $userId,
        ]);
        return (bool)$statement->fetchColumn();
    }

    /** @return int[] */
    public static function manageableZoneIds(PDO $pdo, int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        if (self::isAdministrator($pdo, $userId)) {
            $statement = $pdo->query('SELECT id FROM zones WHERE est_active = 1 ORDER BY nom');
        } else {
            $statement = $pdo->prepare(
                "SELECT DISTINCT zone.id
                 FROM zones zone
                 LEFT JOIN zone_administrators zone_admin
                   ON zone_admin.zone_id = zone.id AND zone_admin.utilisateur_id = :admin_user
                 WHERE zone.est_active = 1
                   AND (zone.createur_id = :creator_id OR zone_admin.utilisateur_id IS NOT NULL)
                 ORDER BY zone.id"
            );
            $statement->execute([
                'admin_user' => $userId,
                'creator_id' => $userId,
            ]);
        }

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function canPublishAnnouncement(PDO $pdo, int $userId, int $categoryId): bool
    {
        if ($userId <= 0 || $categoryId <= 0) {
            return false;
        }
        if (self::isAdministrator($pdo, $userId)) {
            return true;
        }

        $statement = $pdo->prepare(
            "SELECT zone.id, zone.type_zone
             FROM categories category
             JOIN zones zone ON zone.id = category.zone_id
             WHERE category.id = :category_id
               AND category.est_active = 1
               AND zone.est_active = 1
             LIMIT 1"
        );
        $statement->execute(['category_id' => $categoryId]);
        $zone = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$zone) {
            return false;
        }

        if ($zone['type_zone'] === 'generale' && self::isGlobalDelegate($pdo, $userId)) {
            return true;
        }

        return self::canManageZone($pdo, $userId, (int)$zone['id'])
            || ($zone['type_zone'] === 'filiere'
                && in_array((int)$zone['id'], self::classDelegateZoneIds($pdo, $userId), true));
    }

    public static function canModerateReport(PDO $pdo, int $userId, int $reportId): bool
    {
        if ($userId <= 0 || $reportId <= 0) {
            return false;
        }
        if (self::isAdministrator($pdo, $userId)) {
            return true;
        }

        $statement = $pdo->prepare(
            "SELECT 1
             FROM signalements report
             LEFT JOIN publications publication
               ON report.type_cible = 'publication' AND publication.id = report.cible_id
             LEFT JOIN commentaires comment
               ON report.type_cible = 'commentaire' AND comment.id = report.cible_id
             LEFT JOIN publications comment_publication
               ON comment_publication.id = comment.publication_id
             LEFT JOIN categories category
               ON category.id = COALESCE(publication.categorie_id, comment_publication.categorie_id)
             LEFT JOIN zones zone ON zone.id = category.zone_id
             JOIN zones resolved_zone
               ON resolved_zone.id = COALESCE(report.zone_id, zone.id)
              AND resolved_zone.est_active = 1
             LEFT JOIN appartenance_zones membership
               ON membership.zone_id = resolved_zone.id
              AND membership.utilisateur_id = :user_id
             LEFT JOIN zone_administrators zone_admin
               ON zone_admin.zone_id = resolved_zone.id AND zone_admin.utilisateur_id = :admin_user
             WHERE report.id = :report_id
               AND (
                   resolved_zone.createur_id = :creator_id
                   OR zone_admin.utilisateur_id IS NOT NULL
                   OR (membership.role_dans_zone = 'delegue_de_classe' AND resolved_zone.type_zone = 'filiere')
                   OR (membership.role_dans_zone = 'delegue_general' AND resolved_zone.type_zone = 'delegation')
               )
             LIMIT 1"
        );
        $statement->execute([
            'user_id' => $userId,
            'admin_user' => $userId,
            'creator_id' => $userId,
            'report_id' => $reportId,
        ]);

        return (bool)$statement->fetchColumn();
    }

    private static function accountRole(PDO $pdo, int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }

        $statement = $pdo->prepare('SELECT role FROM utilisateurs WHERE id = :user_id LIMIT 1');
        $statement->execute(['user_id' => $userId]);
        return strtolower(trim((string)$statement->fetchColumn()));
    }
}
