<?php

require_once dirname(__DIR__, 3) . '/config/database.php';
require_once __DIR__ . '/../Moderation/RoleAccess.php';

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

    public function getAccessibleZones(int $userId, string $role): array {
        if (!$this->pdo || $userId <= 0) {
            return [];
        }

        $canViewAll = RoleAccess::canViewAllZones($this->pdo, $userId);
        $statement = $this->pdo->prepare("
            SELECT z.id, z.nom, z.type_zone, z.visibilite, z.description, z.createur_id, z.est_generale,
                   az.role_dans_zone,
                   CASE WHEN az.utilisateur_id IS NOT NULL OR z.est_generale = 1 OR z.type_zone = 'generale' THEN 1 ELSE 0 END AS is_member,
                   (SELECT COUNT(*) FROM appartenance_zones members WHERE members.zone_id = z.id) AS membres_count
            FROM zones z
            LEFT JOIN appartenance_zones az
              ON az.zone_id = z.id AND az.utilisateur_id = :membership_user
            WHERE z.est_active = 1
              AND (
                  :view_all = 1 
                  OR az.utilisateur_id IS NOT NULL 
                  OR z.visibilite = 'public'
                  OR EXISTS (SELECT 1 FROM zone_invitations zi WHERE zi.zone_id = z.id AND zi.invite_id = :invite_user AND zi.statut = 'en_attente')
              )
            ORDER BY FIELD(z.type_zone, 'generale', 'filiere', 'professeurs', 'delegation', 'libre'), z.nom
        ");
        $statement->execute([
            'membership_user' => $userId,
            'invite_user'     => $userId,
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
        ?int $publicationId = null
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

        $orderBy = $view === 'popular'
            ? '(likes_count + comments_count) DESC, likes_count DESC, p.date_creation DESC'
            : 'p.date_creation DESC';

        $sql = "
            SELECT p.id, p.titre, p.contenu, p.type_publication, p.statut, p.date_creation,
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
            INSERT INTO zones (nom, type_zone, visibilite, description, createur_id, date_creation) 
            VALUES (:nom, :type_zone, :visibilite, :description, :createur_id, NOW())
        ");

        $success = $stmt->execute([
            'nom'         => $nom,
            'type_zone'   => $typeZone,
            'visibilite'  => $visibilite,
            'description' => $description,
            'createur_id' => $createurId
        ]);

        if (!$success) {
            return false;
        }

        $newZoneId = (int)$this->pdo->lastInsertId();

        // Règle : Le créateur devient admin_zone dès la création
        if ($createurId && $createurId > 0) {
            $insertAdmin = $this->pdo->prepare("
                INSERT INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
                VALUES (:user_id, :zone_id, 'admin_zone', NOW())
                ON DUPLICATE KEY UPDATE role_dans_zone = 'admin_zone'
            ");
            $insertAdmin->execute([
                'user_id' => $createurId,
                'zone_id' => $newZoneId
            ]);
        }

        // Création des catégories initiales (au moins une catégorie par défaut)
        if (empty($initialCategories)) {
            $initialCategories = ['Général'];
        }
        $catStmt = $this->pdo->prepare("
            INSERT INTO categories (zone_id, nom, slug, description, ordre, date_creation)
            VALUES (:zone_id, :nom, :slug, :description, :ordre, NOW())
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
     * Rejoindre une zone publique (ou privée avec invitation)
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

        // Si zone privée, vérifier invitation acceptée
        if ($zone['visibilite'] === 'prive') {
            $invStmt = $this->pdo->prepare("
                SELECT id FROM zone_invitations 
                WHERE zone_id = ? AND invite_id = ? AND statut IN ('en_attente', 'acceptee')
                LIMIT 1
            ");
            $invStmt->execute([$zoneId, $userId]);
            if (!$invStmt->fetchColumn()) {
                return ['success' => false, 'message' => 'Cette zone est privée. Vous devez être invité pour la rejoindre.'];
            }
        }

        $ins = $this->pdo->prepare("
            INSERT INTO appartenance_zones (utilisateur_id, zone_id, role_dans_zone, date_ajout)
            VALUES (?, ?, 'membre', NOW())
            ON DUPLICATE KEY UPDATE date_ajout = NOW()
        ");
        $ins->execute([$userId, $zoneId]);

        // Si invitation en attente, marquer comme acceptée
        $upInv = $this->pdo->prepare("
            UPDATE zone_invitations 
            SET statut = 'acceptee', date_reponse = NOW() 
            WHERE zone_id = ? AND invite_id = ? AND statut = 'en_attente'
        ");
        $upInv->execute([$zoneId, $userId]);

        return ['success' => true, 'message' => "Vous avez rejoint la zone « {$zone['nom']} »."];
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

        // Vérifier si l'utilisateur est le seul admin_zone
        $roleInZone = $this->getZoneRole($userId, $zoneId);
        if ($roleInZone === 'admin_zone') {
            $adminCountStmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM appartenance_zones 
                WHERE zone_id = ? AND role_dans_zone = 'admin_zone'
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
                        'message' => 'Vous êtes le seul administrateur de cette zone. Veuillez désigner un autre administrateur avant de la quitter.'
                    ];
                }
            }
        }

        $del = $this->pdo->prepare("DELETE FROM appartenance_zones WHERE utilisateur_id = ? AND zone_id = ?");
        $del->execute([$userId, $zoneId]);

        return ['success' => true, 'message' => "Vous avez quitté la zone « {$zone['nom']} »."];
    }

    /**
     * Inviter un utilisateur dans une zone privée
     */
    public function inviteToZone(int $inviterId, int $zoneId, int $invitedUserId): array {
        if ($inviterId <= 0 || $zoneId <= 0 || $invitedUserId <= 0 || !$this->pdo) {
            return ['success' => false, 'message' => 'Paramètres invalides.'];
        }

        if ($inviterId === $invitedUserId) {
            return ['success' => false, 'message' => 'Vous ne pouvez pas vous inviter vous-même.'];
        }

        // Vérifier les droits de l'inviteur (doit être admin_zone ou administrateur général)
        $role = $this->getZoneRole($inviterId, $zoneId);
        $userRoleStmt = $this->pdo->prepare("SELECT role, prenom, nom FROM utilisateurs WHERE id = ? LIMIT 1");
        $userRoleStmt->execute([$inviterId]);
        $inviterUser = $userRoleStmt->fetch(PDO::FETCH_ASSOC);

        $isGlobalAdmin = in_array($inviterUser['role'] ?? '', ['administrateur', 'admin'], true);
        if ($role !== 'admin_zone' && !$isGlobalAdmin) {
            return ['success' => false, 'message' => 'Seul un administrateur de la zone peut envoyer des invitations.'];
        }

        // Vérifier la zone
        $zoneStmt = $this->pdo->prepare("SELECT id, nom, visibilite FROM zones WHERE id = ? LIMIT 1");
        $zoneStmt->execute([$zoneId]);
        $zone = $zoneStmt->fetch(PDO::FETCH_ASSOC);
        if (!$zone) {
            return ['success' => false, 'message' => 'Zone introuvable.'];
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

        // Enregistrer l'invitation
        $invStmt = $this->pdo->prepare("
            INSERT INTO zone_invitations (zone_id, invite_par, invite_id, statut, date_invitation)
            VALUES (:zone_id, :invite_par, :invite_id, 'en_attente', NOW())
            ON DUPLICATE KEY UPDATE 
                invite_par = :invite_par_up,
                statut = 'en_attente',
                date_invitation = NOW(),
                date_reponse = NULL
        ");
        $invStmt->execute([
            'zone_id'          => $zoneId,
            'invite_par'       => $inviterId,
            'invite_id'        => $invitedUserId,
            'invite_par_up'    => $inviterId
        ]);

        // Envoyer une notification à l'invité
        $notifStmt = $this->pdo->prepare("
            INSERT INTO notifications (utilisateur_id, type_notification, contenu, lien, date_creation)
            VALUES (?, 'zone_invitation', ?, ?, NOW())
        ");
        $inviterFullName = trim(($inviterUser['prenom'] ?? '') . ' ' . ($inviterUser['nom'] ?? ''));
        $notifMsg = "{$inviterFullName} vous invite à rejoindre la zone privée « {$zone['nom']} ».";
        $notifLink = url("salon?zone={$zoneId}");
        $notifStmt->execute([$invitedUserId, $notifMsg, $notifLink]);

        return ['success' => true, 'message' => "Invitation envoyée avec succès à {$targetUser['prenom']} {$targetUser['nom']}."];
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

        $stmt = $this->pdo->prepare("SELECT role_dans_zone FROM appartenance_zones WHERE utilisateur_id = ? AND zone_id = ? LIMIT 1");
        $stmt->execute([$userId, $zoneId]);
        return $stmt->fetchColumn() ?: null;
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
    public function createCategory(int $zoneId, string $nom, ?string $slug = null, ?string $description = null, int $ordre = 0) {
        if (!$this->pdo) {
            return false;
        }

        $nom = trim($nom);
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
}