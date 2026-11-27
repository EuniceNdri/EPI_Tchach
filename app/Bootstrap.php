<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session logging for dev server (from ArMi branch)
if (PHP_SAPI === 'cli-server') {
    error_log(sprintf(
        '[SESSION] %s %s cookie=%s active=%s user_id=%s',
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
        isset($_COOKIE[session_name()]) ? 'present' : 'absent',
        session_status() === PHP_SESSION_ACTIVE ? 'yes' : 'no',
        !empty($_SESSION['user_id']) ? 'set' : 'empty'
    ));
}

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

if (!function_exists('controllerFile')) {
    function controllerFile(string $controller): string
    {
        static $files = [
            'MentionApiController' => '/app/Controllers/Api/MentionApiController.php',
            'TagApiController' => '/app/Controllers/Api/TagApiController.php',
            'NotificationApiController' => '/app/Controllers/Api/NotificationApiController.php',
            'ReactionApiController' => '/app/Controllers/Api/ReactionApiController.php',
            'AdminController' => '/app/Controllers/Admin/AdminController.php',
            'AttachmentController' => '/app/Controllers/Attachments/AttachmentController.php',
            'AuthController' => '/app/Controllers/Auth/AuthController.php',
            'DashboardController' => '/app/Controllers/Dashboard/DashboardController.php',
            'ModerationController' => '/app/Controllers/Moderation/ModerationController.php',
            'NotificationController' => '/app/Controllers/Notifications/NotificationController.php',
            'ProfileController' => '/app/Controllers/Profile/ProfileController.php',
            'PublicationController' => '/app/Controllers/Publications/PublicationController.php',
            'ReactionController' => '/app/Controllers/Publications/ReactionController.php',
            'SalonController' => '/app/Controllers/Salon/SalonController.php',
            'SearchController' => '/app/Controllers/Search/SearchController.php',
            'SignalementController' => '/app/Controllers/Moderation/SignalementController.php',
            'SocialController' => '/app/Controllers/Social/SocialController.php',
            'BinomageController' => '/app/Controllers/Social/BinomageController.php',
            'StoryController' => '/app/Controllers/Social/StoryController.php',
        ];

        if (!isset($files[$controller])) {
            throw new InvalidArgumentException(sprintf('Contrôleur inconnu : %s.', $controller));
        }

        return ROOT_PATH . $files[$controller];
    }
}

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/app/Models/Platform/LandingContent.php';
require_once ROOT_PATH . '/app/Routing/Router.php';

$appConfiguration = require ROOT_PATH . '/config/app.php';
date_default_timezone_set($appConfiguration['timezone'] ?? 'UTC');

if (!function_exists('getRequestedRoute')) {
    function getRequestedRoute(): string
    {
        foreach (['url', 'route', 'page'] as $parameter) {
            if (!empty($_GET[$parameter])) {
                return trim((string) $_GET[$parameter], '/');
            }
        }

        if (!empty($_SERVER['PATH_INFO'])) {
            return trim((string) $_SERVER['PATH_INFO'], '/');
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($requestUri, PHP_URL_PATH) ?? '/';
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $scriptDir = rtrim(dirname($scriptName), '/\\');

        if ($scriptName && strpos($path, $scriptName) === 0) {
            $path = substr($path, strlen($scriptName));
        } elseif ($scriptDir && $scriptDir !== '/' && $scriptDir !== '.' && strpos($path, $scriptDir) === 0) {
            $path = substr($path, strlen($scriptDir));
        }

        $cleanPath = trim($path, '/');
        if (strpos($cleanPath, 'public/') === 0) {
            $cleanPath = substr($cleanPath, 7);
        } elseif ($cleanPath === 'public') {
            $cleanPath = '';
        }

        if (substr($cleanPath, -4) === '.php') {
            $cleanPath = substr($cleanPath, 0, -4);
        }

        return trim($cleanPath, '/');
    }
}

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir = rtrim(dirname($scriptName), '/\\');
$isPublicEntry = substr($scriptDir, -7) === '/public';

if ($isPublicEntry) {
    $projectBase = substr($scriptDir, 0, -7);
    $baseUrl = $scriptDir;
    $assetBase = $projectBase . '/public/assets';
} else {
    $projectBase = ($scriptDir === '' || $scriptDir === '.' || $scriptDir === '/') ? '' : $scriptDir;
    $baseUrl = $projectBase;
    $assetBase = ($projectBase !== '' ? $projectBase : '') . '/public/assets';
}

$base = $baseUrl;
$assets = $assetBase;

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        global $baseUrl;
        $trimmed = ltrim($path, '/');
        if ($trimmed === '' || $trimmed === 'landing' || $trimmed === 'home') {
            return $baseUrl !== '' ? $baseUrl : '/';
        }

        return ($baseUrl !== '' ? $baseUrl : '') . '/' . $trimmed;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        global $assetBase;
        $clean = ltrim($path, '/');
        if (strpos($clean, 'public/assets/') === 0) {
            $clean = substr($clean, 14);
        } elseif (strpos($clean, 'assets/') === 0) {
            $clean = substr($clean, 7);
        }

        return $assetBase . '/' . $clean;
    }
}

if (!function_exists('loadActiveFilieres')) {
    function loadActiveFilieres(?PDO $pdo): array
    {
        if (!$pdo) {
            error_log('Chargement des filières impossible : ' . ($GLOBALS['dbError'] ?? 'Connexion indisponible.'));
            return [[], true];
        }

        try {
            $statement = $pdo->query(
                'SELECT id, nom, code, description, image_url, slogan
                 FROM filieres
                 WHERE est_active = 1
                 ORDER BY nom ASC'
            );
            return [$statement->fetchAll(), false];
        } catch (PDOException $exception) {
            error_log('Chargement des champs visuels des filières impossible : ' . $exception->getMessage());
            try {
                $statement = $pdo->query(
                    'SELECT id, nom, code, description, NULL AS image_url, NULL AS slogan
                     FROM filieres
                     WHERE est_active = 1
                     ORDER BY nom ASC'
                );
                return [$statement->fetchAll(), false];
            } catch (PDOException $fallbackException) {
                error_log('Chargement des filières impossible : ' . $fallbackException->getMessage());
                return [[], true];
            }
        }
    }
}

if (!function_exists('renderAvatar')) {
    /**
     * Génère l'HTML d'un avatar moderne avec photo ou initiale dégradée
     *
     * @param string $prenom Prénom
     * @param string $nom Nom
     * @param string|null $avatarUrl Chemin relatif ou URL de l'avatar
     * @param int $size Taille en pixels (par défaut 42)
     * @param bool $showDot Afficher l'indicateur en ligne
     * @param string $extraClass Classes CSS additionnelles
     * @return string HTML de l'avatar
     */
    function renderAvatar(string $prenom, string $nom = '', ?string $avatarUrl = null, int $size = 42, bool $showDot = false, string $extraClass = ''): string
    {
        $fullName = trim($prenom . ' ' . $nom);
        if ($fullName === '') {
            $fullName = 'Membre';
        }
        $initial = mb_strtoupper(mb_substr(trim($prenom !== '' ? $prenom : $fullName), 0, 1));
        if ($initial === '') {
            $initial = 'M';
        }

        // Gradients modernes basés sur l'initiale
        $char = $initial;
        if (in_array($char, ['A', 'B', 'C', 'D'], true)) {
            $bg = 'linear-gradient(135deg, #0d9488 0%, #059669 100%)'; // Teal / Emerald
        } elseif (in_array($char, ['E', 'F', 'G', 'H'], true)) {
            $bg = 'linear-gradient(135deg, #2563eb 0%, #3b82f6 100%)'; // Royal Blue
        } elseif (in_array($char, ['I', 'J', 'K', 'L'], true)) {
            $bg = 'linear-gradient(135deg, #7c3aed 0%, #8b5cf6 100%)'; // Purple / Violet
        } elseif (in_array($char, ['M', 'N', 'O', 'P'], true)) {
            $bg = 'linear-gradient(135deg, #db2777 0%, #ec4899 100%)'; // Pink / Rose
        } elseif (in_array($char, ['Q', 'R', 'S', 'T'], true)) {
            $bg = 'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'; // Amber / Orange
        } else {
            $bg = 'linear-gradient(135deg, #0284c7 0%, #06b6d4 100%)'; // Cyan / Sky
        }

        $fontSize = round($size * 0.42);
        $escapedName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
        $classes = 'campus-avatar-wrap ' . trim($extraClass);

        $dotHtml = $showDot ? '<span class="campus-online-dot"></span>' : '';

        $cleanAvatar = $avatarUrl !== null ? trim($avatarUrl) : '';
        if ($cleanAvatar !== '') {
            if (preg_match('#^https?://#i', $cleanAvatar)) {
                $imgSrc = $cleanAvatar;
            } elseif (str_starts_with(ltrim($cleanAvatar, '/'), 'public/')) {
                $imgSrc = url(ltrim($cleanAvatar, '/'));
            } else {
                $imgSrc = url('public/' . ltrim($cleanAvatar, '/'));
            }
            $escapedSrc = htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8');
            return "<div class=\"{$classes}\" style=\"width:{$size}px; height:{$size}px; font-size:{$fontSize}px; position:relative; overflow:hidden; border-radius:50%; display:inline-flex; align-items:center; justify-content:center;\" title=\"{$escapedName}\">"
                 . "<img class=\"campus-avatar-img\" src=\"{$escapedSrc}\" alt=\"{$escapedName}\" loading=\"lazy\" style=\"width:100%; height:100%; object-fit:cover; border-radius:50%; display:block;\" onerror=\"this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.setProperty('display', 'flex', 'important');\" />"
                 . "<span class=\"campus-avatar-fallback\" style=\"display:none !important; width:100%; height:100%; border-radius:50%; align-items:center; justify-content:center; color:#fff; font-weight:800; background:{$bg};\">{$initial}</span>"
                 . $dotHtml
                 . "</div>";
        }

        return "<div class=\"{$classes}\" style=\"width:{$size}px; height:{$size}px; font-size:{$fontSize}px;\" title=\"{$escapedName}\">"
             . "<span class=\"campus-avatar-fallback\" style=\"background:{$bg};\">{$initial}</span>"
             . $dotHtml
             . "</div>";
    }
}

if (!function_exists('getUserBadges')) {
    /**
     * Calcule et retourne la liste ordonnée des badges de décoration d'un utilisateur.
     *
     * @param array $user Données utilisateur (id, role, annee, etc.)
     * @param PDO|null $pdo Instance PDO optionnelle
     * @return array Liste des badges avec code, libelle, icone, classe CSS, et niveau de priorité
     */
    function getUserBadges(array $user, ?PDO $pdo = null): array
    {
        global $pdo;
        $badges = [];
        $userId = (int)($user['id'] ?? ($user['utilisateur_id'] ?? ($user['auteur_id'] ?? 0)));
        $role = strtolower(trim((string)($user['role'] ?? ($user['author_role'] ?? ''))));
        $annee = (int)($user['annee'] ?? ($user['author_annee'] ?? 0));

        // 1. Administrateur (Priorité 1)
        if ($role === 'administrateur' || $role === 'admin') {
            $badges[] = [
                'code' => 'admin',
                'label' => 'Admin',
                'icon' => 'admin_panel_settings',
                'class' => 'badge-admin',
                'priority' => 1
            ];
        }

        // 2. Professeur (Priorité 2)
        if ($role === 'professeur') {
            $badges[] = [
                'code' => 'prof',
                'label' => 'Professeur',
                'icon' => 'school',
                'class' => 'badge-prof',
                'priority' => 2
            ];
        }

        // 3. Délégué Général (Priorité 3)
        if ($role === 'delegue_general') {
            $badges[] = [
                'code' => 'delegue-gen',
                'label' => 'Délégué Général',
                'icon' => 'military_tech',
                'class' => 'badge-delegue-gen',
                'priority' => 3
            ];
        }

        // 4. Délégué de classe (Priorité 4)
        if ($role === 'delegue_de_classe') {
            $badges[] = [
                'code' => 'delegue',
                'label' => 'Délégué',
                'icon' => 'badge',
                'class' => 'badge-delegue',
                'priority' => 4
            ];
        }

        // 5 & 6. Mentor / Mentoré (Priorité 5 & 6)
        $isMentor = !empty($user['is_mentor']);
        $isMentore = !empty($user['is_mentore']);

        // Vérification automatique en cache mémoire si non fourni
        if (!$isMentor && !$isMentore && $userId > 0 && isset($pdo) && $pdo instanceof PDO) {
            static $binomageBadgeCache = [];
            if (!isset($binomageBadgeCache[$userId])) {
                try {
                    $bStmt = $pdo->prepare("
                        SELECT 
                            SUM(CASE WHEN mentor_id = ? AND statut = 'accepte' THEN 1 ELSE 0 END) as cnt_mentor,
                            SUM(CASE WHEN mentore_id = ? AND statut = 'accepte' THEN 1 ELSE 0 END) as cnt_mentore
                        FROM binomages 
                        WHERE (mentor_id = ? OR mentore_id = ?) AND statut = 'accepte'
                    ");
                    $bStmt->execute([$userId, $userId, $userId, $userId]);
                    $bRow = $bStmt->fetch(PDO::FETCH_ASSOC);
                    $binomageBadgeCache[$userId] = [
                        'mentor' => (int)($bRow['cnt_mentor'] ?? 0) > 0,
                        'mentore' => (int)($bRow['cnt_mentore'] ?? 0) > 0,
                    ];
                } catch (Throwable $t) {
                    $binomageBadgeCache[$userId] = ['mentor' => false, 'mentore' => false];
                }
            }
            $isMentor = $binomageBadgeCache[$userId]['mentor'] ?? false;
            $isMentore = $binomageBadgeCache[$userId]['mentore'] ?? false;
        }

        if ($isMentor) {
            $badges[] = [
                'code' => 'mentor',
                'label' => 'Mentor',
                'icon' => 'volunteer_activism',
                'class' => 'badge-mentor',
                'priority' => 5
            ];
        }

        if ($isMentore) {
            $badges[] = [
                'code' => 'mentore',
                'label' => 'Mentoré',
                'icon' => 'group',
                'class' => 'badge-mentore',
                'priority' => 6
            ];
        }

        // 7 & 8. Année scolaire (2ème année puis 1ère année)
        if ($annee === 2) {
            $badges[] = [
                'code' => 'annee-2',
                'label' => '2ème année',
                'icon' => 'looks_two',
                'class' => 'badge-annee-2',
                'priority' => 7
            ];
        } elseif ($annee === 1) {
            $badges[] = [
                'code' => 'annee-1',
                'label' => '1ère année',
                'icon' => 'looks_one',
                'class' => 'badge-annee-1',
                'priority' => 8
            ];
        }

        // Tri par ordre de priorité
        usort($badges, static fn($a, $b) => $a['priority'] <=> $b['priority']);

        return $badges;
    }
}

if (!function_exists('renderUserBadges')) {
    /**
     * Rendu HTML propre et accessible d'une liste de badges de décoration.
     *
     * @param array $badges Liste des badges issus de getUserBadges()
     * @param int $limit Nombre maximum de badges affichés (ex: 1 commentaire, 2 post, 10 profil)
     * @param string $extraClass Classes CSS supplémentaires pour le conteneur
     * @return string Code HTML des badges
     */
    function renderUserBadges(array $badges, int $limit = 2, string $extraClass = ''): string
    {
        if (empty($badges)) {
            return '';
        }

        $slice = array_slice($badges, 0, $limit);
        $html = '<span class="campus-badges-list ' . htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8') . '">';
        foreach ($slice as $b) {
            $label = htmlspecialchars($b['label'] ?? '', ENT_QUOTES, 'UTF-8');
            $icon = htmlspecialchars($b['icon'] ?? '', ENT_QUOTES, 'UTF-8');
            $badgeClass = htmlspecialchars($b['class'] ?? 'badge-default', ENT_QUOTES, 'UTF-8');

            $html .= '<span class="campus-user-badge ' . $badgeClass . '" title="' . $label . '">'
                   . '<span class="material-symbols-outlined badge-icon" aria-hidden="true">' . $icon . '</span>'
                   . '<span class="badge-label">' . $label . '</span>'
                   . '</span>';
        }
        $html .= '</span>';

        return $html;
    }
}

if (!function_exists('isMobileDevice')) {
    /**
     * Détecte si la requête provient d'un smartphone ou si le mode mobile est forcé.
     */
    function isMobileDevice(): bool
    {
        if (isset($_GET['device'])) {
            $forced = strtolower(trim((string)$_GET['device']));
            if ($forced === 'mobile' || $forced === 'smartphone') {
                $_SESSION['device_preference'] = 'smartphone';
                return true;
            }
            if ($forced === 'desktop') {
                $_SESSION['device_preference'] = 'desktop';
                return false;
            }
        }

        if (isset($_SESSION['device_preference'])) {
            return $_SESSION['device_preference'] === 'smartphone';
        }

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        return (bool)preg_match('/(?:iphone|ipod|windows phone|blackberry|opera mini|mobile|android.*mobile)/i', $userAgent);
    }
}

if (!function_exists('getViewPath')) {
    /**
     * Résout automatiquement le chemin de la vue (smartphone en priorité si mobile, avec repli desktop et alias transparents).
     */
    function getViewPath(string $subpath): string
    {
        $cleanPath = ltrim($subpath, '/');
        $device = isMobileDevice() ? 'smartphone' : 'desktop';

        // Table des alias canoniques pour supporter indifféremment les deux dénominations
        $aliases = [
            'salon/index.php' => ['salon/index.php', 'salon/salon_generale.php'],
            'salon/salon_generale.php' => ['salon/salon_generale.php', 'salon/index.php'],
            'salon/show.php' => ['salon/show.php', 'publication/show.php'],
            'publication/show.php' => ['publication/show.php', 'salon/show.php'],
            'profil/index.php' => ['profil/index.php', 'profile/index.php'],
            'profile/index.php' => ['profile/index.php', 'profil/index.php'],
            'profil/edit.php' => ['profil/edit.php', 'profile/edit.php', 'profil/index.php', 'profile/index.php'],
            'profile/edit.php' => ['profile/edit.php', 'profil/edit.php', 'profile/index.php', 'profil/index.php'],
            'amis/index.php' => ['amis/index.php', 'friends/index.php'],
            'friends/index.php' => ['friends/index.php', 'amis/index.php'],
            'binomes/index.php' => ['binomes/index.php', 'binomages/index.php'],
            'binomages/index.php' => ['binomages/index.php', 'binomes/index.php'],
            'zones/index.php' => ['zones/index.php', 'salon/zones.php'],
        ];

        $candidates = $aliases[$cleanPath] ?? [$cleanPath];

        // 1. Essayer sur l'appareil cible (smartphone si mobile, sinon desktop)
        foreach ($candidates as $cand) {
            $path = ROOT_PATH . '/resources/views/' . $device . '/' . $cand;
            if (file_exists($path)) {
                return $path;
            }
        }

        // 2. Repli automatique sur desktop si smartphone n'a pas encore ce fichier
        if ($device !== 'desktop') {
            foreach ($candidates as $cand) {
                $path = ROOT_PATH . '/resources/views/desktop/' . $cand;
                if (file_exists($path)) {
                    return $path;
                }
            }
        }

        return ROOT_PATH . '/resources/views/desktop/' . $cleanPath;
    }
}
