<?php

require_once dirname(__DIR__, 3) . '/config/database.php';
require_once __DIR__ . '/../Moderation/RoleAccess.php';
require_once __DIR__ . '/../Publications/Attachment.php';

class Salon {
    private ?PDO $pdo;

    public function __construct(?PDO $pdo = null) {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } else {
            // Récupération automatique de la connexion globale si elle existe
            global $pdo;
            if (isset($pdo) && $pdo instanceof PDO) {
                $this->pdo = $pdo;
            } else {
                // Fallback via database.php si la fonction de connexion globale existe
                $this->pdo = function_exists('getPDO') ? getPDO() : null;
            }
        }
    }

    
    /**
     * Récupère toutes les zones avec leurs catégories associées et le compte de membres
     *
     * @return array
     */
    public function getZonesWithCategories(): array {
        if (!$this->pdo) {
            return [];
        }

        $zonesStmt = $this->pdo->query("
            SELECT z.*, 
                   (SELECT COUNT(*) FROM appartenance_zones WHERE zone_id = z.id) as membres_count,
                   (SELECT COUNT(*) FROM categories WHERE zone_id = z.id) as categories_count
            FROM zones z 
            ORDER BY z.type_zone ASC, z.nom ASC
        ");
        $zones = $zonesStmt ? $zonesStmt->fetchAll() : [];

        foreach ($zones as &$zone) {
            $catStmt = $this->pdo->prepare("
                SELECT c.*, 
                       (SELECT COUNT(*) FROM publications WHERE categorie_id = c.id) as publications_count
                FROM categories c 
                WHERE c.zone_id = :zone_id 
                ORDER BY c.ordre ASC, c.nom ASC
            ");
            $catStmt->execute(['zone_id' => $zone['id']]);
            $zone['categories'] = $catStmt->fetchAll();
        }

        return $zones;
    }

    public function getAdminZoneOverview(): array {
        if (!$this->pdo) {
            return [];
        }

        $statement = $this->pdo->query(
            "SELECT zone.id, zone.nom, zone.type_zone, zone.visibilite, zone.description,
                    zone.est_active, zone.est_generale, zone.createur_id, zone.date_creation,
                    creator.prenom AS creator_prenom, creator.nom AS creator_nom,
                    (SELECT COUNT(*) FROM appartenance_zones member WHERE member.zone_id = zone.id) AS members_count,
                    (SELECT COUNT(*) FROM categories category WHERE category.zone_id = zone.id AND category.est_active = 1) AS categories_count,
                    (SELECT COUNT(*) FROM signalements report
                     LEFT JOIN publications report_publication
                       ON report.type_cible = 'publication' AND report_publication.id = report.cible_id
                     LEFT JOIN commentaires report_comment
                       ON report.type_cible = 'commentaire' AND report_comment.id = report.cible_id
                     LEFT JOIN publications comment_publication
                       ON comment_publication.id = report_comment.publication_id
                     WHERE report.statut = 'en_attente'
                       AND COALESCE(report.zone_id, report_publication.zone_id, comment_publication.zone_id) = zone.id) AS pending_reports
             FROM zones zone
             LEFT JOIN utilisateurs creator ON creator.id = zone.createur_id
             ORDER BY zone.est_active DESC, zone.type_zone, zone.nom"
        );
        return $statement ? $statement->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function getAccessibleZones(int $userId, string $role, int $sharedZoneId = 0): array {
        if (!$this->pdo || $userId <= 0) {
            return [];
        }

        $canViewAll = RoleAccess::canViewAllZones($this->pdo, $userId);
        $statement = $this->pdo->prepare("
            SELECT z.id, z.nom, z.type_zone, z.visibilite, z.description, z.createur_id, z.est_generale,
                   az.role_dans_zone,
                   CASE WHEN zone_admin.utilisateur_id IS NOT NULL OR z.createur_id = :role_owner THEN 'admin_zone'
                        ELSE az.role_dans_zone END AS zone_display_role,
                   CASE WHEN az.utilisateur_id IS NOT NULL OR z.est_generale = 1 OR z.type_zone = 'generale' THEN 1 ELSE 0 END AS is_member,
                   (SELECT COUNT(*) FROM appartenance_zones members WHERE members.zone_id = z.id) AS membres_count
            FROM zones z
            LEFT JOIN appartenance_zones az
              ON az.zone_id = z.id AND az.utilisateur_id = :membership_user
            LEFT JOIN zone_administrators zone_admin
              ON zone_admin.zone_id = z.id AND zone_admin.utilisateur_id = :zone_admin_user
            WHERE z.est_active = 1
              AND (
                  :view_all = 1 
                  OR az.utilisateur_id IS NOT NULL 
                  OR z.visibilite = 'public'
                  OR EXISTS (SELECT 1 FROM zone_invitations zi WHERE zi.zone_id = z.id AND zi.invite_id = :invite_user AND zi.statut = 'en_attente')
                  OR z.id = :shared_zone
              )
            ORDER BY FIELD(z.type_zone, 'generale', 'filiere', 'professeurs', 'delegation', 'libre'), z.nom
        ");
        $statement->execute([
            'membership_user' => $userId,
            'role_owner' => $userId,
            'zone_admin_user' => $userId,
            'invite_user'     => $userId,
            'shared_zone'     => $sharedZoneId,
            'view_all'        => $canViewAll ? 1 : 0,
        ]);
        $zones = $statement->fetchAll(PDO::FETCH_ASSOC);

        if (!$zones) {
            return [];
        }

        $zoneIds = array_column($zones, 'id');
        $placeholders = implode(',', array_fill(0, count($zoneIds), '?'));
        $categoriesStatement = $this->pdo->prepare("
            SELECT c.id, c.zone_id, c.nom, c.description,
                   (SELECT COUNT(*) FROM publications p WHERE p.categorie_id = c.id AND p.est_signale = 0) AS publications_count
            FROM categories c
            WHERE c.est_active = 1 AND c.zone_id IN ($placeholders)
            ORDER BY c.ordre, c.nom
        ");
        $categoriesStatement->execute($zoneIds);
        $categoriesByZone = [];
        foreach ($categoriesStatement->fetchAll(PDO::FETCH_ASSOC) as $category) {
            $categoriesByZone[(int)$category['zone_id']][] = $category;
        }

        foreach ($zones as &$zone) {
            $zone['categories'] = $categoriesByZone[(int)$zone['id']] ?? [];
        }
        unset($zone);

        return $zones;
    }

    public function canAccessCategory(int $userId, int $categoryId, string $role): bool {
        if (!$this->pdo || $userId <= 0 || $categoryId <= 0) {
            return false;
        }

        $canViewAll = RoleAccess::canViewAllZones($this->pdo, $userId);
        $statement = $this->pdo->prepare("
            SELECT 1
            FROM categories c
            JOIN zones z ON z.id = c.zone_id
            WHERE c.id = :category_id
              AND c.est_active = 1
              AND z.est_active = 1
              AND (:can_view_all = 1 OR z.visibilite = 'public' OR EXISTS (
                  SELECT 1
                  FROM appartenance_zones membership
                  WHERE membership.utilisateur_id = :user_id
                    AND membership.zone_id = z.id
              ))
            LIMIT 1
        ");
        $statement->execute([
            'category_id' => $categoryId,
            'can_view_all' => $canViewAll ? 1 : 0,
            'user_id' => $userId,
        ]);

        return (bool)$statement->fetchColumn();
    }

    public function canAccessZone(int $userId, int $zoneId, string $role = ''): bool {
        if (!$this->pdo || $userId <= 0 || $zoneId <= 0) {
            return false;
        }

        if (RoleAccess::canViewAllZones($this->pdo, $userId)) {
            return true;
        }

        $statement = $this->pdo->prepare("
            SELECT 1
            FROM zones z
            WHERE z.id = :zone_id
              AND z.est_active = 1
              AND (z.visibilite = 'public' OR EXISTS (
                  SELECT 1
                  FROM appartenance_zones membership
                  WHERE membership.utilisateur_id = :user_id
                    AND membership.zone_id = z.id
              ))
            LIMIT 1
        ");
        $statement->execute([
            'zone_id' => $zoneId,
            'user_id' => $userId,
        ]);

        return (bool)$statement->fetchColumn();
    }

    public function getPublications(
        int $userId,
        string $role,
        string $view = 'latest',
        ?int $categoryId = null,
        int $limit = 50,
        ?int $zoneId = null,
        ?int $tagId = null,
        ?int $publicationId = null,
        ?string $typeFilter = null
    ): array {
        if (!$this->pdo || $userId <= 0) {
            return [];
        }

        $view = in_array($view, ['popular', 'saved'], true) ? $view : 'latest';
        $canViewAll = RoleAccess::canViewAllZones($this->pdo, $userId);
        $limit = max(1, min($limit, 100));
        $conditions = ["p.est_signale = 0"];
        $parameters = ['saved_user' => $userId, 'reaction_user' => $userId];

        if ($view === 'saved') {
            $conditions[] = 'saved.id IS NOT NULL';
        }
        if (!$canViewAll) {
            $conditions[] = "(z.visibilite = 'public' OR EXISTS (
                SELECT 1 FROM appartenance_zones member_access
                WHERE member_access.utilisateur_id = :access_user
                  AND member_access.zone_id = z.id
            ))";
            $parameters['access_user'] = $userId;
        }

        if ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'c.id = :category_id';
            $parameters['category_id'] = $categoryId;
        }
        if ($zoneId !== null && $zoneId > 0) {
            $conditions[] = 'z.id = :zone_id';
            $parameters['zone_id'] = $zoneId;
        }
        if ($tagId !== null && $tagId > 0) {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM publications_tags publication_tag
                WHERE publication_tag.publication_id = p.id AND publication_tag.tag_id = :tag_id
            )';
            $parameters['tag_id'] = $tagId;
        }
        if ($publicationId !== null && $publicationId > 0) {
            $conditions[] = 'p.id = :publication_id';
            $parameters['publication_id'] = $publicationId;
        }

        if ($typeFilter === 'annonce') {
            $conditions[] = "p.type_publication = 'annonce' AND (
                u.role IN ('administrateur', 'admin', 'professeur', 'delegue_general', 'delegue_de_classe', 'delegue', 'moderateur')
                OR EXISTS (
                    SELECT 1 FROM appartenance_zones az_role
                    WHERE az_role.utilisateur_id = u.id
                      AND az_role.role_dans_zone IN ('admin_zone', 'delegue_general', 'delegue_de_classe')
                )
            )";
        } elseif ($typeFilter === 'sondage') {
            $conditions[] = "p.type_publication IN ('sondage', 'question')";
        } elseif ($typeFilter === 'discussion') {
            $conditions[] = "p.type_publication = 'discussion'";
        }

        $pinnedOrder = "CASE WHEN p.est_epingle = 1 OR p.statut = 'epingle' THEN 1 ELSE 0 END DESC";
        $orderBy = $view === 'popular'
            ? $pinnedOrder . ', (likes_count + comments_count) DESC, likes_count DESC, p.date_creation DESC'
            : $pinnedOrder . ', p.date_creation DESC';

        $sql = "
            SELECT p.id, p.titre, p.contenu, p.type_publication, p.statut, p.date_creation,
                   p.est_epingle, p.commentaires_fermes,
                   u.id AS author_id, u.prenom, u.nom, u.role AS author_role, u.avatar_url,
                   c.id AS category_id, c.nom AS category_name,
                   z.id AS zone_id, z.nom AS zone_name, z.type_zone,
                   (SELECT COUNT(*) FROM reactions r
                    WHERE r.type_cible = 'publication'
                      AND r.cible_id = p.id) AS likes_count,
                   (
                       SELECT r2.type_reaction FROM reactions r2
                       WHERE r2.type_cible = 'publication' AND r2.cible_id = p.id AND r2.utilisateur_id = :reaction_user
                       LIMIT 1
                   ) AS user_reaction,
                   EXISTS (
                       SELECT 1 FROM reactions user_reaction
                       WHERE user_reaction.type_cible = 'publication'
                         AND user_reaction.cible_id = p.id
                         AND user_reaction.utilisateur_id = :reaction_user
                   ) AS user_liked,
                   (SELECT COUNT(*) FROM commentaires co
                    WHERE co.publication_id = p.id AND co.est_signale = 0) AS comments_count,
                   (SELECT COUNT(*) FROM pieces_jointes attachment
                    WHERE attachment.type_cible = 'publication' AND attachment.cible_id = p.id) AS attachment_count,
                   saved.id AS saved_id
            FROM publications p
            JOIN utilisateurs u ON u.id = p.utilisateur_id
            JOIN zones z ON z.id = p.zone_id AND z.est_active = 1
            LEFT JOIN categories c ON c.id = p.categorie_id AND c.est_active = 1
            LEFT JOIN publications_sauvegardees saved
              ON saved.publication_id = p.id AND saved.utilisateur_id = :saved_user
            WHERE " . implode(' AND ', $conditions) . "
            ORDER BY $orderBy
            LIMIT $limit
        ";
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPublicationPolls(array $publicationIds, int $userId): array {
        if (!$this->pdo || !$publicationIds || $userId <= 0) {
            return [];
        }

        $publicationIds = array_values(array_filter(array_map('intval', $publicationIds), static fn (int $id): bool => $id > 0));
        if (!$publicationIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($publicationIds), '?'));
        $statement = $this->pdo->prepare("
            SELECT option_row.id, option_row.publication_id, option_row.texte,
                   (SELECT COUNT(*) FROM sondage_votes vote WHERE vote.option_id = option_row.id) AS votes,
                   EXISTS (
                       SELECT 1 FROM sondage_votes user_vote
                       WHERE user_vote.option_id = option_row.id
                         AND user_vote.utilisateur_id = ?
                   ) AS user_voted
            FROM sondage_options option_row
            JOIN publications publication ON publication.id = option_row.publication_id
            WHERE option_row.publication_id IN ($placeholders)
              AND publication.type_publication IN ('sondage', 'question')
            ORDER BY option_row.publication_id, option_row.ordre, option_row.id
        ");
        $statement->execute(array_merge([$userId], $publicationIds));

        $polls = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $option) {
            $polls[(int)$option['publication_id']][] = $option;
        }

        return $polls;
    }

    public function getSalonDocuments(
        int $userId,
        string $role,
        ?int $categoryId = null,
        ?int $zoneId = null,
        int $limit = 100
    ): array {
        if (!$this->pdo || $userId <= 0) {
            return [];
        }

        $canViewAll = RoleAccess::canViewAllZones($this->pdo, $userId);
        $limit = max(1, min($limit, 200));
        $conditions = [
            "attachment.type_mime IN ('application/pdf', 'image/png', 'image/jpeg', 'image/gif')",
            'publication.est_signale = 0',
            '(comment.id IS NULL OR comment.est_signale = 0)',
        ];
        $parameters = [];

        if (!$canViewAll) {
            $conditions[] = "(zone.visibilite = 'public' OR EXISTS (
                SELECT 1 FROM appartenance_zones membership
                WHERE membership.utilisateur_id = :membership_user
                  AND membership.zone_id = zone.id
            ))";
            $parameters['membership_user'] = $userId;
        }
        if ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'category.id = :category_id';
            $parameters['category_id'] = $categoryId;
        }
        if ($zoneId !== null && $zoneId > 0) {
            $conditions[] = 'zone.id = :zone_id';
            $parameters['zone_id'] = $zoneId;
        }

        $statement = $this->pdo->prepare("
            SELECT attachment.id, attachment.nom_fichier, attachment.type_mime,
                   attachment.taille, attachment.date_upload,
                   publication.id AS publication_id, publication.titre,
                   category.id AS category_id,
                   category.nom AS category_name, zone.id AS zone_id, zone.nom AS zone_name,
                   author.prenom, author.nom
            FROM pieces_jointes attachment
            LEFT JOIN publications direct_publication
              ON attachment.type_cible = 'publication'
             AND direct_publication.id = attachment.cible_id
            LEFT JOIN commentaires comment
              ON attachment.type_cible = 'commentaire'
             AND comment.id = attachment.cible_id
            JOIN publications publication
              ON publication.id = COALESCE(direct_publication.id, comment.publication_id)
            JOIN zones zone ON zone.id = publication.zone_id AND zone.est_active = 1
            LEFT JOIN categories category ON category.id = publication.categorie_id AND category.est_active = 1
            JOIN utilisateurs author ON author.id = publication.utilisateur_id
            WHERE " . implode(' AND ', $conditions) . "
            ORDER BY attachment.id ASC
            LIMIT $limit
        ");
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function synchronizePublicationSolution(int $publicationId): void {
        if (!$this->pdo || $publicationId <= 0) {
            return;
        }

        $winner = $this->pdo->prepare("
            SELECT comment.id
            FROM commentaires comment
            LEFT JOIN reactions reaction
              ON reaction.type_cible = 'commentaire'
             AND reaction.cible_id = comment.id
             AND reaction.type_reaction = 'like'
            WHERE comment.publication_id = :publication_id
              AND comment.est_signale = 0
            GROUP BY comment.id
            HAVING COUNT(reaction.id) > 0
            ORDER BY COUNT(reaction.id) DESC, MIN(comment.date_creation), comment.id
            LIMIT 1
        ");
        $winner->execute(['publication_id' => $publicationId]);
        $winnerId = $winner->fetchColumn();

        $clear = $this->pdo->prepare('UPDATE commentaires SET est_solution = 0 WHERE publication_id = :publication_id');
        $clear->execute(['publication_id' => $publicationId]);
        if ($winnerId !== false) {
            $mark = $this->pdo->prepare('UPDATE commentaires SET est_solution = 1 WHERE id = :comment_id');
            $mark->execute(['comment_id' => (int)$winnerId]);
        }
    }

    public function getPublicationAttachments(array $publicationIds, int $userId): array {
        if (!$this->pdo || !$publicationIds || $userId <= 0) {
            return [];
        }

        $publicationIds = array_values(array_filter(array_map('intval', $publicationIds), static fn (int $id): bool => $id > 0));
        if (!$publicationIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($publicationIds), '?'));
        $statement = $this->pdo->prepare("
            SELECT attachment.id, attachment.cible_id AS publication_id,
                   attachment.nom_fichier, attachment.chemin_fichier,
                   attachment.type_mime, attachment.taille,
                   saved.id AS saved_id
            FROM pieces_jointes attachment
            LEFT JOIN pieces_jointes_sauvegardees saved
              ON saved.piece_jointe_id = attachment.id AND saved.utilisateur_id = ?
            WHERE attachment.type_cible = 'publication'
              AND attachment.cible_id IN ($placeholders)
            ORDER BY attachment.id ASC
        ");
        $statement->execute(array_merge([$userId], $publicationIds));
        $attachmentsByPublication = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $attachment) {
            $attachmentsByPublication[(int)$attachment['publication_id']][] = $attachment;
        }

        return $attachmentsByPublication;
    }

    public function getSavedAttachments(int $userId, string $role): array {
        if (!$this->pdo || $userId <= 0) {
            return [];
        }

        $canViewAll = RoleAccess::canViewAllZones($this->pdo, $userId);
        $statement = $this->pdo->prepare("
            SELECT attachment.id, attachment.nom_fichier, attachment.chemin_fichier,
                   attachment.type_mime, attachment.taille,
                   publication.id AS publication_id, publication.titre,
                   category.nom AS category_name, zone.nom AS zone_name
            FROM pieces_jointes_sauvegardees saved
            JOIN pieces_jointes attachment ON attachment.id = saved.piece_jointe_id
            LEFT JOIN publications direct_publication
              ON attachment.type_cible = 'publication'
             AND direct_publication.id = attachment.cible_id
            LEFT JOIN commentaires comment
              ON attachment.type_cible = 'commentaire'
             AND comment.id = attachment.cible_id
            JOIN publications publication
              ON publication.id = COALESCE(direct_publication.id, comment.publication_id)
            JOIN zones zone ON zone.id = publication.zone_id
            LEFT JOIN categories category ON category.id = publication.categorie_id
            WHERE saved.utilisateur_id = :user_id
              AND (:can_view_all = 1 OR zone.visibilite = 'public' OR EXISTS (
                  SELECT 1 FROM appartenance_zones membership
                  WHERE membership.utilisateur_id = :membership_user
                    AND membership.zone_id = zone.id
              ))
            ORDER BY saved.date_sauvegarde DESC
        ");
        $statement->execute([
            'user_id' => $userId,
            'membership_user' => $userId,
            'can_view_all' => $canViewAll ? 1 : 0,
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPopularPublications(int $userId, string $role, int $limit = 5): array {
        return $this->getPublications($userId, $role, 'popular', null, $limit);
    }

    public function getOnlineUsers(): array {
        if (!$this->pdo) {
            return [];
        }

        $statement = $this->pdo->query("
            SELECT u.id, u.prenom, u.nom, u.role, f.nom AS filiere, u.avatar_url
            FROM utilisateurs u
            LEFT JOIN filieres f ON f.id = u.filiere_id
            WHERE u.est_actif = 1
              AND u.derniere_activite >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
            ORDER BY u.prenom, u.nom
        ");

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function touchActivity(int $userId): bool {
        if (!$this->pdo || $userId <= 0) {
            return false;
        }

        $statement = $this->pdo->prepare('UPDATE utilisateurs SET derniere_activite = NOW() WHERE id = :user_id');
        return $statement->execute(['user_id' => $userId]);
    }

    public function toggleSavedPublication(int $userId, int $publicationId, string $role): ?bool {
        if (!$this->pdo || $userId <= 0 || $publicationId <= 0) {
            return null;
        }

        $canViewAll = RoleAccess::canViewAllZones($this->pdo, $userId);
        $check = $this->pdo->prepare("
            SELECT publication.id
            FROM publications publication
            JOIN zones zone ON zone.id = publication.zone_id
            LEFT JOIN categories category ON category.id = publication.categorie_id
            WHERE publication.id = :publication_id
              AND (publication.utilisateur_id = :publication_owner OR (
                  publication.est_signale = 0
                  AND (:can_view_all = 1 OR zone.visibilite = 'public' OR EXISTS (
                  SELECT 1 FROM appartenance_zones membership
                  WHERE membership.utilisateur_id = :user_id
                    AND membership.zone_id = zone.id
                  ))
              ))
            LIMIT 1
        ");
        $check->execute([
            'publication_id' => $publicationId,
            'publication_owner' => $userId,
            'can_view_all' => $canViewAll ? 1 : 0,
            'user_id' => $userId,
        ]);
        if (!$check->fetchColumn()) {
            return null;
        }

        $saved = $this->pdo->prepare('SELECT id FROM publications_sauvegardees WHERE utilisateur_id = :user_id AND publication_id = :publication_id');
        $saved->execute(['user_id' => $userId, 'publication_id' => $publicationId]);
        $savedId = $saved->fetchColumn();
        if ($savedId) {
            $delete = $this->pdo->prepare('DELETE FROM publications_sauvegardees WHERE id = :id');
            $delete->execute(['id' => $savedId]);
            return false;
        }

        $insert = $this->pdo->prepare('INSERT INTO publications_sauvegardees (utilisateur_id, publication_id) VALUES (:user_id, :publication_id)');
        $insert->execute(['user_id' => $userId, 'publication_id' => $publicationId]);
        return true;
    }

    public function toggleSavedAttachment(int $userId, int $attachmentId, string $role): ?bool {
        if (!$this->pdo || $userId <= 0 || $attachmentId <= 0) {
            return null;
        }

        $saved = $this->pdo->prepare('SELECT id FROM pieces_jointes_sauvegardees WHERE utilisateur_id = :user_id AND piece_jointe_id = :attachment_id');
        $saved->execute(['user_id' => $userId, 'attachment_id' => $attachmentId]);
        $savedId = $saved->fetchColumn();
        if ($savedId) {
            $delete = $this->pdo->prepare('DELETE FROM pieces_jointes_sauvegardees WHERE id = :id');
            $delete->execute(['id' => $savedId]);
            return false;
        }

        $canViewAll = RoleAccess::canViewAllZones($this->pdo, $userId);
        $check = $this->pdo->prepare("
            SELECT attachment.id
            FROM pieces_jointes attachment
            LEFT JOIN publications direct_publication
              ON attachment.type_cible = 'publication'
             AND direct_publication.id = attachment.cible_id
            LEFT JOIN commentaires comment
              ON attachment.type_cible = 'commentaire'
             AND comment.id = attachment.cible_id
            JOIN publications publication
              ON publication.id = COALESCE(direct_publication.id, comment.publication_id)
            JOIN zones zone ON zone.id = publication.zone_id
            LEFT JOIN categories category ON category.id = publication.categorie_id
            WHERE attachment.id = :attachment_id
              AND (
                (attachment.type_cible = 'publication' AND publication.utilisateur_id = :owner_user)
                OR (attachment.type_cible = 'commentaire' AND comment.utilisateur_id = :owner_user)
                OR (publication.est_signale = 0
                    AND (comment.id IS NULL OR comment.est_signale = 0)
                    AND (:can_view_all = 1 OR zone.visibilite = 'public' OR EXISTS (
                  SELECT 1 FROM appartenance_zones membership
                  WHERE membership.utilisateur_id = :user_id
                    AND membership.zone_id = zone.id
                    )))
              )
            LIMIT 1
        ");
        $check->execute([
            'attachment_id' => $attachmentId,
            'owner_user' => $userId,
            'can_view_all' => $canViewAll ? 1 : 0,
            'user_id' => $userId,
        ]);
        if (!$check->fetchColumn()) {
            return null;
        }

        $insert = $this->pdo->prepare('INSERT INTO pieces_jointes_sauvegardees (utilisateur_id, piece_jointe_id) VALUES (:user_id, :attachment_id)');
        $insert->execute(['user_id' => $userId, 'attachment_id' => $attachmentId]);
        return true;
    }

    /**
     * Crée une nouvelle zone et y ajoute automatiquement les étudiants de la filière si applicable
     *
     * @param string $nom
     * @param string $typeZone ('generale', 'filiere', 'professeurs', 'delegation')
     * @param string|null $description
     * @param int|null $createurId
     * @return int|false ID de la zone créée
     */
    public function createZone(
        string $nom, 
        string $typeZone = 'libre', 
        ?string $description = null, 
        ?int $createurId = null,
        string $visibilite = 'public',
        array $initialCategories = []
    ): int|false {
        if (!$this->pdo) {
            return false;
        }

        $nom = trim($nom);
        if ($nom === '') {
            return false;
        }
        $description = !empty($description) ? trim($description) : null;
        $visibilite = in_array($visibilite, ['public', 'prive'], true) ? $visibilite : 'public';
        $typeZone = in_array($typeZone, ['generale', 'filiere', 'professeurs', 'delegation', 'libre'], true) ? $typeZone : 'libre';

        $stmt = $this->pdo->prepare("
            INSERT INTO zones (nom, type_zone, visibilite, description, createur_id, est_generale)
            VALUES (:nom, :type_zone, :visibilite, :description, :createur_id, :est_generale)
        ");

        $success = $stmt->execute([
            'nom'         => $nom,
            'type_zone'   => $typeZone,
            'visibilite'  => $visibilite,
            'description' => $description,
            'createur_id' => $createurId,
            'est_generale' => $typeZone === 'generale' ? 1 : 0,
        ]);

        if (!$success) {
            return false;
        }

        $newZoneId = (int)$this->pdo->lastInsertId();

        // Keep institutional zone roles separate from local zone administration.
        if ($createurId && $createurId > 0) {
        $insertMember = $this->pdo->prepare("
                INSERT INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
            VALUES (:user_id, :zone_id, 'membre', NOW())
            ON DUPLICATE KEY UPDATE date_ajout = date_ajout
            ");
        $insertMember->execute([
                'user_id' => $createurId,
                'zone_id' => $newZoneId
            ]);
        $insertAdmin = $this->pdo->prepare(
            'INSERT INTO zone_administrators (zone_id, utilisateur_id, attribue_par) VALUES (:zone_id, :user_id, :assigned_by)'
        );
        $insertAdmin->execute([
            'zone_id' => $newZoneId,
            'user_id' => $createurId,
            'assigned_by' => $createurId,
        ]);
        }

        // Création des catégories initiales (au moins une catégorie par défaut)
        if (empty($initialCategories)) {
            $initialCategories = ['Général'];
        }
        $catStmt = $this->pdo->prepare("
            INSERT INTO categories (zone_id, nom, slug, description, ordre)
            VALUES (:zone_id, :nom, :slug, :description, :ordre)
        ");
        $order = 1;
        foreach ($initialCategories as $catName) {
            $catName = trim((string)$catName);
            if ($catName === '') continue;
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $catName), '-')) ?: 'salon-' . $order;
            $catStmt->execute([
                'zone_id'     => $newZoneId,
                'nom'         => $catName,
                'slug'        => $slug,
                'description' => "Salon d'échange " . $catName,
                'ordre'       => $order++
            ]);
        }

        // Si c'est une zone de filière, rattacher automatiquement les étudiants dont la filière correspond
        if ($typeZone === 'filiere') {
            $cleanName = str_ireplace('Filière ', '', $nom);
            $userStmt = $this->pdo->prepare("
                SELECT id FROM utilisateurs 
                WHERE role = 'etudiant' 
                  AND (
                      LOWER(filiere) = LOWER(:exact) 
                      OR LOWER(filiere) LIKE LOWER(:pattern)
                  )
            ");
            $userStmt->execute([
                'exact'   => $cleanName,
                'pattern' => '%' . $cleanName . '%'
            ]);
            $users = $userStmt->fetchAll();

            $insertMembre = $this->pdo->prepare("
                INSERT IGNORE INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
                VALUES (:user_id, :zone_id, 'membre', NOW())
            ");

            foreach ($users as $u) {
                $insertMembre->execute([
                    'user_id' => (int)$u['id'],
                    'zone_id' => $newZoneId
                ]);
            }

            // Marquer les notifications de demande pour cette filière comme lues
            $notifStmt = $this->pdo->prepare("
                UPDATE notifications 
                SET lu = 1 
                WHERE type_notification = 'demande_creation_zone' 
                  AND LOWER(contenu) LIKE LOWER(:pattern)
            ");
            $notifStmt->execute(['pattern' => '%' . $cleanName . '%']);
        }

        return $newZoneId;
    }

    /**
     * Rejoindre une zone publique ou demander l'accès à une zone privée.
     */
    public function joinZone(int $userId, int $zoneId): array {
        if ($userId <= 0 || $zoneId <= 0 || !$this->pdo) {
            return ['success' => false, 'message' => 'Paramètres invalides.'];
        }

        $stmt = $this->pdo->prepare("SELECT id, nom, visibilite, est_active FROM zones WHERE id = ? LIMIT 1");
        $stmt->execute([$zoneId]);
        $zone = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$zone || (int)$zone['est_active'] === 0) {
            return ['success' => false, 'message' => 'Zone introuvable ou inactive.'];
        }

        // Vérifier si déjà membre
        if ($this->isZoneMember($userId, $zoneId)) {
            return ['success' => true, 'message' => 'Vous êtes déjà membre de cette zone.'];
        }

        if ($zone['visibilite'] === 'prive') {
            $legacyInvitation = $this->pdo->prepare(
                "SELECT invite_par FROM zone_invitations WHERE zone_id = ? AND invite_id = ? AND statut = 'en_attente' LIMIT 1"
            );
            $legacyInvitation->execute([$zoneId, $userId]);
            $inviterId = (int)($legacyInvitation->fetchColumn() ?: $userId);
            return $this->createZoneJoinRequest($userId, $zoneId, $inviterId);
        }

        $ins = $this->pdo->prepare("
            INSERT INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
            VALUES (?, ?, 'membre', NOW())
            ON DUPLICATE KEY UPDATE date_ajout = NOW()
        ");
        $ins->execute([$userId, $zoneId]);

        return ['success' => true, 'message' => "Vous avez rejoint la zone « {$zone['nom']} »."];
    }

    private function createZoneJoinRequest(int $userId, int $zoneId, int $requestedBy): array {
        if (!$this->pdo) {
            return ['success' => false, 'message' => 'La base de données est indisponible.'];
        }

        $pending = $this->pdo->prepare(
            "SELECT id FROM zone_join_requests WHERE zone_id = :zone_id AND utilisateur_id = :user_id AND statut = 'en_attente' LIMIT 1"
        );
        $pending->execute(['zone_id' => $zoneId, 'user_id' => $userId]);
        if ($pending->fetchColumn()) {
            return ['success' => true, 'message' => 'Votre demande est déjà en attente de validation par un administrateur.'];
        }

        $zoneStatement = $this->pdo->prepare('SELECT nom FROM zones WHERE id = :zone_id AND est_active = 1 LIMIT 1');
        $zoneStatement->execute(['zone_id' => $zoneId]);
        $zoneName = $zoneStatement->fetchColumn();
        if (!is_string($zoneName)) {
            return ['success' => false, 'message' => 'Zone introuvable ou inactive.'];
        }

        $request = $this->pdo->prepare(
            "INSERT INTO zone_join_requests (zone_id, utilisateur_id, demande_par, statut, date_demande, traite_par, date_traitement)
             VALUES (:zone_id, :user_id, :requested_by, 'en_attente', NOW(), NULL, NULL)
             ON DUPLICATE KEY UPDATE demande_par = VALUES(demande_par), statut = 'en_attente',
                                     date_demande = NOW(), traite_par = NULL, date_traitement = NULL"
        );
        $request->execute([
            'zone_id' => $zoneId,
            'user_id' => $userId,
            'requested_by' => max(1, $requestedBy),
        ]);

        $nameStatement = $this->pdo->prepare('SELECT prenom, nom FROM utilisateurs WHERE id = :user_id LIMIT 1');
        $nameStatement->execute(['user_id' => $userId]);
        $requester = $nameStatement->fetch(PDO::FETCH_ASSOC) ?: [];
        $requesterName = trim((string)($requester['prenom'] ?? '') . ' ' . (string)($requester['nom'] ?? ''));
        $adminStatement = $this->pdo->prepare(
            'SELECT utilisateur_id FROM zone_administrators WHERE zone_id = :zone_id
             UNION SELECT createur_id FROM zones WHERE id = :owner_zone AND createur_id IS NOT NULL'
        );
        $adminStatement->execute(['zone_id' => $zoneId, 'owner_zone' => $zoneId]);
        $notification = $this->pdo->prepare(
            "INSERT INTO notifications (utilisateur_id, type_notification, contenu, lien, date_creation)
             VALUES (:user_id, 'zone_join_request', :content, :link, NOW())"
        );
        $requestUrl = url('zones/manage?zone_id=' . $zoneId . '#zone-join-requests');
        foreach ($adminStatement->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
            $notification->execute([
                'user_id' => (int)$adminId,
                'content' => "{$requesterName} demande à rejoindre la zone « {$zoneName} ».",
                'link' => $requestUrl,
            ]);
        }

        return [
            'success' => true,
            'message' => "Votre demande pour rejoindre « {$zoneName} » a été envoyée aux administrateurs.",
        ];
    }

    public function getZoneJoinRequestStatus(int $userId, int $zoneId): ?string {
        if (!$this->pdo || $userId <= 0 || $zoneId <= 0) {
            return null;
        }
        $statement = $this->pdo->prepare(
            "SELECT statut FROM zone_join_requests WHERE zone_id = :zone_id AND utilisateur_id = :user_id LIMIT 1"
        );
        $statement->execute(['zone_id' => $zoneId, 'user_id' => $userId]);
        $status = $statement->fetchColumn();
        return is_string($status) ? $status : null;
    }

    public function getOrCreateZoneInviteToken(int $userId, int $zoneId): ?string {
        if (!$this->pdo || $userId <= 0 || $zoneId <= 0 || !$this->isZoneMember($userId, $zoneId)) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $insert = $this->pdo->prepare(
            'INSERT INTO zone_invite_links (zone_id, token, cree_par) VALUES (:zone_id, :token, :creator)
             ON DUPLICATE KEY UPDATE zone_id = VALUES(zone_id)'
        );
        $insert->execute(['zone_id' => $zoneId, 'token' => $token, 'creator' => $userId]);
        $statement = $this->pdo->prepare('SELECT token FROM zone_invite_links WHERE zone_id = :zone_id LIMIT 1');
        $statement->execute(['zone_id' => $zoneId]);
        $storedToken = $statement->fetchColumn();
        return is_string($storedToken) ? $storedToken : null;
    }

    public function getZoneByInviteToken(string $token): ?array {
        if (!$this->pdo || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $statement = $this->pdo->prepare(
            'SELECT zone.id, zone.nom, zone.visibilite, zone.est_active
             FROM zone_invite_links link
             JOIN zones zone ON zone.id = link.zone_id
             WHERE link.token = :token LIMIT 1'
        );
        $statement->execute(['token' => $token]);
        $zone = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($zone) && (int)$zone['est_active'] === 1 ? $zone : null;
    }

    /**
     * Quitter une zone
     */
    public function leaveZone(int $userId, int $zoneId): array {
        if ($userId <= 0 || $zoneId <= 0 || !$this->pdo) {
            return ['success' => false, 'message' => 'Paramètres invalides.'];
        }

        $stmt = $this->pdo->prepare("SELECT id, nom, est_generale, type_zone FROM zones WHERE id = ? LIMIT 1");
        $stmt->execute([$zoneId]);
        $zone = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$zone) {
            return ['success' => false, 'message' => 'Zone introuvable.'];
        }

        if ((int)$zone['est_generale'] === 1 || $zone['type_zone'] === 'generale') {
            return ['success' => false, 'message' => 'Vous ne pouvez pas quitter la Zone Générale.'];
        }

        if (RoleAccess::canAdministerZone($this->pdo, $userId, $zoneId)) {
            $adminCountStmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM zone_administrators
                WHERE zone_id = ?
            ");
            $adminCountStmt->execute([$zoneId]);
            $adminCount = (int)$adminCountStmt->fetchColumn();

            if ($adminCount <= 1) {
                // Vérifier s'il y a d'autres membres
                $membersCountStmt = $this->pdo->prepare("
                    SELECT COUNT(*) FROM appartenance_zones 
                    WHERE zone_id = ? AND utilisateur_id <> ?
                ");
                $membersCountStmt->execute([$zoneId, $userId]);
                $otherMembers = (int)$membersCountStmt->fetchColumn();

                if ($otherMembers > 0) {
                    return [
                        'success' => false, 
                        'message' => 'Vous êtes le seul administrateur de cette zone. Nommez un autre administrateur ou transférez la propriété avant de la quitter.'
                    ];
                }
            }
        }

        if ((int)$zone['createur_id'] === $userId && RoleAccess::canAdministerZone($this->pdo, $userId, $zoneId)) {
            $nextOwnerStatement = $this->pdo->prepare(
                'SELECT utilisateur_id FROM zone_administrators WHERE zone_id = :zone_id AND utilisateur_id <> :user_id ORDER BY date_attribution LIMIT 1'
            );
            $nextOwnerStatement->execute(['zone_id' => $zoneId, 'user_id' => $userId]);
            $nextOwnerId = (int)$nextOwnerStatement->fetchColumn();
            if ($nextOwnerId > 0) {
                $this->pdo->prepare('UPDATE zones SET createur_id = :creator_id WHERE id = :zone_id')
                    ->execute(['creator_id' => $nextOwnerId, 'zone_id' => $zoneId]);
                $this->pdo->prepare(
                    'DELETE FROM zone_administrators WHERE zone_id = :zone_id AND utilisateur_id = :former_owner'
                )->execute(['zone_id' => $zoneId, 'former_owner' => $userId]);
            } else {
                $this->pdo->prepare('UPDATE zones SET createur_id = NULL WHERE id = :zone_id')
                    ->execute(['zone_id' => $zoneId]);
                $this->pdo->prepare(
                    'DELETE FROM zone_administrators WHERE zone_id = :zone_id AND utilisateur_id = :former_owner'
                )->execute(['zone_id' => $zoneId, 'former_owner' => $userId]);
            }
        } elseif (RoleAccess::canAdministerZone($this->pdo, $userId, $zoneId)) {
            $this->pdo->prepare(
                'DELETE FROM zone_administrators WHERE zone_id = :zone_id AND utilisateur_id = :user_id'
            )->execute(['zone_id' => $zoneId, 'user_id' => $userId]);
        }

        $del = $this->pdo->prepare("DELETE FROM appartenance_zones WHERE utilisateur_id = ? AND zone_id = ?");
        $del->execute([$userId, $zoneId]);

        return ['success' => true, 'message' => "Vous avez quitté la zone « {$zone['nom']} »."];
    }

    /**
     * Invite a zone member by account identifier; private zones require admin approval.
     */
    public function inviteToZone(int $inviterId, int $zoneId, int $invitedUserId): array {
        if ($inviterId <= 0 || $zoneId <= 0 || $invitedUserId <= 0 || !$this->pdo) {
            return ['success' => false, 'message' => 'Paramètres invalides.'];
        }

        if ($inviterId === $invitedUserId) {
            return ['success' => false, 'message' => 'Vous ne pouvez pas vous inviter vous-même.'];
        }

        $userRoleStmt = $this->pdo->prepare("SELECT role, prenom, nom FROM utilisateurs WHERE id = ? LIMIT 1");
        $userRoleStmt->execute([$inviterId]);
        $inviterUser = $userRoleStmt->fetch(PDO::FETCH_ASSOC);

        if (!$this->isZoneMember($inviterId, $zoneId)) {
            return ['success' => false, 'message' => 'Seuls les membres de la zone peuvent inviter des personnes.'];
        }

        $zoneStmt = $this->pdo->prepare("SELECT id, nom, visibilite, est_active FROM zones WHERE id = ? LIMIT 1");
        $zoneStmt->execute([$zoneId]);
        $zone = $zoneStmt->fetch(PDO::FETCH_ASSOC);
        if (!$zone || (int)$zone['est_active'] !== 1) {
            return ['success' => false, 'message' => 'Zone introuvable ou inactive.'];
        }

        // Vérifier si la personne invitée existe et est active
        $targetStmt = $this->pdo->prepare("SELECT id, prenom, nom FROM utilisateurs WHERE id = ? AND est_actif = 1 LIMIT 1");
        $targetStmt->execute([$invitedUserId]);
        $targetUser = $targetStmt->fetch(PDO::FETCH_ASSOC);
        if (!$targetUser) {
            return ['success' => false, 'message' => 'Utilisateur cible introuvable.'];
        }

        // Vérifier si déjà membre
        if ($this->isZoneMember($invitedUserId, $zoneId)) {
            return ['success' => false, 'message' => "{$targetUser['prenom']} {$targetUser['nom']} est déjà membre de cette zone."];
        }

        $inviterFullName = trim(($inviterUser['prenom'] ?? '') . ' ' . ($inviterUser['nom'] ?? ''));
        if ($zone['visibilite'] === 'prive') {
            $result = $this->createZoneJoinRequest($invitedUserId, $zoneId, $inviterId);
            if (!$result['success']) {
                return $result;
            }
            $notifStmt = $this->pdo->prepare(
                "INSERT INTO notifications (utilisateur_id, type_notification, contenu, lien, date_creation)
                 VALUES (?, 'zone_invitation_pending', ?, ?, NOW())"
            );
            $inviteToken = $this->getOrCreateZoneInviteToken($inviterId, $zoneId);
            $inviteLink = $inviteToken !== null
                ? url('login?zone_invite_token=' . rawurlencode($inviteToken))
                : url("salon?zone={$zoneId}");
            $notifStmt->execute([
                $invitedUserId,
                "{$inviterFullName} vous propose de rejoindre « {$zone['nom']} ». Un administrateur doit approuver l’accès.",
                $inviteLink,
            ]);
            return [
                'success' => true,
                'message' => "La demande pour {$targetUser['prenom']} {$targetUser['nom']} a été envoyée aux administrateurs de la zone.",
            ];
        }

        $this->pdo->prepare(
            "INSERT INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
             VALUES (?, ?, 'membre', NOW()) ON DUPLICATE KEY UPDATE date_ajout = NOW()"
        )->execute([$invitedUserId, $zoneId]);
        $notifStmt = $this->pdo->prepare(
            "INSERT INTO notifications (utilisateur_id, type_notification, contenu, lien, date_creation)
             VALUES (?, 'zone_invitation', ?, ?, NOW())"
        );
        $notifStmt->execute([
            $invitedUserId,
            "{$inviterFullName} vous a ajouté à la zone publique « {$zone['nom']} ».",
            url("salon?zone={$zoneId}"),
        ]);
        return ['success' => true, 'message' => "{$targetUser['prenom']} {$targetUser['nom']} a rejoint la zone publique."];
    }

    /**
     * Répondre à une invitation de zone (accepter ou refuser)
     */
    public function respondToZoneInvitation(int $userId, int $invitationId, string $decision): array {
        if ($userId <= 0 || $invitationId <= 0 || !$this->pdo) {
            return ['success' => false, 'message' => 'Paramètres invalides.'];
        }

        $decision = ($decision === 'acceptee') ? 'acceptee' : 'refusee';

        $stmt = $this->pdo->prepare("
            SELECT zi.*, z.nom AS zone_nom, z.visibilite
            FROM zone_invitations zi
            JOIN zones z ON z.id = zi.zone_id
            WHERE zi.id = ? AND zi.invite_id = ? AND zi.statut = 'en_attente'
            LIMIT 1
        ");
        $stmt->execute([$invitationId, $userId]);
        $invitation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$invitation) {
            return ['success' => false, 'message' => 'Invitation introuvable ou déjà traitée.'];
        }

        if ($decision === 'acceptee' && $invitation['visibilite'] === 'prive') {
            $requestResult = $this->createZoneJoinRequest(
                $userId,
                (int)$invitation['zone_id'],
                (int)$invitation['invite_par']
            );
            if (!$requestResult['success']) {
                return $requestResult;
            }
            $this->pdo->prepare(
                "UPDATE zone_invitations SET statut = 'acceptee', date_reponse = NOW() WHERE id = :id"
            )->execute(['id' => $invitationId]);
            return [
                'success' => true,
                'message' => "Votre demande pour rejoindre « {$invitation['zone_nom']} » attend maintenant la validation d’un administrateur.",
            ];
        }

        $up = $this->pdo->prepare("
            UPDATE zone_invitations 
            SET statut = :decision, date_reponse = NOW()
            WHERE id = :id
        ");
        $up->execute([
            'decision' => $decision,
            'id'       => $invitationId
        ]);

        if ($decision === 'acceptee') {
            // Ajouter à appartenance_zones
            $ins = $this->pdo->prepare("
                INSERT INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
                VALUES (?, ?, 'membre', NOW())
                ON DUPLICATE KEY UPDATE date_ajout = NOW()
            ");
            $ins->execute([$userId, (int)$invitation['zone_id']]);

            // Notifier l'admin inviteur
            $userStmt = $this->pdo->prepare("SELECT prenom, nom FROM utilisateurs WHERE id = ? LIMIT 1");
            $userStmt->execute([$userId]);
            $me = $userStmt->fetch(PDO::FETCH_ASSOC);
            $myName = trim(($me['prenom'] ?? '') . ' ' . ($me['nom'] ?? ''));

            $notifAdmin = $this->pdo->prepare("
                INSERT INTO notifications (utilisateur_id, type_notification, contenu, lien, date_creation)
                VALUES (?, 'zone_invitation_acceptee', ?, ?, NOW())
            ");
            $notifAdmin->execute([
                (int)$invitation['invite_par'],
                "{$myName} a accepté votre invitation pour la zone « {$invitation['zone_nom']} ».",
                url("salon?zone=" . (int)$invitation['zone_id'])
            ]);

            return ['success' => true, 'message' => "Vous avez rejoint la zone « {$invitation['zone_nom']} » !"];
        }

        return ['success' => true, 'message' => "Vous avez décliné l'invitation pour la zone « {$invitation['zone_nom']} »."];
    }

    /**
     * Récupère les invitations en attente pour un utilisateur
     */
    public function getUserZoneInvitations(int $userId): array {
        if ($userId <= 0 || !$this->pdo) {
            return [];
        }

        $stmt = $this->pdo->prepare("
            SELECT zi.*, z.nom AS zone_nom, z.description AS zone_description, z.visibilite,
                   u.prenom AS inviter_prenom, u.nom AS inviter_nom, u.avatar_url AS inviter_avatar
            FROM zone_invitations zi
            JOIN zones z ON z.id = zi.zone_id
            JOIN utilisateurs u ON u.id = zi.invite_par
            WHERE zi.invite_id = ? AND zi.statut = 'en_attente' AND z.est_active = 1
            ORDER BY zi.date_invitation DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getManagedZoneInvitations(int $userId, int $zoneId): array {
        if (!$this->pdo || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            return [];
        }

        $statement = $this->pdo->prepare(
            "SELECT invitation.id, invitation.invite_id, invitation.date_invitation,
                    account.prenom, account.nom, account.email
             FROM zone_invitations invitation
             JOIN utilisateurs account ON account.id = invitation.invite_id
             WHERE invitation.zone_id = :zone_id AND invitation.statut = 'en_attente'
             ORDER BY invitation.date_invitation DESC"
        );
        $statement->execute(['zone_id' => $zoneId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getManagedZoneInvitationHistory(int $userId, int $zoneId): array {
        if (!$this->pdo || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            return [];
        }

        $statement = $this->pdo->prepare(
            "SELECT invitation.id, invitation.statut, invitation.date_invitation, invitation.date_reponse,
                    account.prenom, account.nom, account.email
             FROM zone_invitations invitation
             JOIN utilisateurs account ON account.id = invitation.invite_id
             WHERE invitation.zone_id = :zone_id AND invitation.statut <> 'en_attente'
             ORDER BY COALESCE(invitation.date_reponse, invitation.date_invitation) DESC
             LIMIT 30"
        );
        $statement->execute(['zone_id' => $zoneId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getManagedZonePublications(int $userId, int $zoneId): array {
        if (!$this->pdo || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            return [];
        }

        $statement = $this->pdo->prepare(
            "SELECT publication.id, publication.titre, publication.contenu, publication.type_publication,
                    publication.statut, publication.est_epingle, publication.commentaires_fermes,
                    publication.date_creation, account.prenom, account.nom,
                    (SELECT COUNT(*) FROM commentaires comment WHERE comment.publication_id = publication.id) AS comments_count
             FROM publications publication
             JOIN utilisateurs account ON account.id = publication.utilisateur_id
             WHERE publication.zone_id = :zone_id
             ORDER BY publication.date_creation DESC
             LIMIT 50"
        );
        $statement->execute(['zone_id' => $zoneId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getManagedZoneComments(int $userId, int $zoneId): array {
        if (!$this->pdo || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            return [];
        }

        $statement = $this->pdo->prepare(
            'SELECT comment.id, comment.publication_id, comment.contenu, comment.est_epingle,
                    comment.date_creation, comment_author.prenom, comment_author.nom,
                    publication.titre
             FROM commentaires comment
             JOIN publications publication ON publication.id = comment.publication_id
             JOIN utilisateurs comment_author ON comment_author.id = comment.utilisateur_id
             WHERE publication.zone_id = :zone_id
             ORDER BY comment.date_creation DESC
             LIMIT 50'
        );
        $statement->execute(['zone_id' => $zoneId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function moderateManagedZoneContent(int $userId, int $zoneId, string $target, int $targetId, string $action): void {
        if (!$this->pdo || $targetId <= 0
            || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas modérer le contenu de cette zone.');
        }

        if ($target === 'publication') {
            $select = $this->pdo->prepare(
                'SELECT est_epingle, commentaires_fermes FROM publications
                 WHERE id = :content_id AND zone_id = :zone_id LIMIT 1'
            );
            $select->execute(['content_id' => $targetId, 'zone_id' => $zoneId]);
            $publication = $select->fetch(PDO::FETCH_ASSOC);
            if (!$publication) {
                throw new InvalidArgumentException('Publication introuvable dans cette zone.');
            }

            if ($action === 'pin') {
                $statement = $this->pdo->prepare(
                    'UPDATE publications SET est_epingle = :pinned
                     WHERE id = :content_id AND zone_id = :zone_id'
                );
                $statement->execute([
                    'pinned' => (int)!$publication['est_epingle'],
                    'content_id' => $targetId,
                    'zone_id' => $zoneId,
                ]);
                return;
            }
            if ($action === 'comments') {
                $statement = $this->pdo->prepare(
                    'UPDATE publications SET commentaires_fermes = :closed
                     WHERE id = :content_id AND zone_id = :zone_id'
                );
                $statement->execute([
                    'closed' => (int)!$publication['commentaires_fermes'],
                    'content_id' => $targetId,
                    'zone_id' => $zoneId,
                ]);
                return;
            }
            if ($action === 'delete') {
                $attachments = Attachment::findForTarget($this->pdo, 'publication', $targetId);
                $this->pdo->beginTransaction();
                try {
                    $delete = $this->pdo->prepare(
                        'DELETE FROM publications WHERE id = :content_id AND zone_id = :zone_id'
                    );
                    $delete->execute(['content_id' => $targetId, 'zone_id' => $zoneId]);
                    if ($delete->rowCount() !== 1) {
                        throw new InvalidArgumentException('La publication a déjà été supprimée.');
                    }
                    $this->pdo->commit();
                    Attachment::removeStoredFiles($this->pdo, $attachments);
                    return;
                } catch (Throwable $exception) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $exception;
                }
            }
        } elseif ($target === 'comment' && in_array($action, ['pin', 'delete'], true)) {
            $select = $this->pdo->prepare(
                'SELECT comment.est_epingle
                 FROM commentaires comment
                 JOIN publications publication ON publication.id = comment.publication_id
                 WHERE comment.id = :comment_id AND publication.zone_id = :zone_id LIMIT 1'
            );
            $select->execute(['comment_id' => $targetId, 'zone_id' => $zoneId]);
            $isPinned = $select->fetchColumn();
            if ($isPinned === false) {
                throw new InvalidArgumentException('Commentaire introuvable dans cette zone.');
            }
            if ($action === 'pin') {
                $statement = $this->pdo->prepare(
                    'UPDATE commentaires SET est_epingle = :pinned
                     WHERE id = :comment_id AND publication_id IN
                       (SELECT id FROM publications WHERE zone_id = :zone_id)'
                );
                $statement->execute([
                    'pinned' => (int)!$isPinned,
                    'comment_id' => $targetId,
                    'zone_id' => $zoneId,
                ]);
                return;
            }

            $attachments = Attachment::findForTarget($this->pdo, 'commentaire', $targetId);
            $delete = $this->pdo->prepare(
                'DELETE comment FROM commentaires comment
                 JOIN publications publication ON publication.id = comment.publication_id
                 WHERE comment.id = :comment_id AND publication.zone_id = :zone_id'
            );
            $delete->execute(['comment_id' => $targetId, 'zone_id' => $zoneId]);
            if ($delete->rowCount() !== 1) {
                throw new InvalidArgumentException('Le commentaire a déjà été supprimé.');
            }
            Attachment::removeStoredFiles($this->pdo, $attachments);
            return;
        }

        throw new InvalidArgumentException('Action de modération invalide.');
    }

    public function reorderManagedCategory(int $userId, int $zoneId, int $categoryId, string $direction): void {
        if (!$this->pdo || $categoryId <= 0 || !in_array($direction, ['up', 'down'], true)
            || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas réordonner les salons de cette zone.');
        }

        $statement = $this->pdo->prepare(
            'SELECT id, ordre FROM categories WHERE zone_id = :zone_id AND est_active = 1 ORDER BY ordre, nom, id'
        );
        $statement->execute(['zone_id' => $zoneId]);
        $orderedCategories = $statement->fetchAll(PDO::FETCH_ASSOC);
        $index = null;
        foreach ($orderedCategories as $position => $category) {
            if ((int)$category['id'] === $categoryId) {
                $index = $position;
                break;
            }
        }
        if ($index === null) {
            throw new InvalidArgumentException('Salon introuvable dans cette zone.');
        }
        $neighbor = $direction === 'up' ? $index - 1 : $index + 1;
        if (!isset($orderedCategories[$neighbor])) {
            return;
        }

        $this->pdo->beginTransaction();
        try {
            [$orderedCategories[$index], $orderedCategories[$neighbor]] =
                [$orderedCategories[$neighbor], $orderedCategories[$index]];
            $update = $this->pdo->prepare(
                'UPDATE categories SET ordre = :ordre WHERE id = :category_id AND zone_id = :zone_id'
            );
            foreach ($orderedCategories as $position => $category) {
                $update->execute([
                    'ordre' => $position + 1,
                    'category_id' => (int)$category['id'],
                    'zone_id' => $zoneId,
                ]);
            }
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function getManagedZoneJoinRequests(int $userId, int $zoneId): array {
        if (!$this->pdo || !RoleAccess::canAdministerZone($this->pdo, $userId, $zoneId)) {
            return [];
        }
        $statement = $this->pdo->prepare(
            "SELECT request.id, request.utilisateur_id, request.demande_par, request.date_demande,
                    account.prenom, account.nom, account.email,
                    inviter.prenom AS inviter_prenom, inviter.nom AS inviter_nom
             FROM zone_join_requests request
             JOIN utilisateurs account ON account.id = request.utilisateur_id
             JOIN utilisateurs inviter ON inviter.id = request.demande_par
             WHERE request.zone_id = :zone_id AND request.statut = 'en_attente'
             ORDER BY request.date_demande ASC"
        );
        $statement->execute(['zone_id' => $zoneId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function reviewZoneJoinRequest(int $adminId, int $zoneId, int $requestId, string $decision): array {
        if (!$this->pdo || $requestId <= 0
            || !RoleAccess::canAdministerZone($this->pdo, $adminId, $zoneId)) {
            return ['success' => false, 'message' => 'Vous ne pouvez pas traiter les demandes de cette zone.'];
        }
        if (!in_array($decision, ['acceptee', 'refusee'], true)) {
            return ['success' => false, 'message' => 'Décision invalide.'];
        }

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $requestStatement = $this->pdo->prepare(
                "SELECT request.utilisateur_id, account.prenom, account.nom, zone.nom AS zone_nom
                 FROM zone_join_requests request
                 JOIN utilisateurs account ON account.id = request.utilisateur_id
                 JOIN zones zone ON zone.id = request.zone_id
                 WHERE request.id = :request_id AND request.zone_id = :zone_id
                   AND request.statut = 'en_attente'
                 FOR UPDATE"
            );
            $requestStatement->execute(['request_id' => $requestId, 'zone_id' => $zoneId]);
            $request = $requestStatement->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                if ($ownsTransaction) {
                    $this->pdo->rollBack();
                }
                return ['success' => false, 'message' => 'Cette demande a déjà été traitée ou n’existe plus.'];
            }

            if ($decision === 'acceptee') {
                $this->pdo->prepare(
                    "INSERT INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
                     VALUES (:user_id, :zone_id, 'membre', NOW())
                     ON DUPLICATE KEY UPDATE date_ajout = NOW()"
                )->execute(['user_id' => (int)$request['utilisateur_id'], 'zone_id' => $zoneId]);
                $this->pdo->prepare(
                    "UPDATE zone_invitations SET statut = 'acceptee', date_reponse = NOW()
                     WHERE zone_id = :zone_id AND invite_id = :user_id AND statut = 'en_attente'"
                )->execute(['zone_id' => $zoneId, 'user_id' => (int)$request['utilisateur_id']]);
            } else {
                $this->pdo->prepare(
                    "UPDATE zone_invitations SET statut = 'refusee', date_reponse = NOW()
                     WHERE zone_id = :zone_id AND invite_id = :user_id AND statut = 'en_attente'"
                )->execute(['zone_id' => $zoneId, 'user_id' => (int)$request['utilisateur_id']]);
            }

            $this->pdo->prepare(
                'UPDATE zone_join_requests
                 SET statut = :status, traite_par = :admin_id, date_traitement = NOW()
                 WHERE id = :request_id AND zone_id = :zone_id'
            )->execute([
                'status' => $decision,
                'admin_id' => $adminId,
                'request_id' => $requestId,
                'zone_id' => $zoneId,
            ]);

            $fullName = trim((string)$request['prenom'] . ' ' . (string)$request['nom']);
            $approved = $decision === 'acceptee';
            $notification = $this->pdo->prepare(
                "INSERT INTO notifications (utilisateur_id, type_notification, contenu, lien, date_creation)
                 VALUES (:user_id, 'zone_join_request_result', :content, :link, NOW())"
            );
            $notification->execute([
                'user_id' => (int)$request['utilisateur_id'],
                'content' => $approved
                    ? "Votre demande pour rejoindre « {$request['zone_nom']} » a été approuvée."
                    : "Votre demande pour rejoindre « {$request['zone_nom']} » a été refusée.",
                'link' => url('salon?zone=' . $zoneId),
            ]);

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
            return [
                'success' => true,
                'message' => $approved
                    ? "{$fullName} a été ajouté à la zone."
                    : "La demande de {$fullName} a été refusée.",
            ];
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function cancelManagedZoneInvitation(int $userId, int $zoneId, int $invitationId): bool {
        if (!$this->pdo || $invitationId <= 0
            || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas gérer les invitations de cette zone.');
        }

        $statement = $this->pdo->prepare(
            "UPDATE zone_invitations SET statut = 'refusee', date_reponse = NOW()
             WHERE id = :invitation_id AND zone_id = :zone_id AND statut = 'en_attente'"
        );
        $statement->execute(['invitation_id' => $invitationId, 'zone_id' => $zoneId]);
        return $statement->rowCount() === 1;
    }

    /**
     * Vérifie si un utilisateur est membre d'une zone
     */
    public function isZoneMember(int $userId, int $zoneId): bool {
        if ($userId <= 0 || $zoneId <= 0 || !$this->pdo) {
            return false;
        }

        // Zone générale : tout le monde est membre
        $zStmt = $this->pdo->prepare("SELECT est_generale, type_zone FROM zones WHERE id = ? LIMIT 1");
        $zStmt->execute([$zoneId]);
        $zone = $zStmt->fetch(PDO::FETCH_ASSOC);
        if ($zone && ((int)$zone['est_generale'] === 1 || $zone['type_zone'] === 'generale')) {
            return true;
        }

        $stmt = $this->pdo->prepare("SELECT 1 FROM appartenance_zones WHERE utilisateur_id = ? AND zone_id = ? LIMIT 1");
        $stmt->execute([$userId, $zoneId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Récupère le rôle d'un utilisateur au sein d'une zone
     */
    public function getZoneRole(int $userId, int $zoneId): ?string {
        if ($userId <= 0 || $zoneId <= 0 || !$this->pdo) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            "SELECT CASE
                WHEN zone_admin.utilisateur_id IS NOT NULL OR zone.createur_id = :owner_id THEN 'admin_zone'
                ELSE membership.role_dans_zone
             END
             FROM zones zone
             LEFT JOIN appartenance_zones membership
               ON membership.zone_id = zone.id AND membership.utilisateur_id = :member_id
             LEFT JOIN zone_administrators zone_admin
               ON zone_admin.zone_id = zone.id AND zone_admin.utilisateur_id = :admin_id
             WHERE zone.id = :zone_id LIMIT 1"
        );
        $stmt->execute([
            'owner_id' => $userId,
            'member_id' => $userId,
            'admin_id' => $userId,
            'zone_id' => $zoneId,
        ]);
        return $stmt->fetchColumn() ?: null;
    }

    public function getManageableZones(int $userId): array {
        if (!$this->pdo || $userId <= 0) {
            return [];
        }

        $zoneIds = RoleAccess::manageableZoneIds($this->pdo, $userId);
        if (!$zoneIds) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($zoneIds), '?'));
        $statement = $this->pdo->prepare(
            "SELECT zone.id, zone.nom, zone.type_zone, zone.visibilite, zone.description,
                    zone.createur_id, zone.est_generale, zone.date_creation,
                    (SELECT COUNT(*) FROM appartenance_zones member WHERE member.zone_id = zone.id) AS membres_count
             FROM zones zone
             WHERE zone.id IN ($placeholders) AND zone.est_active = 1
             ORDER BY zone.nom"
        );
        $statement->execute($zoneIds);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getManagedZoneMembers(int $userId, int $zoneId): array {
        if (!$this->pdo || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            return [];
        }

        $statement = $this->pdo->prepare(
            "SELECT account.id, account.prenom, account.nom, account.email,
                    membership.role_dans_zone, zone.createur_id,
                    (zone_admin.utilisateur_id IS NOT NULL) AS is_zone_admin,
                    account.role AS account_role
             FROM appartenance_zones membership
             JOIN utilisateurs account ON account.id = membership.utilisateur_id
             JOIN zones zone ON zone.id = membership.zone_id
             LEFT JOIN zone_administrators zone_admin
               ON zone_admin.zone_id = zone.id AND zone_admin.utilisateur_id = account.id
             WHERE membership.zone_id = :zone_id
             ORDER BY CASE WHEN zone_admin.utilisateur_id IS NOT NULL OR zone.createur_id = account.id THEN 0 ELSE 1 END,
                      account.prenom, account.nom"
        );
        $statement->execute(['zone_id' => $zoneId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateManagedZone(
        int $userId,
        int $zoneId,
        string $name,
        string $description,
        string $visibility
    ): bool {
        if (!$this->pdo || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas gérer cette zone.');
        }

        $name = trim($name);
        $description = trim($description);
        if ($name === '' || mb_strlen($name) > 150 || mb_strlen($description) > 1000) {
            throw new InvalidArgumentException('Le nom ou la description de la zone est invalide.');
        }
        if (!in_array($visibility, ['public', 'prive'], true)) {
            throw new InvalidArgumentException('La visibilité sélectionnée est invalide.');
        }

        $canAdminister = RoleAccess::canAdministerZone($this->pdo, $userId, $zoneId);
        $statement = $this->pdo->prepare(
            $canAdminister
                ? 'UPDATE zones SET nom = :nom, description = :description, visibilite = :visibilite WHERE id = :zone_id AND est_active = 1'
                : 'UPDATE zones SET description = :description WHERE id = :zone_id AND est_active = 1'
        );
        $parameters = [
            'description' => $description !== '' ? $description : null,
            'zone_id' => $zoneId,
        ];
        if ($canAdminister) {
            $parameters['nom'] = $name;
            $parameters['visibilite'] = $visibility;
        }
        $statement->execute($parameters);
        return $statement->rowCount() >= 0;
    }

    public function setManagedZoneAdministrator(int $userId, int $zoneId, int $memberId, bool $isAdmin): void {
        if (!$this->pdo || $memberId <= 0 || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas gérer les administrateurs de cette zone.');
        }
        if (!RoleAccess::isAdministrator($this->pdo, $userId)
            && !RoleAccess::canAdministerZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Seul un administrateur de zone peut attribuer ce rôle.');
        }

        $zoneStatement = $this->pdo->prepare('SELECT createur_id FROM zones WHERE id = :zone_id AND est_active = 1');
        $zoneStatement->execute(['zone_id' => $zoneId]);
        $creatorId = (int)$zoneStatement->fetchColumn();
        if ($creatorId <= 0 || $memberId === $creatorId) {
            throw new InvalidArgumentException('Le créateur conserve toujours l’administration de sa zone.');
        }

        $memberStatement = $this->pdo->prepare(
            'SELECT 1 FROM appartenance_zones WHERE zone_id = :zone_id AND utilisateur_id = :user_id'
        );
        $memberStatement->execute(['zone_id' => $zoneId, 'user_id' => $memberId]);
        if (!$memberStatement->fetchColumn()) {
            throw new InvalidArgumentException('La personne doit d’abord être membre de la zone.');
        }

        if ($isAdmin) {
            $statement = $this->pdo->prepare(
                'INSERT IGNORE INTO zone_administrators (zone_id, utilisateur_id, attribue_par)
                 VALUES (:zone_id, :user_id, :assigned_by)'
            );
            $statement->execute([
                'zone_id' => $zoneId,
                'user_id' => $memberId,
                'assigned_by' => $userId,
            ]);
        } else {
            $statement = $this->pdo->prepare(
                'DELETE FROM zone_administrators WHERE zone_id = :zone_id AND utilisateur_id = :user_id'
            );
            $statement->execute(['zone_id' => $zoneId, 'user_id' => $memberId]);
        }
    }

    public function removeManagedZoneMember(int $userId, int $zoneId, int $memberId): bool {
        if (!$this->pdo || $memberId <= 0 || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas gérer les membres de cette zone.');
        }
        if ($memberId === $userId) {
            throw new InvalidArgumentException('Vous ne pouvez pas vous retirer vous-même depuis cette page.');
        }

        $zoneStatement = $this->pdo->prepare(
            'SELECT createur_id FROM zones WHERE id = :zone_id LIMIT 1'
        );
        $zoneStatement->execute(['zone_id' => $zoneId]);
        $creatorId = $zoneStatement->fetchColumn();
        if ($creatorId === false || (int)$creatorId === $memberId) {
            throw new InvalidArgumentException('Transférez d’abord la propriété avant de retirer le créateur.');
        }
        $membership = $this->pdo->prepare(
            'SELECT 1 FROM appartenance_zones WHERE zone_id = :zone_id AND utilisateur_id = :member_id LIMIT 1'
        );
        $membership->execute(['zone_id' => $zoneId, 'member_id' => $memberId]);
        if (!$membership->fetchColumn()) {
            throw new InvalidArgumentException('Ce membre ne fait pas partie de cette zone.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'DELETE FROM zone_administrators WHERE zone_id = :zone_id AND utilisateur_id = :member_id'
            )->execute(['zone_id' => $zoneId, 'member_id' => $memberId]);
            $statement = $this->pdo->prepare(
                'DELETE FROM appartenance_zones WHERE zone_id = :zone_id AND utilisateur_id = :member_id'
            );
            $statement->execute(['zone_id' => $zoneId, 'member_id' => $memberId]);
            $removed = $statement->rowCount() === 1;
            $this->pdo->commit();
            return $removed;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function transferZoneAdministration(int $userId, int $zoneId, int $newAdminId): void {
        if (!$this->pdo || $newAdminId <= 0
            || !RoleAccess::canAdministerZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas transférer cette zone.');
        }

        $this->pdo->beginTransaction();
        try {
            $zoneStatement = $this->pdo->prepare(
                'SELECT createur_id, type_zone FROM zones WHERE id = :zone_id AND est_active = 1 FOR UPDATE'
            );
            $zoneStatement->execute(['zone_id' => $zoneId]);
            $zone = $zoneStatement->fetch(PDO::FETCH_ASSOC);
            if (!$zone) {
                throw new InvalidArgumentException('Zone introuvable.');
            }
            if ($zone['type_zone'] !== 'libre') {
                throw new InvalidArgumentException('Le transfert est réservé aux zones personnalisées.');
            }

            $memberStatement = $this->pdo->prepare(
                'SELECT 1 FROM appartenance_zones WHERE zone_id = :zone_id AND utilisateur_id = :user_id FOR UPDATE'
            );
            $memberStatement->execute(['zone_id' => $zoneId, 'user_id' => $newAdminId]);
            if (!$memberStatement->fetchColumn()) {
                throw new InvalidArgumentException('Le nouvel administrateur doit être membre de la zone.');
            }

            $promote = $this->pdo->prepare(
                'INSERT IGNORE INTO zone_administrators (zone_id, utilisateur_id, attribue_par)
                 VALUES (:zone_id, :user_id, :assigned_by)'
            );
            $promote->execute([
                'zone_id' => $zoneId,
                'user_id' => $newAdminId,
                'assigned_by' => $userId,
            ]);

            $updateCreator = $this->pdo->prepare(
                'UPDATE zones SET createur_id = :creator_id WHERE id = :zone_id'
            );
            $updateCreator->execute(['creator_id' => $newAdminId, 'zone_id' => $zoneId]);
            $formerCreatorId = (int)$zone['createur_id'];
            if ($formerCreatorId > 0 && $formerCreatorId !== $newAdminId) {
                $removeFormerCreator = $this->pdo->prepare(
                    'DELETE FROM zone_administrators WHERE zone_id = :zone_id AND utilisateur_id = :former_creator'
                );
                $removeFormerCreator->execute(['zone_id' => $zoneId, 'former_creator' => $formerCreatorId]);
            }
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function deactivateManagedCategory(int $userId, int $zoneId, int $categoryId): bool {
        if (!$this->pdo || $categoryId <= 0
            || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas gérer les salons de cette zone.');
        }

        $statement = $this->pdo->prepare(
            'UPDATE categories SET est_active = 0 WHERE id = :category_id AND zone_id = :zone_id AND est_active = 1'
        );
        $statement->execute(['category_id' => $categoryId, 'zone_id' => $zoneId]);
        return $statement->rowCount() === 1;
    }

    public function createManagedCategory(int $userId, int $zoneId, string $name, string $description): int {
        if (!$this->pdo || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas gérer les salons de cette zone.');
        }
        $name = trim($name);
        $description = trim($description);
        if ($name === '' || mb_strlen($name) > 150 || mb_strlen($description) > 1000) {
            throw new InvalidArgumentException('Le nom ou la description du salon est invalide.');
        }
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        if ($slug === '') {
            throw new InvalidArgumentException('Le nom du salon est invalide.');
        }
        $orderStatement = $this->pdo->prepare(
            'SELECT COALESCE(MAX(ordre), 0) + 1 FROM categories WHERE zone_id = :zone_id'
        );
        $orderStatement->execute(['zone_id' => $zoneId]);
        $insert = $this->pdo->prepare(
            'INSERT INTO categories (zone_id, nom, slug, description, ordre, est_active)
             VALUES (:zone_id, :nom, :slug, :description, :ordre, 1)'
        );
        $insert->execute([
            'zone_id' => $zoneId,
            'nom' => $name,
            'slug' => $slug,
            'description' => $description !== '' ? $description : null,
            'ordre' => (int)$orderStatement->fetchColumn(),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateManagedCategory(
        int $userId,
        int $zoneId,
        int $categoryId,
        string $name,
        string $description
    ): void {
        if (!$this->pdo || $categoryId <= 0
            || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas gérer les salons de cette zone.');
        }
        $name = trim($name);
        $description = trim($description);
        if ($name === '' || mb_strlen($name) > 150 || mb_strlen($description) > 1000) {
            throw new InvalidArgumentException('Le nom ou la description du salon est invalide.');
        }
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        if ($slug === '') {
            throw new InvalidArgumentException('Le nom du salon est invalide.');
        }
        $statement = $this->pdo->prepare(
            'UPDATE categories SET nom = :nom, slug = :slug, description = :description
             WHERE id = :category_id AND zone_id = :zone_id AND est_active = 1'
        );
        $statement->execute([
            'nom' => $name,
            'slug' => $slug,
            'description' => $description !== '' ? $description : null,
            'category_id' => $categoryId,
            'zone_id' => $zoneId,
        ]);
        if ($statement->rowCount() === 0) {
            $exists = $this->pdo->prepare(
                'SELECT 1 FROM categories WHERE id = :category_id AND zone_id = :zone_id AND est_active = 1'
            );
            $exists->execute(['category_id' => $categoryId, 'zone_id' => $zoneId]);
            if (!$exists->fetchColumn()) {
                throw new InvalidArgumentException('Salon introuvable ou désactivé.');
            }
        }
    }

    public function archiveManagedZone(int $userId, int $zoneId): bool {
        if (!$this->pdo || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId)) {
            throw new InvalidArgumentException('Vous ne pouvez pas archiver cette zone.');
        }
        $statement = $this->pdo->prepare(
            'UPDATE zones SET est_active = 0 WHERE id = :zone_id AND est_active = 1'
        );
        $statement->execute(['zone_id' => $zoneId]);
        return $statement->rowCount() === 1;
    }

    public function deleteManagedZone(int $userId, int $zoneId): void {
        if (!$this->pdo || $zoneId <= 0) {
            throw new InvalidArgumentException('Zone invalide.');
        }
        $zoneStatement = $this->pdo->prepare(
            'SELECT type_zone, createur_id FROM zones WHERE id = :zone_id LIMIT 1'
        );
        $zoneStatement->execute(['zone_id' => $zoneId]);
        $zone = $zoneStatement->fetch(PDO::FETCH_ASSOC);
        if (!$zone) {
            throw new InvalidArgumentException('Zone introuvable.');
        }

        $isPlatformAdmin = RoleAccess::isAdministrator($this->pdo, $userId);
        if (!$isPlatformAdmin
            && ($zone['type_zone'] !== 'libre' || !RoleAccess::canManageZone($this->pdo, $userId, $zoneId))) {
            throw new InvalidArgumentException('Seuls les administrateurs de cette zone personnalisée peuvent la supprimer.');
        }

        $statement = $this->pdo->prepare('DELETE FROM zones WHERE id = :zone_id');
        $statement->execute(['zone_id' => $zoneId]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('La zone n’a pas pu être supprimée.');
        }
    }

    public function setZoneActiveAsAdministrator(int $userId, int $zoneId, bool $isActive): bool {
        if (!$this->pdo || $zoneId <= 0 || !RoleAccess::isAdministrator($this->pdo, $userId)) {
            throw new InvalidArgumentException('Cette action est réservée à l’administration de la plateforme.');
        }

        $statement = $this->pdo->prepare(
            'UPDATE zones SET est_active = :is_active WHERE id = :zone_id'
        );
        $statement->execute([
            'is_active' => $isActive ? 1 : 0,
            'zone_id' => $zoneId,
        ]);
        if ($statement->rowCount() === 0) {
            $exists = $this->pdo->prepare('SELECT 1 FROM zones WHERE id = :zone_id');
            $exists->execute(['zone_id' => $zoneId]);
            if (!$exists->fetchColumn()) {
                throw new InvalidArgumentException('Zone introuvable.');
            }
        }
        return true;
    }

    /**
     * Crée une nouvelle catégorie au sein d'une zone
     *
     * @param int $zoneId
     * @param string $nom
     * @param string|null $slug
     * @param string|null $description
     * @param int $ordre
     * @return int|false
     */
    public function createCategory(
        int $zoneId,
        string $nom,
        ?string $slug = null,
        ?string $description = null,
        int $ordre = 0,
        ?int $actorId = null
    ) {
        if (!$this->pdo || $actorId === null
            || !RoleAccess::canManageZone($this->pdo, $actorId, $zoneId)) {
            return false;
        }

        $nom = trim($nom);
        if ($nom === '' || mb_strlen($nom) > 150) {
            return false;
        }
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $nom), '-'));
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO categories (zone_id, nom, slug, description, ordre) 
            VALUES (:zone_id, :nom, :slug, :description, :ordre)
        ");

        $success = $stmt->execute([
            'zone_id'     => $zoneId,
            'nom'         => $nom,
            'slug'        => $slug,
            'description' => !empty($description) ? trim($description) : null,
            'ordre'       => $ordre
        ]);

        return $success ? (int)$this->pdo->lastInsertId() : false;
    }

    /**
     * Calcule l'activité (nombre de publications) pour chaque filière
     *
     * @return array
     */
    public function getFiliereActivity(): array {
        if (!$this->pdo) {
            return [];
        }

        $stmt = $this->pdo->query("
            SELECT z.id, z.nom, COUNT(p.id) as publications_count
            FROM zones z
            LEFT JOIN categories c ON c.zone_id = z.id
            LEFT JOIN publications p ON p.categorie_id = c.id
            WHERE z.type_zone = 'filiere'
            GROUP BY z.id, z.nom
            ORDER BY publications_count DESC
        ");

        $filieres = $stmt ? $stmt->fetchAll() : [];
        if (empty($filieres)) {
            // Filières représentatives de l'école
            $filieres = [
                ['id' => 1, 'nom' => "BTS Informatique (IDA)", 'publications_count' => 1420],
                ['id' => 2, 'nom' => "BTS Génie Civil & BTP", 'publications_count' => 980],
                ['id' => 3, 'nom' => "Mines, Pétrole & Géologie", 'publications_count' => 650],
                ['id' => 4, 'nom' => "Finance Comptabilité (FCGE)", 'publications_count' => 540],
                ['id' => 5, 'nom' => "Ressources Humaines & Com", 'publications_count' => 390],
            ];
        }

        $total = 0;
        foreach ($filieres as $f) {
            $total += (int)$f['publications_count'];
        }

        foreach ($filieres as &$f) {
            $count = (int)$f['publications_count'];
            $f['messages'] = $count;
            $f['pourcentage'] = $total > 0 ? round(($count / $total) * 100) : 0;
        }

        return $filieres;
    }

    /**
     * Recommande des zones pour l'utilisateur en se basant sur sa filière et son rôle
     *
     * @param int $userId
     * @param string $userRole
     * @return array
     */
    public function getRecommendedZones(int $userId, string $userRole): array {
        if (!$this->pdo || $userId <= 0) {
            return [];
        }

        // 1. Récupérer la filière de l'utilisateur
        $filiereId = 0;
        $filiereNom = '';
        $filiereZoneId = 0;
        try {
            $userStmt = $this->pdo->prepare("
                SELECT u.filiere_id, f.nom AS filiere_nom, f.zone_id AS filiere_zone_id
                FROM utilisateurs u
                LEFT JOIN filieres f ON f.id = u.filiere_id
                WHERE u.id = ?
                LIMIT 1
            ");
            $userStmt->execute([$userId]);
            $userInfo = $userStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $filiereId = (int)($userInfo['filiere_id'] ?? 0);
            $filiereNom = trim((string)($userInfo['filiere_nom'] ?? ''));
            $filiereZoneId = (int)($userInfo['filiere_zone_id'] ?? 0);
        } catch (Throwable $t) {
            // Si la liaison filière échoue
        }

        $sql = "
            SELECT z.id, z.nom, z.type_zone, z.visibilite, z.description,
                   (SELECT COUNT(*) FROM appartenance_zones az WHERE az.zone_id = z.id) AS members_count,
                   (
                       CASE
                           WHEN :filiere_zone_id > 0 AND z.id = :filiere_zone_id THEN 100
                           WHEN :filiere_nom != '' AND z.type_zone = 'filiere' AND (z.nom LIKE :filiere_pattern OR :filiere_nom LIKE CONCAT('%', z.nom, '%')) THEN 95
                           WHEN :role_prof = 1 AND z.type_zone = 'professeurs' THEN 85
                           WHEN :role_delegue = 1 AND z.type_zone = 'delegation' THEN 85
                           WHEN z.type_zone = 'libre' AND z.visibilite = 'public' THEN 50
                           WHEN z.visibilite = 'public' THEN 40
                           ELSE 10
                       END
                   ) AS relevance_score
            FROM zones z
            WHERE z.est_active = 1
              AND z.est_generale = 0
              AND z.type_zone != 'generale'
              AND z.id NOT IN (
                  SELECT az2.zone_id FROM appartenance_zones az2 WHERE az2.utilisateur_id = :user_id
              )
              AND (
                  z.visibilite = 'public'
                  OR (:filiere_zone_id > 0 AND z.id = :filiere_zone_id)
                  OR (:role_prof = 1 AND z.type_zone = 'professeurs')
                  OR (:role_delegue = 1 AND z.type_zone = 'delegation')
              )
            ORDER BY relevance_score DESC, members_count DESC, z.nom ASC
            LIMIT 6
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'user_id' => $userId,
                'filiere_zone_id' => $filiereZoneId,
                'filiere_nom' => $filiereNom,
                'filiere_pattern' => '%' . $filiereNom . '%',
                'role_prof' => in_array($userRole, ['professeur', 'prof'], true) ? 1 : 0,
                'role_delegue' => in_array($userRole, ['delegue', 'delegue_general', 'delegue_de_classe'], true) ? 1 : 0,
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('getRecommendedZones error: ' . $e->getMessage());
            return [];
        }
    }
}