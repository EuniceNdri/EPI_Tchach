<?php
/**
 * =============================================================
 * controllers/PublicationController.php – Contrôleur des Publications
 * =============================================================
 * Gère la création des publications et commentaires avec
 * intégration du service de modération automatique (ModerationService).
 * =============================================================
 */

if (defined('ROOT_PATH')) {
    require_once ROOT_PATH . '/app/Services/ModerationService.php';
    require_once ROOT_PATH . '/app/Models/Publications/Attachment.php';
    require_once ROOT_PATH . '/app/Models/Salon/Salon.php';
    require_once ROOT_PATH . '/app/Models/Notifications/Notification.php';
    require_once ROOT_PATH . '/app/Models/Publications/PublicationMetadata.php';
    require_once ROOT_PATH . '/app/Models/Moderation/RoleAccess.php';
    require_once ROOT_PATH . '/app/Models/Social/Social.php';
    require_once ROOT_PATH . '/config/database.php';
} else {
    require_once dirname(__DIR__, 2) . '/Services/ModerationService.php';
    require_once dirname(__DIR__, 2) . '/Models/Publications/Attachment.php';
    require_once dirname(__DIR__, 2) . '/Models/Salon/Salon.php';
    require_once dirname(__DIR__, 2) . '/Models/Notifications/Notification.php';
    require_once dirname(__DIR__, 2) . '/Models/Publications/PublicationMetadata.php';
    require_once dirname(__DIR__, 2) . '/Models/Moderation/RoleAccess.php';
    require_once dirname(__DIR__, 2) . '/Models/Social/Social.php';
    require_once dirname(__DIR__, 3) . '/config/database.php';
}

class PublicationController {
    private ?PDO $pdo;
    private ModerationService $moderationService;
    private Attachment $attachmentModel;
    private Salon $salonModel;
    private Notification $notificationModel;
    private PublicationMetadata $publicationMetadata;

    public function __construct() {
        global $pdo;
        $this->pdo = $pdo;
        $this->moderationService = new ModerationService($this->pdo);
        $this->attachmentModel = new Attachment();
        $this->salonModel = new Salon($this->pdo);
        $this->notificationModel = new Notification($this->pdo);
        $this->publicationMetadata = new PublicationMetadata($this->pdo);
    }

    /**
     * Création d'une publication avec modération automatique
     */
    public function create(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (empty($_SESSION['user_id'])) {
            $_SESSION['flash_error'] = "Vous devez être connecté pour publier.";
            header('Location: ' . url('login'));
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . url());
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $categorieId = (int)($_POST['categorie_id'] ?? 0);
        $titre = trim($_POST['titre'] ?? '');
        $contenu = trim($_POST['contenu'] ?? '');
        $typePublication = trim($_POST['type_publication'] ?? 'discussion');
        $returnUrl = $this->publicationReturnUrl();
        try {
            $uploadedFiles = $this->attachmentModel->validate($_FILES['pieces_jointes'] ?? []);
        } catch (InvalidArgumentException $exception) {
            $this->respondError($exception->getMessage(), $returnUrl);
            return;
        }

        if (empty($titre) || empty($contenu) || $categorieId <= 0) {
            $this->respondError("Tous les champs (titre, contenu, catégorie) sont obligatoires.", $returnUrl);
            return;
        }

        if (!in_array($typePublication, ['discussion', 'question', 'annonce', 'sondage'], true)) {
            $this->respondError("Le type de publication sélectionné n'est pas valide.", $returnUrl);
            return;
        }
        $isPoll = in_array($typePublication, ['sondage', 'question'], true);
        if ($typePublication === 'annonce'
            && (!($this->pdo instanceof PDO)
                || !RoleAccess::canPublishAnnouncement($this->pdo, $userId, $categorieId))) {
            $this->respondError('Seuls l’administration, le délégué général et le délégué de classe peuvent publier une annonce dans cette zone.', $returnUrl);
            return;
        }

        $submittedOptions = is_array($_POST['options'] ?? null) ? $_POST['options'] : [];
        $pollOptions = array_values(array_unique(array_filter(
            array_map(static fn ($option): string => is_scalar($option) ? trim((string)$option) : '', $submittedOptions),
            static fn (string $option): bool => $option !== ''
        )));
        if ($isPoll && (count($pollOptions) < 2 || count($pollOptions) > 10)) {
            $this->respondError('Un sondage doit contenir entre 2 et 10 choix.', $returnUrl);
            return;
        }
        if ($isPoll
            && count(array_filter($pollOptions, static fn (string $option): bool => mb_strlen($option) > 255)) > 0) {
            $this->respondError('Chaque choix du sondage doit contenir au maximum 255 caractères.', $returnUrl);
            return;
        }

        if (!$this->pdo) {
            $this->respondError("Erreur de connexion à la base de données.", $returnUrl);
            return;
        }

        $roleStatement = $this->pdo->prepare('SELECT role FROM utilisateurs WHERE id = :user_id LIMIT 1');
        $roleStatement->execute(['user_id' => $userId]);
        $userRole = $roleStatement->fetchColumn();
        if (!is_string($userRole) || $userRole === '') {
            $this->respondError("Votre compte n'est plus disponible. Veuillez vous reconnecter.", $returnUrl);
            return;
        }
        $userRole = strtolower(trim($userRole));
        $_SESSION['user_role'] = $userRole;

        if (!$this->salonModel->canAccessCategory(
            $userId,
            $categorieId,
            $userRole
        )) {
            $this->respondError("Vous n'avez pas accès au salon sélectionné.", $returnUrl);
            return;
        }

        $submittedMentionIds = is_array($_POST['mentioned_users'] ?? null)
            ? array_values(array_unique(array_filter(
                array_map('intval', array_filter($_POST['mentioned_users'], 'is_scalar')),
                static fn (int $id): bool => $id > 0 && $id !== $userId
            )))
            : [];
        if (count($submittedMentionIds) > 10) {
            $this->respondError('Vous pouvez mentionner au maximum 10 personnes.', $returnUrl);
            return;
        }
        if ($submittedMentionIds) {
            $mentionableUsers = $this->publicationMetadata->findMentionableUsers(
                $userId,
                $categorieId,
                '',
                50,
                $submittedMentionIds
            );
            $validMentionIds = array_map('intval', array_column($mentionableUsers, 'id'));
            if (count($validMentionIds) !== count($submittedMentionIds)) {
                $this->respondError('Une personne sélectionnée ne peut pas être mentionnée dans ce salon.', $returnUrl);
                return;
            }
        }

        $submittedTagIds = is_array($_POST['tag_ids'] ?? null)
            ? array_filter($_POST['tag_ids'], 'is_scalar')
            : [];
        $proposedTagNames = [];
        if (isset($_POST['tag_proposals']) && is_scalar($_POST['tag_proposals'])) {
            $proposedTagNames = explode(',', (string)$_POST['tag_proposals']);
        }

        // 1. Analyse du titre et du contenu par ModerationService
        $analyseTitre = $this->moderationService->analyser($titre);
        $analyseContenu = $this->moderationService->analyser($contenu);

        if ($analyseTitre['status'] === 'bloquer' || $analyseContenu['status'] === 'bloquer') {
            $this->respondError("Publication refusée : le texte contient des termes non autorisés.", $returnUrl);
            return;
        }

        $titreFinal = $analyseTitre['content'];
        $contenuFinal = $analyseContenu['content'];

        $estSignale = ($analyseTitre['status'] === 'signaler' || $analyseContenu['status'] === 'signaler') ? 1 : 0;

        // 2. Insertion en base de données
        try {
            $zoneId = (int)($_POST['zone_id'] ?? 0);
            if ($zoneId <= 0 && $categorieId > 0) {
                $zStmt = $this->pdo->prepare('SELECT zone_id FROM categories WHERE id = ? LIMIT 1');
                $zStmt->execute([$categorieId]);
                $zoneId = (int)$zStmt->fetchColumn();
            }
            if ($zoneId <= 0) {
                $zoneId = 1;
            }

            $commentairesFermes = in_array($typePublication, ['annonce', 'sondage', 'question'], true) ? 1 : 0;
            $dbTypePub = in_array($typePublication, ['sondage', 'question'], true) ? 'sondage' : $typePublication;

            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare("
            INSERT INTO publications (utilisateur_id, zone_id, categorie_id, titre, contenu, type_publication, statut, commentaires_fermes, est_signale, date_creation)
            VALUES (:user_id, :zone_id, :cat_id, :titre, :contenu, :type_pub, 'ouvert', :commentaires_fermes, :est_signale, NOW())
            ");

            $stmt->execute([
                'user_id'             => $userId,
                'zone_id'             => $zoneId,
                'cat_id'              => $categorieId > 0 ? $categorieId : null,
                'titre'               => $titreFinal,
                'contenu'             => $contenuFinal,
                'type_pub'            => $dbTypePub,
                'commentaires_fermes' => $commentairesFermes,
                'est_signale'         => $estSignale
            ]);

            $pubId = (int)$this->pdo->lastInsertId();
            $attachments = $this->attachmentModel->store($this->pdo, 'publication', $pubId, $uploadedFiles);
            $savedTagIds = $this->publicationMetadata->attachTagsToPublication(
                $pubId,
                $userId,
                $submittedTagIds,
                $proposedTagNames
            );

            if ($isPoll) {
                $optionStatement = $this->pdo->prepare(
                    'INSERT INTO sondage_options (publication_id, texte, ordre) VALUES (:publication_id, :texte, :ordre)'
                );
                foreach ($pollOptions as $index => $option) {
                    $optionStatement->execute([
                        'publication_id' => $pubId,
                        'texte' => $option,
                        'ordre' => $index,
                    ]);
                }
            }

            if ($estSignale) {
                $this->moderationService->creerSignalementAutomatique('publication', $pubId);
            } else {
                $this->notificationModel->notifyPublicationMembers(
                    $userId,
                    $categorieId,
                    $titreFinal,
                    $pubId
                );
            }
            if ($submittedMentionIds) {
                $mentionStatement = $this->pdo->prepare(
                    'INSERT INTO publications_mentions (publication_id, utilisateur_id, mentionne_par)
                     VALUES (:publication_id, :user_id, :author_id)'
                );
                $publicationLink = url('salon?pub=' . $pubId . '#publication-' . $pubId);
                foreach ($submittedMentionIds as $mentionedUserId) {
                    $mentionStatement->execute([
                        'publication_id' => $pubId,
                        'user_id' => $mentionedUserId,
                        'author_id' => $userId,
                    ]);
                    if (!$estSignale && !$this->notificationModel->notifyMention(
                        $mentionedUserId,
                        $userId,
                        $titreFinal,
                        $publicationLink
                    )) {
                        throw new RuntimeException('La notification de mention n’a pas pu être enregistrée.');
                    }
                }
            }
            $this->pdo->commit();

            $message = $estSignale
                ? "Votre publication a été enregistrée mais fait l'objet d'une vérification de modération."
                : "Publication créée avec succès !";
            $this->respondSuccess($message, [
                'id' => $pubId,
                'title' => $titreFinal,
                'content' => $contenuFinal,
                'tag' => trim($_POST['tag'] ?? 'Général'),
                'tagIds' => $savedTagIds,
                'mentionedUserIds' => $submittedMentionIds,
                'attachments' => Attachment::responseMetadata($attachments),
                'pollOptions' => $typePublication === 'question' ? $pollOptions : [],
                'moderationPending' => (bool)$estSignale,
            ], $returnUrl);
        } catch (PDOException | RuntimeException | InvalidArgumentException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Attachment::removeNewFiles($attachments ?? []);
            $message = $exception instanceof InvalidArgumentException
                ? $exception->getMessage()
                : "La publication n'a pas pu être enregistrée.";
            $this->respondError($message, $returnUrl);
        }
    }

    private function publicationReturnUrl(): string
    {
        $view = in_array($_POST['return_view'] ?? '', ['latest', 'popular', 'saved'], true)
            ? $_POST['return_view']
            : 'latest';
        $zoneId = max(0, (int)($_POST['return_zone'] ?? 0));
        $categoryId = max(0, (int)($_POST['return_category'] ?? 0));
        $query = ['view' => $view];

        if ($zoneId > 0) {
            $query['zone'] = $zoneId;
        }
        if ($categoryId > 0) {
            $query['category'] = $categoryId;
        }

        return url('salon') . '?' . http_build_query($query);
    }

    /**
     * Création d'un commentaire avec modération automatique
     */
    public function createComment(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (empty($_SESSION['user_id'])) {
            $_SESSION['flash_error'] = "Vous devez être connecté pour commenter.";
            header('Location: ' . url('login'));
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . url());
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $publicationId = (int)($_POST['publication_id'] ?? 0);
        $contenu = trim($_POST['contenu'] ?? '');
        $parentCommentId = 0;
        if (isset($_POST['parent_comment_id']) && $_POST['parent_comment_id'] !== '') {
            $rawParentCommentId = $_POST['parent_comment_id'];
            $validatedParentCommentId = is_scalar($rawParentCommentId)
                ? filter_var($rawParentCommentId, FILTER_VALIDATE_INT)
                : false;
            if ($validatedParentCommentId === false || $validatedParentCommentId <= 0) {
                $this->respondError('Le commentaire auquel vous répondez est invalide.');
                return;
            }
            $parentCommentId = $validatedParentCommentId;
        }
        if (!$this->pdo || $publicationId <= 0) {
            $this->respondError('Publication introuvable.');
            return;
        }

        $publicationStatement = $this->pdo->prepare(
            'SELECT utilisateur_id, zone_id, categorie_id, titre, type_publication, commentaires_fermes, est_signale
             FROM publications WHERE id = :publication_id LIMIT 1'
        );
        $publicationStatement->execute(['publication_id' => $publicationId]);
        $publication = $publicationStatement->fetch(PDO::FETCH_ASSOC);
        $roleStatement = $this->pdo->prepare('SELECT role FROM utilisateurs WHERE id = :user_id LIMIT 1');
        $roleStatement->execute(['user_id' => $userId]);
        $storedRole = $roleStatement->fetchColumn();
        if (!$publication || !is_string($storedRole) || $storedRole === '') {
            $this->respondError('Publication ou compte utilisateur introuvable.');
            return;
        }
        $userRole = strtolower(trim($storedRole));
        $canAccess = !empty($publication['categorie_id'])
            ? $this->salonModel->canAccessCategory($userId, (int)$publication['categorie_id'], $userRole)
            : $this->salonModel->canAccessZone($userId, (int)$publication['zone_id'], $userRole);
        if ($publication['type_publication'] !== 'discussion'
            || (bool)$publication['commentaires_fermes']
            || (bool)$publication['est_signale']
            || !$canAccess) {
            $this->respondError('Les commentaires ne sont pas disponibles pour cette publication.');
            return;
        }
        if ($parentCommentId > 0) {
            $parentStatement = $this->pdo->prepare(
                'SELECT id FROM commentaires
                 WHERE id = :parent_id AND publication_id = :publication_id AND est_signale = 0
                 LIMIT 1'
            );
            $parentStatement->execute([
                'parent_id' => $parentCommentId,
                'publication_id' => $publicationId,
            ]);
            if (!$parentStatement->fetchColumn()) {
                $this->respondError('Le commentaire auquel vous répondez est introuvable.');
                return;
            }
        }

        try {
            $uploadedFiles = $this->attachmentModel->validate($_FILES['pieces_jointes'] ?? []);
        } catch (InvalidArgumentException $exception) {
            $this->respondError($exception->getMessage());
            return;
        }

        if (empty($contenu) || $publicationId <= 0) {
            $this->respondError("Le contenu du commentaire est obligatoire.");
            return;
        }

        // 1. Analyse du commentaire par ModerationService
        $analyse = $this->moderationService->analyser($contenu);

        if ($analyse['status'] === 'bloquer') {
            $this->respondError("Commentaire refusé : termes inappropriés détectés.");
            return;
        }

        $contenuFinal = $analyse['content'];
        $estSignale = ($analyse['status'] === 'signaler') ? 1 : 0;

        // 2. Insertion en base de données
        if (!$this->pdo) {
            $_SESSION['flash_error'] = "Erreur de connexion à la base de données.";
            header('Location: ' . url());
            exit;
        }

        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare("
            INSERT INTO commentaires (publication_id, parent_comment_id, utilisateur_id, contenu, est_signale, date_creation)
            VALUES (:pub_id, :parent_comment_id, :user_id, :contenu, :est_signale, NOW())
            ");

            $stmt->execute([
            'pub_id'      => $publicationId,
            'parent_comment_id' => $parentCommentId > 0 ? $parentCommentId : null,
            'user_id'     => $userId,
            'contenu'     => $contenuFinal,
            'est_signale' => $estSignale
            ]);

            $commentId = (int)$this->pdo->lastInsertId();
            $attachments = $this->attachmentModel->store($this->pdo, 'commentaire', $commentId, $uploadedFiles);

            if ($estSignale) {
                $this->moderationService->creerSignalementAutomatique('commentaire', $commentId);
            } else {
                $this->notificationModel->notifyComment(
                    (int)$publication['utilisateur_id'],
                    $userId,
                    (string)$publication['titre'],
                    $publicationId
                );
            }
            $this->salonModel->synchronizePublicationSolution($publicationId);
            $this->pdo->commit();

            $authorStatement = $this->pdo->prepare('SELECT prenom, nom, role, avatar_url FROM utilisateurs WHERE id = ? LIMIT 1');
            $authorStatement->execute([$userId]);
            $author = $authorStatement->fetch(PDO::FETCH_ASSOC);

            $this->respondSuccess('Commentaire ajouté avec succès.', [
                'id' => $commentId,
                'parent_comment_id' => $parentCommentId > 0 ? $parentCommentId : null,
                'contenu' => $contenuFinal,
                'date_creation' => 'À l\'instant',
                'author_id' => $userId,
                'prenom' => $author['prenom'] ?? '',
                'nom' => $author['nom'] ?? '',
                'author_role' => $author['role'] ?? '',
                'author_avatar' => $author['avatar_url'] ?? '',
                'attachments' => Attachment::responseMetadata($attachments),
            ]);
        } catch (PDOException | RuntimeException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Attachment::removeNewFiles($attachments ?? []);
            $this->respondError("Le commentaire n'a pas pu être enregistré.");
        }
    }

    public function discussion(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        header('Content-Type: application/json; charset=UTF-8');

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $publicationId = (int)($_GET['id'] ?? 0);
        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Connexion requise.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$this->pdo || $publicationId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Publication invalide.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $statement = $this->pdo->prepare("
            SELECT publication.id, publication.titre, publication.contenu, publication.date_creation,
                   publication.zone_id, publication.categorie_id, publication.est_signale, publication.est_epingle, publication.commentaires_fermes,
                   author.id AS author_id, author.prenom, author.nom, author.role AS author_role, author.avatar_url AS author_avatar,
                   category.nom AS category_name, zone.nom AS zone_name
            FROM publications publication
            JOIN utilisateurs author ON author.id = publication.utilisateur_id
            JOIN zones zone ON zone.id = publication.zone_id
            LEFT JOIN categories category ON category.id = publication.categorie_id
            WHERE publication.id = :publication_id
              AND publication.type_publication = 'discussion'
            LIMIT 1
        ");
        $statement->execute(['publication_id' => $publicationId]);
        $publication = $statement->fetch(PDO::FETCH_ASSOC);
        $roleStatement = $this->pdo->prepare('SELECT role FROM utilisateurs WHERE id = :user_id LIMIT 1');
        $roleStatement->execute(['user_id' => $userId]);
        $storedRole = $roleStatement->fetchColumn();
        if (!$publication || !is_string($storedRole) || $storedRole === '') {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Discussion introuvable.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $userRole = strtolower(trim($storedRole));
        $canAccess = !empty($publication['categorie_id'])
            ? $this->salonModel->canAccessCategory($userId, (int)$publication['categorie_id'], $userRole)
            : $this->salonModel->canAccessZone($userId, (int)$publication['zone_id'], $userRole);
        if ((bool)$publication['est_signale'] || !$canAccess) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Vous n’avez pas accès à cette discussion.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $comments = $this->pdo->prepare("
            SELECT comment.id, comment.parent_comment_id, comment.contenu, comment.date_creation, comment.est_solution, comment.est_epingle,
                   author.id AS author_id, author.prenom, author.nom, author.role AS author_role, author.avatar_url AS author_avatar,
                   COUNT(reaction.id) AS likes_count,
                   MAX(reaction.type_reaction) AS user_reaction,
                   MAX(reaction.utilisateur_id = :user_id) AS user_liked
            FROM commentaires comment
            JOIN utilisateurs author ON author.id = comment.utilisateur_id
            LEFT JOIN reactions reaction
              ON reaction.type_cible = 'commentaire'
             AND reaction.cible_id = comment.id
            WHERE comment.publication_id = :publication_id
              AND comment.est_signale = 0
            GROUP BY comment.id, comment.parent_comment_id, comment.contenu, comment.date_creation, comment.est_solution, comment.est_epingle,
                     author.id, author.prenom, author.nom, author.role, author.avatar_url
            ORDER BY comment.est_epingle DESC, comment.est_solution DESC, likes_count DESC, comment.date_creation ASC
        ");
        $comments->execute(['publication_id' => $publicationId, 'user_id' => $userId]);

        $publicationAttachments = Attachment::responseMetadata(
            Attachment::findForTarget($this->pdo, 'publication', $publicationId)
        );

        echo json_encode([
            'success' => true,
            'publication' => $publication,
            'attachments' => $publicationAttachments,
            'comments' => $comments->fetchAll(PDO::FETCH_ASSOC),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function vote(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        header('Content-Type: application/json; charset=UTF-8');

        $userId = (int)($_SESSION['user_id'] ?? 0);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($userId <= 0) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Connexion requise.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $publicationId = (int)($_POST['publication_id'] ?? 0);
        $optionId = (int)($_POST['option_id'] ?? 0);
        if (!$this->pdo || $publicationId <= 0 || $optionId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Choix de sondage invalide.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $this->pdo->beginTransaction();
            $publicationStatement = $this->pdo->prepare("
                SELECT publication.zone_id, publication.categorie_id, publication.est_signale
                FROM publications publication
                WHERE publication.id = :publication_id
                  AND publication.type_publication IN ('sondage', 'question')
                FOR UPDATE
            ");
            $publicationStatement->execute(['publication_id' => $publicationId]);
            $publication = $publicationStatement->fetch(PDO::FETCH_ASSOC);
            $roleStatement = $this->pdo->prepare('SELECT role FROM utilisateurs WHERE id = :user_id LIMIT 1');
            $roleStatement->execute(['user_id' => $userId]);
            $storedRole = $roleStatement->fetchColumn();
            $userRole = is_string($storedRole) ? strtolower(trim($storedRole)) : '';
            $canAccess = $publication && $userRole !== '' && (
                !empty($publication['categorie_id'])
                    ? $this->salonModel->canAccessCategory($userId, (int)$publication['categorie_id'], $userRole)
                    : $this->salonModel->canAccessZone($userId, (int)$publication['zone_id'], $userRole)
            );
            if (!$publication || (bool)$publication['est_signale'] || !$canAccess) {
                $this->pdo->rollBack();
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Ce sondage n’est pas accessible.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $optionCheck = $this->pdo->prepare(
                'SELECT id FROM sondage_options WHERE id = :option_id AND publication_id = :publication_id LIMIT 1'
            );
            $optionCheck->execute(['option_id' => $optionId, 'publication_id' => $publicationId]);
            if (!$optionCheck->fetchColumn()) {
                $this->pdo->rollBack();
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Ce choix ne correspond pas au sondage.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $deleteVote = $this->pdo->prepare("
                DELETE vote FROM sondage_votes vote
                JOIN sondage_options option_row ON option_row.id = vote.option_id
                WHERE option_row.publication_id = :publication_id
                  AND vote.utilisateur_id = :user_id
            ");
            $deleteVote->execute(['publication_id' => $publicationId, 'user_id' => $userId]);
            $insertVote = $this->pdo->prepare(
                'INSERT INTO sondage_votes (option_id, utilisateur_id) VALUES (:option_id, :user_id)'
            );
            $insertVote->execute(['option_id' => $optionId, 'user_id' => $userId]);
            $this->pdo->commit();

            $optionsStatement = $this->pdo->prepare("
                SELECT option_row.id, option_row.texte,
                       (SELECT COUNT(*) FROM sondage_votes vote WHERE vote.option_id = option_row.id) AS votes
                FROM sondage_options option_row
                WHERE option_row.publication_id = :publication_id
                ORDER BY option_row.ordre, option_row.id
            ");
            $optionsStatement->execute(['publication_id' => $publicationId]);
            echo json_encode([
                'success' => true,
                'message' => 'Votre vote a été enregistré.',
                'option_id' => $optionId,
                'options' => $optionsStatement->fetchAll(PDO::FETCH_ASSOC),
            ], JSON_UNESCAPED_UNICODE);
        } catch (PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Vote au sondage impossible : ' . $exception->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Votre vote n’a pas pu être enregistré.'], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Affiche une publication individuelle
     */
    public function show(int $publicationId): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $_SESSION['flash_error'] = "Vous devez être connecté pour voir cette publication.";
            header('Location: ' . url('login'));
            exit;
        }

        if (!$this->pdo || $publicationId <= 0) {
            http_response_code(404);
            exit('Publication introuvable.');
        }

        $roleStatement = $this->pdo->prepare('SELECT role FROM utilisateurs WHERE id = :user_id LIMIT 1');
        $roleStatement->execute(['user_id' => $userId]);
        $storedRole = $roleStatement->fetchColumn();
        if (!is_string($storedRole) || $storedRole === '') {
            http_response_code(401);
            exit('Compte utilisateur introuvable.');
        }
        $userRole = strtolower(trim($storedRole));

        $statement = $this->pdo->prepare("
            SELECT publication.id, publication.titre, publication.contenu, publication.date_creation,
                   publication.zone_id, publication.categorie_id, publication.type_publication, publication.statut,
                   publication.commentaires_fermes, publication.est_signale, publication.est_epingle,
                   author.id AS author_id, author.prenom, author.nom, author.role AS author_role, author.avatar_url,
                   category.nom AS category_name, zone.id AS zone_id, zone.nom AS zone_name,
                   (SELECT COUNT(*) FROM reactions r WHERE r.type_cible = 'publication' AND r.cible_id = publication.id) AS likes_count,
                   (SELECT r.type_reaction FROM reactions r WHERE r.type_cible = 'publication' AND r.cible_id = publication.id AND r.utilisateur_id = :reaction_user LIMIT 1) AS user_reaction,
                   (SELECT COUNT(*) FROM reactions r WHERE r.type_cible = 'publication' AND r.cible_id = publication.id AND r.utilisateur_id = :reaction_user2) > 0 AS user_liked,
                   (SELECT id FROM publications_sauvegardees s WHERE s.utilisateur_id = :saved_user AND s.publication_id = publication.id LIMIT 1) AS saved_id
            FROM publications publication
            JOIN utilisateurs author ON author.id = publication.utilisateur_id
            JOIN zones zone ON zone.id = publication.zone_id
            LEFT JOIN categories category ON category.id = publication.categorie_id
            WHERE publication.id = :publication_id
            LIMIT 1
        ");
        $statement->execute([
            'publication_id' => $publicationId,
            'reaction_user' => $userId,
            'reaction_user2' => $userId,
            'saved_user' => $userId,
        ]);
        $publication = $statement->fetch(PDO::FETCH_ASSOC);
        $canAccess = $publication && (
            !empty($publication['categorie_id'])
                ? $this->salonModel->canAccessCategory($userId, (int)$publication['categorie_id'], $userRole)
                : $this->salonModel->canAccessZone($userId, (int)$publication['zone_id'], $userRole)
        );
        if (!$publication || (bool)$publication['est_signale'] || !$canAccess) {
            http_response_code(404);
            exit('Publication introuvable ou accès non autorisé.');
        }

        $publicationTags = $this->publicationMetadata->getPublicationTags([$publicationId])[$publicationId] ?? [];
        $publicationMentions = $this->publicationMetadata->getPublicationMentions([$publicationId])[$publicationId] ?? [];

        $commentsStatement = $this->pdo->prepare("
            SELECT comment.id, comment.parent_comment_id, comment.contenu, comment.date_creation, comment.est_solution, comment.est_epingle,
                   author.id AS author_id, author.prenom, author.nom, author.avatar_url, author.role AS author_role,
                   COUNT(reaction.id) AS likes_count,
                   MAX(CASE WHEN reaction.utilisateur_id = :reaction_user_id THEN reaction.type_reaction END) AS user_reaction,
                   MAX(reaction.utilisateur_id = :user_id) AS user_liked
            FROM commentaires comment
            JOIN utilisateurs author ON author.id = comment.utilisateur_id
            LEFT JOIN reactions reaction
              ON reaction.type_cible = 'commentaire'
             AND reaction.cible_id = comment.id
            WHERE comment.publication_id = :publication_id
              AND comment.est_signale = 0
            GROUP BY comment.id, comment.parent_comment_id, comment.contenu, comment.date_creation, comment.est_solution, comment.est_epingle,
                     author.id, author.prenom, author.nom, author.avatar_url, author.role
            ORDER BY comment.est_epingle DESC, comment.est_solution DESC, comment.date_creation ASC
        ");
        $commentsStatement->execute([
            'publication_id' => $publicationId,
            'reaction_user_id' => $userId,
            'user_id' => $userId,
        ]);
        $comments = $commentsStatement->fetchAll(PDO::FETCH_ASSOC);

        $attachments = $this->pdo->prepare("
            SELECT id, nom_fichier, type_mime, taille
            FROM pieces_jointes
            WHERE type_cible = 'publication' AND cible_id = :publication_id
            ORDER BY date_upload, id
        ");
        $attachments->execute(['publication_id' => $publicationId]);
        $publicationAttachments = $attachments->fetchAll(PDO::FETCH_ASSOC);

        $commentAttachments = [];
        if ($comments) {
            $commentIds = array_map(static fn (array $comment): int => (int)$comment['id'], $comments);
            $placeholders = implode(',', array_fill(0, count($commentIds), '?'));
            $commentAttachmentStatement = $this->pdo->prepare("
                SELECT id, cible_id, nom_fichier, type_mime, taille
                FROM pieces_jointes
                WHERE type_cible = 'commentaire' AND cible_id IN ($placeholders)
                ORDER BY date_upload, id
            ");
            $commentAttachmentStatement->execute($commentIds);
            foreach ($commentAttachmentStatement->fetchAll(PDO::FETCH_ASSOC) as $attachment) {
                $commentAttachments[(int)$attachment['cible_id']][] = $attachment;
            }
        }

        $pollOptions = [];
        if ($publication['type_publication'] === 'question') {
            $pollStatement = $this->pdo->prepare("
                SELECT option_row.id, option_row.texte,
                       COUNT(vote.utilisateur_id) AS votes,
                       MAX(vote.utilisateur_id = :user_id) AS user_voted
                FROM sondage_options option_row
                LEFT JOIN sondage_votes vote ON vote.option_id = option_row.id
                WHERE option_row.publication_id = :publication_id
                GROUP BY option_row.id, option_row.texte, option_row.ordre
                ORDER BY option_row.ordre, option_row.id
            ");
            $pollStatement->execute(['publication_id' => $publicationId, 'user_id' => $userId]);
            $pollOptions = $pollStatement->fetchAll(PDO::FETCH_ASSOC);
        }

        $pageBase = $GLOBALS['baseUrl'] ?? '';
        $pageAsset = $GLOBALS['assetBase'] ?? url('public/assets');
        $unreadCount = (new Notification($this->pdo))->countUnread($userId);
        $socialModel = new Social($this->pdo);
        $unreadMessagesCount = $socialModel->getUnreadMessageCount($userId);

        if (!$this->isAjaxRequest() && !isMobileDevice()) {
            header('Location: ' . url('salon?discussion=' . $publicationId));
            exit;
        }

        require getViewPath('publication/show.php');
    }

    private function isAjaxRequest(): bool
    {
        return isset($_POST['ajax'])
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }

    private function respondSuccess(string $message, array $data = [], ?string $fallbackUrl = null): void
    {
        if ($this->isAjaxRequest()) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => true, 'message' => $message] + $data, JSON_UNESCAPED_UNICODE);
            exit;
        }

        $_SESSION['flash_success'] = $message;
        header('Location: ' . ($fallbackUrl ?? url()));
        exit;
    }

    private function respondError(string $message, ?string $fallbackUrl = null): void
    {
        if ($this->isAjaxRequest()) {
            header('Content-Type: application/json; charset=UTF-8', true, 422);
            echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $_SESSION['flash_error'] = $message;
        header('Location: ' . ($fallbackUrl ?? url()));
        exit;
    }
}
