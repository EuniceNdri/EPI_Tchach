<?php
/**
 * Variables supplied by SalonController::index() before this view is included.
 *
 * @var string|null $baseUrl
 * @var string|null $assetBase
 * @var array|null $zones
 * @var array|null $feedPosts
 * @var array|null $postAttachments
 * @var array|null $savedAttachments
 * @var array|null $activeTags
 * @var array|null $popularPosts
 * @var array|null $onlineUsers
 * @var string|null $flashSuccess
 * @var string|null $flashError
 */
$base = is_string($baseUrl ?? null) ? $baseUrl : '';
$asset = is_string($assetBase ?? null)
  ? $assetBase
  : ($base !== '' ? $base . '/public/assets' : '/public/assets');
$logoFile = $asset . '/images/logo.jpeg';
$feedView = isset($feedView) && in_array($feedView, ['latest', 'popular', 'saved', 'documents'], true)
  ? $feedView
  : 'latest';
$filterType = isset($_GET['type']) && in_array($_GET['type'], ['discussion', 'annonce', 'sondage'], true)
  ? $_GET['type']
  : null;
$categoryId = isset($categoryId) ? max(0, (int)$categoryId) : null;
$zones = is_array($zones ?? null) ? $zones : [];
$composerCategories = is_array($composerCategories ?? null) ? $composerCategories : [];
$selectedZone = is_array($selectedZone ?? null) ? $selectedZone : null;
$feedPosts = is_array($feedPosts ?? null) ? $feedPosts : [];
$pollOptions = is_array($pollOptions ?? null) ? $pollOptions : [];
$salonDocuments = is_array($salonDocuments ?? null) ? $salonDocuments : [];
$postAttachments = is_array($postAttachments ?? null) ? $postAttachments : [];
$savedAttachments = is_array($savedAttachments ?? null) ? $savedAttachments : [];
$activeTags = is_array($activeTags ?? null) ? $activeTags : [];
$popularPosts = is_array($popularPosts ?? null) ? $popularPosts : [];
$onlineUsers = is_array($onlineUsers ?? null) ? $onlineUsers : [];
$allZones = is_array($allZones ?? null) ? $allZones : [];
$unreadCount = max(0, (int)($unreadCount ?? 0));
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : '';
$flashError = is_string($flashError ?? null) ? $flashError : '';
if (!isset($_SESSION) || !is_array($_SESSION)) {
  $_SESSION = [];
}
$userId = (int)($_SESSION['user_id'] ?? 0);
$userRole = strtolower(trim((string)($_SESSION['user_role'] ?? 'etudiant')));
$storyGroups = is_array($storyGroups ?? null) ? $storyGroups : [];
$storyCsrfToken = is_string($storyCsrfToken ?? null) ? $storyCsrfToken : '';

// Nombre de messages non lus
$unreadMessagesCount = 0;
if ($userId > 0 && isset($pdo) && $pdo instanceof PDO) {
  try {
    $unreadMessagesCount = (new Social($pdo))->getUnreadMessageCount($userId);
  } catch (Throwable $t) {
    $unreadMessagesCount = 0;
  }
}

$roleLabels = [
  'etudiant' => 'Étudiant',
  'professeur' => 'Professeur',
  'moderateur' => 'Modérateur',
  'delegue_de_classe' => 'Délégué de classe',
  'delegue_general' => 'Délégué général',
  'administrateur' => 'Administrateur',
];

if (!function_exists('formatSalonDate')) {
  function formatSalonDate(string $date): string {
    try {
      $createdAt = new DateTimeImmutable($date);
      $seconds = max(0, time() - $createdAt->getTimestamp());
      if ($seconds < 60) return "À l'instant";
      if ($seconds < 3600) return 'Il y a ' . (int)floor($seconds / 60) . ' min';
      if ($seconds < 86400) return 'Il y a ' . (int)floor($seconds / 3600) . ' h';
      return 'Il y a ' . (int)floor($seconds / 86400) . ' j';
    } catch (Exception $exception) {
      return $date;
    }
  }
}

// Catégories pour le modal de création
$postCategories = [];
foreach ($composerCategories as $composerCategory) {
  $postCategories[] = [
    'id' => (int)$composerCategory['id'],
    'zone_id' => (int)$composerCategory['zone_id'],
    'zone_name' => (string)$composerCategory['zone_name'],
    'name' => (string)$composerCategory['nom'],
  ];
}
$defaultPostCategoryId = $categoryId !== null && $categoryId > 0
  ? $categoryId
  : (int)($postCategories[0]['id'] ?? 0);
$sessionAvatarUrl = !empty($_SESSION['user_avatar'])
  ? (string)$_SESSION['user_avatar']
  : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Salon Général Campus · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= $asset ?>/images/logo_epi.svg" />
  <link rel="apple-touch-icon" href="<?= $asset ?>/images/logo.jpeg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
  
  <link rel="stylesheet" href="<?= $asset ?>/css/desktop/community-shell.css" />
  <link rel="stylesheet" href="<?= $asset ?>/css/desktop/salon.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="<?= $asset ?>/css/desktop/stories.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="<?= $asset ?>/css/feedback.css" />
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body class="community-shell community-salon campus-app" data-base-url="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>">
  <?php include ROOT_PATH . '/resources/views/partials/theme-toggle.php'; ?>
  <?php include ROOT_PATH . '/resources/views/partials/feedback-toast.php'; ?>

  <!-- Signature Tricolore Campus -->
  <div class="tricolor-bar"></div>

  <!-- ==============================================================
   * 1. TOPBAR CAMPUS MODERNE
   * ============================================================== -->
  <header class="campus-topbar">
    <div class="campus-topbar-inner">
      
      <!-- Brand Logo Lockup -->
      <div class="campus-brand-group">
        <a href="<?= $base ?>/salon" class="campus-brand" aria-label="Accueil EPI Tchach">
          <img src="<?= htmlspecialchars($logoFile, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" class="campus-brand-logo" onerror="this.src='/public/assets/images/logo.jpeg'" />
          <span class="campus-brand-title">EPI <span class="campus-brand-accent">Tchach</span></span>
        </a>
        <span class="campus-badge">Campus</span>
      </div>

      <!-- Recherche Globale Campus + Raccourci Ctrl+K -->
      <div class="campus-search-wrapper">
        <div class="campus-search-box">
          <span class="material-symbols-outlined campus-search-icon">search</span>
          <input id="publicationSearch" type="search" class="campus-search-input" placeholder="Rechercher publications, espaces, camarades..." autocomplete="off">
          <div class="campus-search-pills">
            <span class="campus-search-pill">Publications</span>
            <span class="campus-search-pill">Zones</span>
            <span class="campus-search-pill">Étudiants</span>
            <kbd class="campus-search-kbd">Ctrl+K</kbd>
          </div>
          <button type="button" class="campus-search-clear" id="searchClearBtn" aria-label="Effacer la recherche" hidden>&times;</button>
        </div>
        
        <!-- Bouton Publier Principal -->
        <button type="button" class="campus-publish-btn" id="openCreatePostModal" data-open-create-post-modal aria-label="Publier un contenu">
          <span class="material-symbols-outlined">add_circle</span>
          <span>Publier</span>
        </button>
      </div>

      <!-- Actions Droite : Notifications, Messages, Profil -->
      <div class="campus-topbar-actions">
        
        <!-- Bouton Notifications -->
        <a href="<?= $base ?>/notifications" class="campus-icon-btn" title="Notifications" aria-label="Notifications">
          <span class="material-symbols-outlined">notifications</span>
          <?php if ($unreadCount > 0): ?>
            <span class="campus-badge-counter"><?= $unreadCount > 99 ? '99+' : (int)$unreadCount ?></span>
          <?php endif; ?>
        </a>

        <!-- Bouton Messagerie -->
        <a href="<?= $base ?>/messages" class="campus-icon-btn" title="Messagerie instantanée" aria-label="Messagerie">
          <span class="material-symbols-outlined">forum</span>
          <?php if ($unreadMessagesCount > 0): ?>
            <span class="campus-badge-counter primary"><?= $unreadMessagesCount > 99 ? '99+' : (int)$unreadMessagesCount ?></span>
          <?php endif; ?>
        </a>

        <div class="campus-divider-v"></div>

        <!-- Menu Profil Utilisateur -->
        <?php if (!empty($_SESSION['user_id'])): ?>
          <div class="campus-user-menu-wrapper">
            <button type="button" class="campus-user-trigger" id="userMenuToggle" aria-label="Menu profil">
              <?= renderAvatar($_SESSION['user_prenom'] ?? '', $_SESSION['user_nom'] ?? '', $sessionAvatarUrl, 38, true) ?>
              <div class="campus-user-meta">
                <span class="campus-user-name"><?= htmlspecialchars($_SESSION['user_prenom'] ?? '') ?></span>
                <span class="campus-user-status"><span class="campus-dot-sm"></span> En ligne</span>
              </div>
              <span class="material-symbols-outlined campus-chevron">expand_more</span>
            </button>
            <div class="campus-user-dropdown" id="userMenuDropdown" hidden>
              <div class="campus-dropdown-head">
                <strong><?= htmlspecialchars(($_SESSION['user_prenom'] ?? '') . ' ' . ($_SESSION['user_nom'] ?? '')) ?></strong>
                <small><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></small>
              </div>
              <a href="<?= $base ?>/profil" class="campus-dropdown-link">
                <span class="material-symbols-outlined">person</span> Mon profil
              </a>
              <a href="<?= $base ?>/amis" class="campus-dropdown-link">
                <span class="material-symbols-outlined">group</span> Mes amis & relations
              </a>
              <a href="<?= $base ?>/salon?view=saved" class="campus-dropdown-link">
                <span class="material-symbols-outlined">bookmark</span> Mes éléments sauvegardés
              </a>
              <?php if ($userRole === 'administrateur'): ?>
                <a href="<?= $base ?>/admin" class="campus-dropdown-link campus-admin-link">
                  <span class="material-symbols-outlined">admin_panel_settings</span> Panneau Admin
                </a>
              <?php endif; ?>
              <div class="campus-dropdown-hr"></div>
              <a href="<?= $base ?>/logout" class="campus-dropdown-link campus-logout-link">
                <span class="material-symbols-outlined">logout</span> Déconnexion
              </a>
            </div>
          </div>
        <?php else: ?>
          <a href="<?= $base ?>/login" class="campus-publish-btn">Connexion</a>
        <?php endif; ?>

      </div>
    </div>
  </header>

  <!-- ==============================================================
   * 2. SIDEBAR GAUCHE UNIFIÉE (Navigation Campus - Style Image 2)
   * ============================================================== -->
  <div class="campus-layout">
  <?php 
    $activeNav = 'salon';
    include ROOT_PATH . '/resources/views/desktop/partials/desktop-sidebar.php'; 
  ?>

  <!-- ==============================================================
   * 3. CONTENU PRINCIPAL (LAYOUT 3 COLONNES DESKTOP)
   * ============================================================== -->
  <div class="campus-main-wrapper">
    <main class="campus-content-stage">
      
      <!-- Messages Flash -->
      <?php if ($flashSuccess): ?>
        <div class="campus-alert success" role="status">
          <span class="material-symbols-outlined">check_circle</span>
          <span><?= htmlspecialchars($flashSuccess) ?></span>
        </div>
      <?php endif; ?>
      <?php if ($flashError): ?>
        <div class="campus-alert error" role="alert">
          <span class="material-symbols-outlined">error</span>
          <span><?= htmlspecialchars($flashError) ?></span>
        </div>
      <?php endif; ?>

      <!-- Invitations de zone en attente -->
      <?php if (!empty($userPendingInvitations)): ?>
        <div class="campus-zone-invitations-banner" style="margin-bottom:1.25rem;">
          <?php foreach ($userPendingInvitations as $invitation): ?>
            <div style="background:linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%); border:1.5px solid #86efac; border-radius:14px; padding:1rem 1.25rem; margin-bottom:0.75rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; box-shadow:0 4px 12px rgba(16, 185, 129, 0.08);">
              <div style="display:flex; align-items:center; gap:0.85rem;">
                <div style="width:42px; height:42px; border-radius:10px; background:#10b981; color:#ffffff; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                  <span class="material-symbols-outlined" style="font-size:24px;">mail</span>
                </div>
                <div>
                  <div style="font-weight:700; color:#065f46; font-size:0.95rem;">
                    Invitation à rejoindre « <?= htmlspecialchars($invitation['zone_nom']) ?> »
                  </div>
                  <div style="font-size:0.82rem; color:#047857; margin-top:2px;">
                    <strong><?= htmlspecialchars(trim($invitation['inviteur_prenom'] . ' ' . $invitation['inviteur_nom'])) ?></strong> vous a invité à intégrer cette zone <?= ($invitation['visibilite'] ?? 'prive') === 'prive' ? 'privée 🔒' : 'publique 🌍' ?>.
                  </div>
                </div>
              </div>
              <div style="display:flex; align-items:center; gap:0.5rem;">
                <form method="post" action="<?= $base ?>/zone/invitation/respond" style="margin:0;">
                  <input type="hidden" name="invitation_id" value="<?= (int)$invitation['id'] ?>">
                  <input type="hidden" name="zone_id" value="<?= (int)$invitation['zone_id'] ?>">
                  <input type="hidden" name="decision" value="acceptee">
                  <button type="submit" style="background:#059669; color:#ffffff; border:none; padding:0.5rem 1rem; border-radius:8px; font-weight:700; font-size:0.85rem; cursor:pointer; display:inline-flex; align-items:center; gap:4px; box-shadow:0 2px 6px rgba(5, 150, 105, 0.3);">
                    <span class="material-symbols-outlined" style="font-size:18px;">check</span>
                    <span>Accepter</span>
                  </button>
                </form>
                <form method="post" action="<?= $base ?>/zone/invitation/respond" style="margin:0;">
                  <input type="hidden" name="invitation_id" value="<?= (int)$invitation['id'] ?>">
                  <input type="hidden" name="zone_id" value="<?= (int)$invitation['zone_id'] ?>">
                  <input type="hidden" name="decision" value="refusee">
                  <button type="submit" style="background:#ffffff; color:#dc2626; border:1px solid #fca5a5; padding:0.5rem 0.85rem; border-radius:8px; font-weight:600; font-size:0.85rem; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                    <span class="material-symbols-outlined" style="font-size:18px;">close</span>
                    <span>Décliner</span>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Bannière En-tête avec métriques en direct -->
      <div class="campus-banner-card">
        <div class="campus-banner-glow"></div>
        <div class="campus-banner-left">
          <div class="campus-banner-icon">
            <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">
              <?= $selectedZone !== null && ($selectedZone['visibilite'] ?? 'public') === 'prive' ? 'lock' : 'forum' ?>
            </span>
          </div>
          <div>
            <div class="campus-banner-title-row" style="display:flex; align-items:center; flex-wrap:wrap; gap:0.5rem;">
              <h1><?= $selectedZone !== null ? htmlspecialchars($selectedZone['nom']) : 'Salon Général Campus' ?></h1>
              <?php if ($selectedZone !== null): ?>
                <?php if (($selectedZone['visibilite'] ?? 'public') === 'prive'): ?>
                  <span class="campus-badge-live" style="background:rgba(239, 68, 68, 0.15); color:#ef4444; border:1px solid rgba(239, 68, 68, 0.25);">🔒 Privée</span>
                <?php else: ?>
                  <span class="campus-badge-live" style="background:rgba(0, 104, 95, 0.12); color:#00685f; border:1px solid rgba(0, 104, 95, 0.2);">🌍 Publique</span>
                <?php endif; ?>

                <?php if ($isZoneMember): ?>
                  <span style="display:inline-flex; align-items:center; gap:3px; padding:3px 8px; border-radius:999px; font-size:0.75rem; font-weight:700; background:rgba(16, 185, 129, 0.12); color:#059669;">
                    <span class="material-symbols-outlined" style="font-size:14px;">check_circle</span>
                    <?= $zoneUserRole === 'admin_zone' ? '👑 Admin de la zone' : 'Membre' ?>
                  </span>
                <?php endif; ?>
              <?php else: ?>
                <span class="campus-badge-live">En direct</span>
              <?php endif; ?>
            </div>
            <p class="campus-banner-desc">
              <?= $selectedZone !== null
                ? htmlspecialchars((string)($selectedZone['description'] ?? 'Espace d’échange officiel et d’entraide académique pour cette zone.'))
                : 'L’agora universitaire : discussions ouvertes, cours partagés, entraide et annonces officielles.' ?>
            </p>

            <?php if ($selectedZone !== null): ?>
              <div class="campus-zone-actions-bar" style="margin-top:0.75rem; display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                <?php if ($isZoneMember): ?>
                  <?php if ($canManageSelectedZone): ?>
                    <a href="<?= htmlspecialchars(url('zones/manage?zone_id=' . (int)$selectedZone['id']), ENT_QUOTES, 'UTF-8') ?>" class="campus-btn-outline" style="background:rgba(0, 104, 95, 0.08); border:1px solid #00685f; color:#00685f; font-size:0.8rem; font-weight:700; padding:5px 12px; border-radius:8px; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                      <span class="material-symbols-outlined" style="font-size:16px;">settings</span>
                      <span>Gérer cette zone</span>
                    </a>
                  <?php endif; ?>
                  <button type="button" class="campus-btn-outline" data-open-invite-zone-modal data-zone-id="<?= (int)$selectedZone['id'] ?>" data-zone-name="<?= htmlspecialchars($selectedZone['nom'], ENT_QUOTES, 'UTF-8') ?>" style="background:rgba(0, 104, 95, 0.08); border:1px solid #00685f; color:#00685f; font-size:0.8rem; font-weight:700; padding:5px 12px; border-radius:8px; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                    <span class="material-symbols-outlined" style="font-size:16px;">person_add</span>
                    <span>Inviter des membres</span>
                  </button>
                  <?php if ($zoneInviteUrl !== ''): ?>
                    <button type="button" class="campus-btn-outline" data-copy-zone-link="<?= htmlspecialchars($zoneInviteUrl, ENT_QUOTES, 'UTF-8') ?>" style="background:#fff; border:1px solid #cbd5e1; color:#475569; font-size:0.8rem; font-weight:700; padding:5px 12px; border-radius:8px; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                      <span class="material-symbols-outlined" style="font-size:16px;">link</span>
                      <span>Copier le lien</span>
                    </button>
                    <span data-zone-link-copy-status role="status" style="font-size:0.75rem;color:#00685f;"></span>
                  <?php endif; ?>
                  
                  <?php if (($selectedZone['type_zone'] ?? '') !== 'filiere'): ?>
                    <form method="post" action="<?= $base ?>/zone/leave" onsubmit="return confirm('Êtes-vous sûr de vouloir quitter cette zone ?');" style="margin:0; display:inline;">
                      <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
                      <button type="submit" style="background:transparent; border:1px solid #cbd5e1; color:#64748b; font-size:0.8rem; font-weight:600; padding:5px 10px; border-radius:8px; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                        <span class="material-symbols-outlined" style="font-size:15px;">logout</span>
                        <span>Quitter la zone</span>
                      </button>
                    </form>
                  <?php endif; ?>

                <?php else: ?>
                  <?php if (($selectedZone['visibilite'] ?? 'public') === 'public'): ?>
                    <form method="post" action="<?= $base ?>/zone/join" style="margin:0; display:inline;">
                      <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" style="background:#00685f; color:#ffffff; border:none; font-size:0.85rem; font-weight:700; padding:6px 14px; border-radius:8px; cursor:pointer; display:inline-flex; align-items:center; gap:5px; box-shadow:0 3px 10px rgba(0, 104, 95, 0.25);">
                        <span class="material-symbols-outlined" style="font-size:18px;">group_add</span>
                        <span>Rejoindre la zone</span>
                      </button>
                    </form>
                  <?php else: ?>
                    <?php if (($zoneJoinRequestStatus ?? null) === 'en_attente'): ?>
                      <span style="font-size:0.82rem; color:#a15c08; font-weight:700;">Demande envoyée · En attente de validation</span>
                    <?php else: ?>
                      <form method="post" action="<?= $base ?>/zone/join" style="margin:0; display:inline;">
                        <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" style="background:#00685f; color:#ffffff; border:none; font-size:0.85rem; font-weight:700; padding:6px 14px; border-radius:8px; cursor:pointer; display:inline-flex; align-items:center; gap:5px;">
                          <span class="material-symbols-outlined" style="font-size:18px;">lock_open</span>
                          <span>Demander à rejoindre</span>
                        </button>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <div class="campus-banner-metrics">
          <div class="campus-avatar-stack">
            <?php
            $displayOnline = array_slice($onlineUsers, 0, 4);
            foreach ($displayOnline as $oUser):
              $init = strtoupper(mb_substr($oUser['prenom'] ?? 'E', 0, 1) . mb_substr($oUser['nom'] ?? 'P', 0, 1));
            ?>
              <div class="campus-stack-avatar" title="<?= htmlspecialchars(trim(($oUser['prenom'] ?? '') . ' ' . ($oUser['nom'] ?? ''))) ?>"><?= htmlspecialchars($init) ?></div>
            <?php endforeach; ?>
          </div>
          <span class="campus-online-text">
            <strong><?= count($onlineUsers) ?> étudiants</strong> connectés
          </span>
        </div>
      </div>

      <!-- Grille des 3 Colonnes -->
      <div class="campus-3col-grid">
        
        <!-- ============================================================
         * COLONNE GAUCHE (Filtres du flux, Sujets brûlants, Agenda)
         * ============================================================ -->
        <aside class="campus-col-left">
          
          <!-- Carte 1 : Filtres rapides -->
          <div class="campus-widget-card">
            <div class="campus-widget-header">
              <span class="campus-widget-label">Filtres du flux</span>
            </div>
            <nav class="campus-filter-nav">
              <?php
                $filterZoneParam = $selectedZone !== null ? '&zone=' . (int)$selectedZone['id'] : '';
                $latestUrl = $base . '/salon?view=latest' . $filterZoneParam;
                $popularUrl = $base . '/salon?view=popular' . $filterZoneParam;
                $annonceUrl = $base . '/salon?type=annonce' . $filterZoneParam;
                $sondageUrl = $base . '/salon?type=sondage' . $filterZoneParam;
                $documentsUrl = $base . '/salon?view=documents' . $filterZoneParam;
              ?>
              <a href="<?= $latestUrl ?>" class="campus-filter-item <?= $feedView === 'latest' && !$filterType ? 'is-active' : '' ?>">
                <div class="campus-filter-title">
                  <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">auto_awesome</span>
                  <span>Pour toi</span>
                </div>
                <span class="campus-filter-tag">IA</span>
              </a>
              <a href="<?= $popularUrl ?>" class="campus-filter-item <?= $feedView === 'popular' && !$filterType ? 'is-active' : '' ?>">
                <div class="campus-filter-title">
                  <span class="material-symbols-outlined">local_fire_department</span>
                  <span>Populaires</span>
                </div>
                <span class="campus-filter-sub">24h</span>
              </a>
              <a href="<?= $annonceUrl ?>" class="campus-filter-item <?= $filterType === 'annonce' ? 'is-active' : '' ?>">
                <div class="campus-filter-title">
                  <span class="material-symbols-outlined icon-amber">campaign</span>
                  <span>Annonces officielles</span>
                </div>
                <span class="campus-dot-indicator amber"></span>
              </a>
              <a href="<?= $sondageUrl ?>" class="campus-filter-item <?= $filterType === 'sondage' ? 'is-active' : '' ?>">
                <div class="campus-filter-title">
                  <span class="material-symbols-outlined icon-tertiary">how_to_vote</span>
                  <span>Sondages actifs</span>
                </div>
                <span class="campus-filter-badge">Actif</span>
              </a>
              <a href="<?= $documentsUrl ?>" class="campus-filter-item <?= $feedView === 'documents' ? 'is-active' : '' ?>">
                <div class="campus-filter-title">
                  <span class="material-symbols-outlined">picture_as_pdf</span>
                  <span>Documents & Cours</span>
                </div>
              </a>
            </nav>
          </div>

          <!-- Carte 2 : Sujets pertinents (Hashtags) -->
          <div class="campus-widget-card">
            <div class="campus-widget-header-row">
              <span class="campus-widget-label">Sujets pertinents</span>
              <span class="material-symbols-outlined icon-amber">trending_up</span>
            </div>
            <div class="campus-tags-list">
              <?php if (!empty($activeTags)): ?>
                <?php foreach (array_slice($activeTags, 0, 6) as $tag): ?>
                  <a href="<?= $base ?>/salon?tag=<?= (int)$tag['id'] ?><?= $filterZoneParam ?>" class="campus-tag-item <?= !empty($selectedTag) && (int)$selectedTag['id'] === (int)$tag['id'] ? 'is-active' : '' ?>">
                    <div class="campus-tag-top">
                      <span class="campus-tag-name">#<?= htmlspecialchars($tag['nom']) ?></span>
                      <span class="campus-tag-count"><?= max(1, (int)($tag['publications_count'] ?? 0)) ?> posts</span>
                    </div>
                    <span class="campus-tag-desc">Discussions & partages actifs</span>
                  </a>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="campus-tag-empty">
                  <span class="material-symbols-outlined">tag</span>
                  <p>Aucun sujet pertinent pour le moment</p>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Carte 3 : Agenda de la semaine -->
          <!-- TODO: rendre dynamique quand la table événements sera créée -->
          <div class="campus-widget-card">
            <div class="campus-widget-header-row">
              <span class="campus-widget-label">Événements de la semaine</span>
              <span class="material-symbols-outlined">calendar_month</span>
            </div>
            <div class="campus-agenda-list">
              <div class="campus-agenda-item is-highlight">
                <div class="campus-date-badge primary">
                  <span class="campus-date-day">JEU</span>
                  <span class="campus-date-num">24</span>
                </div>
                <div class="campus-agenda-info">
                  <strong>Hackathon Campus IA</strong>
                  <span>18h30 • Amphi Turing</span>
                </div>
              </div>
              <div class="campus-agenda-item">
                <div class="campus-date-badge amber">
                  <span class="campus-date-day">VEN</span>
                  <span class="campus-date-num">25</span>
                </div>
                <div class="campus-agenda-info">
                  <strong>Soirée BDE Intégration</strong>
                  <span>21h00 • Foyer des élèves</span>
                </div>
              </div>
            </div>
          </div>

        </aside>

        <!-- ============================================================
         * COLONNE CENTRALE (Compositeur interactif & Flux de publications)
         * ============================================================ -->
        <section class="campus-col-center">

        <?php if ($selectedZone !== null && !$isZoneMember && ($selectedZone['visibilite'] ?? 'public') === 'prive'): ?>
          <!-- Zone Privée Verrouillée pour les non-membres -->
          <div class="campus-empty-card" style="padding:3.5rem 2rem; text-align:center; background:#ffffff; border-radius:18px; border:1px solid #e2e8f0; margin-top:0.5rem; box-shadow:0 4px 16px rgba(0,0,0,0.04);">
            <div style="width:64px; height:64px; border-radius:50%; background:rgba(239, 68, 68, 0.1); color:#ef4444; display:flex; align-items:center; justify-content:center; margin:0 auto 1.25rem;">
              <span class="material-symbols-outlined" style="font-size:36px;">lock</span>
            </div>
            <h2 style="font-size:1.35rem; font-weight:800; color:#0f172a; margin-bottom:0.5rem;">Cette zone est privée</h2>
            <p style="color:#64748b; max-width:440px; margin:0 auto 1.5rem; line-height:1.5;">
              Envoyez une demande d’accès. Un administrateur de la zone devra l’approuver avant que vous puissiez voir les publications et discussions.
            </p>
            <?php if (($zoneJoinRequestStatus ?? null) === 'en_attente'): ?>
              <p role="status" style="color:#a15c08;font-weight:700;">Votre demande est en attente de validation.</p>
            <?php else: ?>
              <form method="post" action="<?= $base ?>/zone/join" style="margin:0 0 1.25rem;">
                <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="campus-btn-primary" style="display:inline-flex;align-items:center;gap:6px;padding:.65rem 1.25rem;border:0;border-radius:10px;background:#00685f;color:#fff;font-weight:700;cursor:pointer;">
                  Demander à rejoindre
                </button>
              </form>
            <?php endif; ?>
            <a href="<?= $base ?>/salon" class="campus-btn-primary" style="display:inline-flex; align-items:center; gap:6px; text-decoration:none; padding:0.65rem 1.25rem; border-radius:10px; background:#00685f; color:#ffffff; font-weight:700;">
              <span class="material-symbols-outlined">arrow_back</span>
              <span>Retour au Salon Général</span>
            </a>
          </div>
        <?php else: ?>

          <?php if ($selectedZone !== null && !$isZoneMember): ?>
            <!-- Invitation à rejoindre la zone publique pour publier -->
            <div style="background:var(--admin-card, #ffffff); border:1.5px dashed #cbd5e1; border-radius:14px; padding:1.25rem 1.5rem; margin-bottom:1.5rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; box-shadow:0 2px 8px rgba(0,0,0,0.03);">
              <div style="display:flex; align-items:center; gap:0.75rem;">
                <span class="material-symbols-outlined" style="font-size:26px; color:#00685f;">group_add</span>
                <div>
                  <strong style="color:#0f172a; font-size:0.95rem; display:block;">Vous visitez cette zone publique</strong>
                  <span style="font-size:0.83rem; color:#64748b;">Rejoignez la zone pour publier des messages, lancer des sondages et échanger avec la communauté.</span>
                </div>
              </div>
              <form method="post" action="<?= $base ?>/zone/join" style="margin:0;">
                <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" style="background:#00685f; color:#ffffff; border:none; font-size:0.88rem; font-weight:700; padding:0.6rem 1.25rem; border-radius:10px; cursor:pointer; display:inline-flex; align-items:center; gap:4px; box-shadow:0 3px 10px rgba(0, 104, 95, 0.25);">
                  <span class="material-symbols-outlined" style="font-size:18px;">add</span>
                  <span>Rejoindre la zone</span>
                </button>
              </form>
            </div>
          <?php else: ?>
            <!-- Stories du campus intégrées au flux central -->
            <section class="story-rail" aria-label="Stories du campus" data-story-csrf="<?= htmlspecialchars($storyCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
              <div class="story-rail-top-bar">
                <div class="story-rail-heading">
                  <div>
                    <h2>Stories du campus</h2>
                    <p>Photos et statuts éphémères visibles 24 h</p>
                  </div>
                  <button type="button" class="story-create-button" id="openStoryComposer">
                    <span class="material-symbols-outlined">add_circle</span>
                    <span>Créer une story</span>
                  </button>
                </div>

                <!-- Filtres décoratifs pour trier et reconnaître les statuts -->
                <div class="story-rail-filters" id="storyRailFilters" role="tablist" aria-label="Filtrer les stories">
                  <button type="button" class="story-rail-filter-btn is-active" data-rail-filter="all">
                    <span class="material-symbols-outlined">apps</span>
                    <span>Tous (<?= count($storyGroups) ?>)</span>
                  </button>
                  <button type="button" class="story-rail-filter-btn" data-rail-filter="amis">
                    <span class="material-symbols-outlined">diversity_3</span>
                    <span>👥 Amis</span>
                  </button>
                  <button type="button" class="story-rail-filter-btn" data-rail-filter="zones">
                    <span class="material-symbols-outlined">explore</span>
                    <span>🌐 Campus / Zones</span>
                  </button>
                  <button type="button" class="story-rail-filter-btn" data-rail-filter="unseen">
                    <span class="material-symbols-outlined">mark_chat_unread</span>
                    <span>⚡ Non vues</span>
                  </button>
                </div>
              </div>

              <div class="story-bubbles">
                <?php foreach ($storyGroups as $group):
                  $groupJson = json_encode($group, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                  $initials = strtoupper(mb_substr((string)($group['name'] ?? 'E'), 0, 1));
                  $avatarPath = !empty($group['avatar_url']) ? url('public/' . ltrim((string)$group['avatar_url'], '/')) : '';
                  $stories = is_array($group['stories'] ?? null) ? $group['stories'] : [];
                  $storyCount = count($stories);
                  $isOwner = !empty($group['is_owner']);
                  $isFriend = !empty($group['is_friend']);
                  $hasAmisStory = false;
                  foreach ($stories as $s) {
                    if (isset($s['visibility']) && $s['visibility'] === 'amis') {
                      $hasAmisStory = true;
                      break;
                    }
                  }
                  $filterType = $isOwner ? 'owner' : ($isFriend || $hasAmisStory ? 'amis' : 'zones');
                  $hasUnseen = !empty($group['has_unseen']);
                ?>
                  <button type="button" class="story-bubble<?= $isOwner ? ' is-owner' : '' ?>" 
                    data-story-group="<?= htmlspecialchars((string)$groupJson, ENT_QUOTES, 'UTF-8') ?>"
                    data-story-type="<?= $filterType ?>"
                    data-story-unseen="<?= $hasUnseen ? '1' : '0' ?>">
                    <span class="story-avatar-wrap">
                      <span class="story-avatar <?= $isOwner ? 'is-owner-avatar' : ($isFriend || $hasAmisStory ? 'is-friend-avatar' : 'is-zone-avatar') ?><?= !$hasUnseen && !$isOwner ? ' is-viewed' : '' ?>">
                        <?php if ($avatarPath !== ''): ?>
                          <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>" alt="" />
                        <?php else: ?>
                          <span><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                      </span>
                      <?php if ($storyCount > 1): ?>
                        <span class="story-count-badge" title="<?= $storyCount ?> stories"><?= $storyCount ?></span>
                      <?php endif; ?>
                      <span class="story-origin-badge <?= $isOwner ? 'owner' : ($isFriend || $hasAmisStory ? 'friend' : 'zone') ?>">
                        <?= $isOwner ? '⭐' : ($isFriend || $hasAmisStory ? '👥' : '🌐') ?>
                      </span>
                    </span>
                    <span class="story-bubble-name"><?= $isOwner ? 'Votre story' : htmlspecialchars((string)$group['name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="story-source-badge <?= $isOwner ? 'owner' : ($isFriend || $hasAmisStory ? 'friend' : 'public') ?>">
                      <?= $isOwner ? 'Vous' : (!empty($group['filiere']) ? htmlspecialchars((string)$group['filiere']) : ($isFriend || $hasAmisStory ? 'Ami' : 'Campus')) ?>
                    </span>
                  </button>
                <?php endforeach; ?>
                <?php if (!$storyGroups): ?>
                  <p class="story-empty">Aucune story pour le moment. Partagez la première !</p>
                <?php endif; ?>
              </div>
            </section>

            <!-- 1. Compositeur In-Feed Interactif (3 types de posts) -->
            <div class="campus-composer-box">
              <div class="campus-composer-type-tabs">
                <button type="button" class="campus-tab-type is-active" data-select-type="discussion">
                  <span class="material-symbols-outlined">chat_bubble</span>
                  <span>Discussion</span>
                </button>
                <button type="button" class="campus-tab-type" data-select-type="annonce">
                  <span class="material-symbols-outlined icon-amber">campaign</span>
                  <span>Annonce</span>
                </button>
                <button type="button" class="campus-tab-type" data-select-type="sondage">
                  <span class="material-symbols-outlined icon-tertiary">ballot</span>
                  <span>Sondage</span>
                </button>
              </div>

              <div class="campus-composer-input-row">
                <div class="campus-composer-avatar">
                  <?= renderAvatar($_SESSION['user_prenom'] ?? '', $_SESSION['user_nom'] ?? '', $sessionAvatarUrl, 40, false) ?>
                </div>
                <button type="button" class="campus-composer-trigger-btn" id="triggerComposerClick">
                  Partagez une question, un cours ou lancez un sondage avec vos camarades...
                </button>
              </div>

              <div class="campus-composer-actions-bar">
                <div class="campus-composer-tools">
                  <button type="button" class="campus-tool-btn" id="quickAddMedia" title="Ajouter une image ou média">
                    <span class="material-symbols-outlined">image</span>
                    <span>Image</span>
                  </button>
                  <button type="button" class="campus-tool-btn" id="quickAddFile" title="Joindre un PDF de cours">
                    <span class="material-symbols-outlined">picture_as_pdf</span>
                    <span>Document PDF</span>
                  </button>
                  <button type="button" class="campus-tool-btn" id="quickAddPoll" title="Créer un sondage interactif">
                    <span class="material-symbols-outlined">poll</span>
                    <span>Sondage</span>
                  </button>
                </div>
                <button type="button" class="campus-composer-submit-btn" onclick="document.getElementById('openCreatePostModal').click();">
                  <span>Publier</span>
                  <span class="material-symbols-outlined">send</span>
                </button>
              </div>
            </div>
          <?php endif; ?>

          <!-- Conteneur des Résultats de Recherche en Direct -->
          <div id="searchResults" class="posts" hidden aria-live="polite"></div>

          <!-- 2. Flux de Publications & Documents -->
          <div class="posts" id="publicationList">
            
            <!-- Vue Documents partagés -->
            <?php if ($feedView === 'documents'): ?>
              <div class="campus-section-heading">
                <h2>Bibliothèque des cours & documents partagés</h2>
              </div>
              <?php if (!$salonDocuments): ?>
                <div class="campus-empty-card">
                  <span class="material-symbols-outlined campus-empty-icon">folder_off</span>
                  <h3>Aucun document partagé pour le moment</h3>
                  <p>Les fichiers PDF et ressources partagés dans les publications apparaîtront ici.</p>
                </div>
              <?php else: ?>
                <div class="campus-docs-grid">
                  <?php foreach ($salonDocuments as $doc): ?>
                    <article class="campus-doc-card">
                      <div class="campus-doc-icon-wrap">
                        <span class="material-symbols-outlined">picture_as_pdf</span>
                      </div>
                      <div class="campus-doc-meta">
                        <strong><?= htmlspecialchars($doc['nom_fichier']) ?></strong>
                        <span><?= htmlspecialchars($doc['category_name']) ?> • Partagé par <?= htmlspecialchars(trim($doc['prenom'] . ' ' . $doc['nom'])) ?></span>
                      </div>
                      <div class="campus-doc-actions">
                        <a href="<?= $base ?>/attachment/view/<?= (int)$doc['id'] ?>" target="_blank" rel="noopener" class="campus-btn-outline">Ouvrir</a>
                        <a href="<?= $base ?>/attachment/download/<?= (int)$doc['id'] ?>" class="campus-btn-primary">Télécharger</a>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>

            <!-- Bannière de filtre actif par sujet / tag -->
            <?php if (!empty($selectedTag)): ?>
              <div class="campus-active-filter-banner" style="background:rgba(0, 104, 95, 0.08); border:1px solid rgba(0, 104, 95, 0.25); border-radius:12px; padding:0.75rem 1rem; margin-bottom:1.25rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
                <div style="display:flex; align-items:center; gap:8px;">
                  <span class="material-symbols-outlined" style="color:#00685f; font-size:20px;">tag</span>
                  <span style="font-weight:700; color:#00685f; font-size:0.925rem;">Filtré par sujet : #<?= htmlspecialchars($selectedTag['nom']) ?></span>
                </div>
                <a href="<?= $base ?>/salon<?= $selectedZone !== null ? '?zone=' . (int)$selectedZone['id'] : '' ?>" style="color:#ef4444; font-size:0.85rem; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px; padding:4px 10px; border-radius:6px; background:rgba(239, 68, 68, 0.08);">
                  <span class="material-symbols-outlined" style="font-size:16px;">close</span>
                  <span>Effacer le filtre</span>
                </a>
              </div>
            <?php endif; ?>

            <!-- Message si aucune publication -->
            <?php if ($feedView !== 'documents' && empty($feedPosts) && empty($savedAttachments)): ?>
              <div class="campus-empty-card">
                <span class="material-symbols-outlined campus-empty-icon">forum</span>
                <h3><?= $feedView === 'saved' ? 'Aucun élément sauvegardé' : 'Aucune publication trouvée' ?></h3>
                <p><?= $feedView === 'saved' ? 'Sauvegardez des cours ou discussions pour les retrouver rapidement.' : 'Soyez le premier à poser une question ou partager un document sur le campus.' ?></p>
                <button type="button" class="campus-publish-btn" onclick="document.getElementById('openCreatePostModal').click();">
                  <span class="material-symbols-outlined">add</span>
                  <span>Créer une publication</span>
                </button>
              </div>
            <?php endif; ?>

            <!-- Liste des Publications -->
            <?php foreach ($feedPosts as $post):
              $postId = (int)$post['id'];
              $authorName = trim($post['prenom'] . ' ' . $post['nom']);
              $authorRole = $roleLabels[$post['author_role']] ?? ucfirst($post['author_role']);
              $isSaved = !empty($post['saved_id']);
              $postType = $post['type_publication'] ?? 'discussion';
              $content = (string)$post['contenu'];
              
              // Détection d'un extrait de code (``` ... ```)
              $hasCodeBlock = preg_match('/```([a-zA-Z0-9]*)\n?(.*?)```/s', $content, $codeMatches);
              $codeLang = $hasCodeBlock ? ($codeMatches[1] ?: 'code') : '';
              $codeText = $hasCodeBlock ? trim($codeMatches[2]) : '';
              $cleanContent = $hasCodeBlock ? preg_replace('/```([a-zA-Z0-9]*)\n?(.*?)```/s', '', $content) : $content;
            ?>
              <article class="campus-post-card <?= ($post['statut'] === 'epingle' || !empty($post['est_epingle'])) ? 'is-pinned-card' : '' ?>" id="publication-<?= $postId ?>" data-publication-card="<?= $postId ?>" data-live-publication-id="<?= $postId ?>" data-post-type="<?= htmlspecialchars($postType) ?>" data-publication-id="<?= $postId ?>">
                
                <!-- En-tête de la publication -->
                <div class="campus-post-header">
                  <div class="campus-post-author-row">
                    <?= renderAvatar($post['prenom'] ?? '', $post['nom'] ?? '', $post['avatar_url'] ?? null, 44, true) ?>
                    <div class="campus-author-meta">
                      <div class="campus-author-name-line">
                        <strong class="campus-author-name"><?= htmlspecialchars($authorName) ?></strong>
                        <?= renderUserBadges(getUserBadges($post), 2) ?>
                        <?php if ($post['statut'] === 'epingle' || !empty($post['est_epingle'])): ?>
                          <span class="campus-status-pill pinned">📌 Épinglée</span>
                        <?php endif; ?>
                        <?php if ($post['statut'] === 'resolu'): ?>
                          <span class="campus-status-pill solved">✓ Résolue</span>
                        <?php endif; ?>
                      </div>
                      <div class="campus-post-subline">
                        <span><?= htmlspecialchars(formatSalonDate($post['date_creation'])) ?></span>
                        <span>•</span>
                        <span class="campus-category-link"># <?= htmlspecialchars($post['category_name'] ?? $post['zone_name'] ?? 'Général') ?></span>
                      </div>
                    </div>
                  </div>

                  <!-- Badge de type & Bouton Signaler Haut de Carte -->
                  <div class="campus-post-header-actions" style="display:flex; align-items:center; gap:0.6rem;">
                    <?php if ($postType === 'annonce'): ?>
                      <span class="campus-type-pill announcement">
                        <span class="material-symbols-outlined" style="font-size:14px; vertical-align:middle; margin-right:3px;">campaign</span>
                        Annonce
                      </span>
                    <?php elseif ($postType === 'sondage' || $postType === 'question'): ?>
                      <span class="campus-type-pill poll">
                        <span class="material-symbols-outlined" style="font-size:14px; vertical-align:middle; margin-right:3px;">ballot</span>
                        Sondage
                      </span>
                    <?php else: ?>
                      <span class="campus-type-pill validated">
                        <span class="material-symbols-outlined" style="font-size:14px; vertical-align:middle; margin-right:3px;">forum</span>
                        Entraide
                      </span>
                    <?php endif; ?>

                    <!-- Bouton Signaler dans l'en-tête (Drapeau toujours visible avec libellé clair) -->
                    <button type="button" class="campus-header-report-btn btn-report-trigger" 
                      data-report-type="publication" 
                      data-report-id="<?= $postId ?>" 
                      data-report-zone="<?= (int)($post['zone_id'] ?? $currentZone['id'] ?? 0) ?>" 
                      data-report-title="<?= htmlspecialchars($post['titre'], ENT_QUOTES, 'UTF-8') ?>"
                      title="Signaler cette publication" aria-label="Signaler cette publication" style="color:#ef4444; display:inline-flex; align-items:center; gap:4px; font-size:0.75rem; font-weight:600; padding:4px 8px; border-radius:6px; background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.2); cursor:pointer;">
                      <span class="material-symbols-outlined" style="font-size:15px; color:#ef4444;">flag</span>
                      <span style="color:#ef4444;">Signaler</span>
                    </button>
                  </div>
                </div>

                <!-- Corps du message -->
                <div class="campus-post-body">
                  <h3 class="campus-post-title"><?= htmlspecialchars($post['titre']) ?></h3>
                  
                  <?php if (trim($cleanContent) !== ''): ?>
                    <p class="campus-post-text"><?= nl2br(htmlspecialchars(trim($cleanContent))) ?></p>
                  <?php endif; ?>

                  <?php if (!empty($publicationTags[$postId]) || !empty($publicationMentions[$postId])): ?>
                    <div class="epi-post-metadata">
                      <?php foreach ($publicationTags[$postId] ?? [] as $postTag): ?>
                        <a class="epi-post-metadata-chip" href="<?= htmlspecialchars($base) ?>/salon?tag=<?= (int)$postTag['id'] ?>">#<?= htmlspecialchars((string)$postTag['nom']) ?></a>
                      <?php endforeach; ?>
                      <?php if (!empty($publicationMentions[$postId])): ?>
                        <span class="epi-post-metadata-label">Avec</span>
                        <?php foreach ($publicationMentions[$postId] as $mentionedPerson): ?>
                          <span class="epi-post-metadata-chip"><?= htmlspecialchars(trim((string)$mentionedPerson['prenom'] . ' ' . (string)$mentionedPerson['nom'])) ?></span>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>

                  <!-- Snippet de code interactif si présent -->
                  <?php if ($hasCodeBlock && $codeText !== ''): ?>
                    <div class="campus-code-block">
                      <div class="campus-code-header">
                        <span class="campus-code-lang"><?= htmlspecialchars($codeLang ?: 'script') ?></span>
                        <button type="button" class="campus-code-copy" onclick="navigator.clipboard.writeText(<?= htmlspecialchars(json_encode($codeText), ENT_QUOTES, 'UTF-8') ?>); this.querySelector('span:last-child').textContent='Copié!'; setTimeout(()=>this.querySelector('span:last-child').textContent='Copier', 2000);">
                          <span class="material-symbols-outlined">content_copy</span>
                          <span>Copier</span>
                        </button>
                      </div>
                      <pre class="campus-code-pre"><code><?= htmlspecialchars($codeText) ?></code></pre>
                    </div>
                  <?php endif; ?>

                  <!-- Fiches Pièces Jointes : Images & Documents séparés proprement -->
                  <?php
                    $imageAttachments = [];
                    $fileAttachments = [];
                    if (!empty($postAttachments[$postId])) {
                      foreach ($postAttachments[$postId] as $attachment) {
                        if (str_starts_with((string)$attachment['type_mime'], 'image/')) {
                          $imageAttachments[] = $attachment;
                        } else {
                          $fileAttachments[] = $attachment;
                        }
                      }
                    }
                  ?>

                  <!-- 1. Galerie d'images moderne -->
                  <?php if (!empty($imageAttachments)): ?>
                    <div class="campus-post-images-gallery <?= count($imageAttachments) === 1 ? 'is-single' : (count($imageAttachments) === 2 ? 'is-grid-2' : 'is-grid-multi') ?>">
                      <?php foreach ($imageAttachments as $idx => $imgAtt): ?>
                        <div class="campus-post-image-item">
                          <a href="<?= $base ?>/attachment/view/<?= (int)$imgAtt['id'] ?>" class="campus-image-lightbox-link" 
                             data-preview-trigger="image"
                             data-preview-id="<?= (int)$imgAtt['id'] ?>"
                             data-preview-url="<?= $base ?>/attachment/view/<?= (int)$imgAtt['id'] ?>"
                             data-preview-download="<?= $base ?>/attachment/download/<?= (int)$imgAtt['id'] ?>"
                             data-preview-name="<?= htmlspecialchars($imgAtt['nom_fichier'], ENT_QUOTES, 'UTF-8') ?>"
                             data-preview-mime="<?= htmlspecialchars($imgAtt['type_mime'] ?? 'image/jpeg', ENT_QUOTES, 'UTF-8') ?>"
                             data-preview-size="<?= number_format(((int)$imgAtt['taille']) / 1048576, 2, ',', ' ') ?> Mo"
                             data-gallery-group="post-<?= (int)$postId ?>"
                             title="Agrandir <?= htmlspecialchars($imgAtt['nom_fichier']) ?>">
                            <img src="<?= $base ?>/attachment/view/<?= (int)$imgAtt['id'] ?>" alt="<?= htmlspecialchars($imgAtt['nom_fichier']) ?>" loading="lazy" />
                            <span class="campus-image-zoom-overlay">
                              <span class="material-symbols-outlined">zoom_in</span>
                            </span>
                          </a>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>

                  <!-- 2. Documents & PDF téléchargeables -->
                  <?php if (!empty($fileAttachments)): ?>
                    <div class="campus-post-files-list">
                      <?php foreach ($fileAttachments as $attachment): ?>
                        <div class="campus-file-pill-card" 
                             data-preview-trigger="doc"
                             data-preview-id="<?= (int)$attachment['id'] ?>"
                             data-preview-url="<?= $base ?>/attachment/view/<?= (int)$attachment['id'] ?>"
                             data-preview-download="<?= $base ?>/attachment/download/<?= (int)$attachment['id'] ?>"
                             data-preview-name="<?= htmlspecialchars($attachment['nom_fichier'], ENT_QUOTES, 'UTF-8') ?>"
                             data-preview-mime="<?= htmlspecialchars($attachment['type_mime'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                             data-preview-size="<?= number_format(((int)$attachment['taille']) / 1048576, 2, ',', ' ') ?> Mo"
                             style="cursor:pointer;">
                          <div class="campus-file-icon-box">
                            <span class="material-symbols-outlined"><?= str_contains((string)($attachment['type_mime'] ?? ''), 'pdf') ? 'picture_as_pdf' : 'description' ?></span>
                          </div>
                          <div class="campus-file-info">
                            <strong class="campus-file-name"><?= htmlspecialchars($attachment['nom_fichier']) ?></strong>
                            <span class="campus-file-desc"><?= strtoupper(pathinfo((string)$attachment['nom_fichier'], PATHINFO_EXTENSION) ?: 'DOC') ?> • <?= number_format(((int)$attachment['taille']) / 1048576, 2, ',', ' ') ?> Mo · <em>Cliquer pour prévisualiser</em></span>
                          </div>
                          <div class="campus-file-actions-row" style="display:flex; align-items:center; gap:6px;">
                            <button type="button" class="campus-btn-outline" style="padding:4px 8px; font-size:0.75rem; border-radius:6px;" title="Aperçu rapide">
                              <span class="material-symbols-outlined" style="font-size:16px;">visibility</span>
                            </button>
                            <a href="<?= $base ?>/attachment/download/<?= (int)$attachment['id'] ?>" class="campus-file-download-btn" title="Télécharger" onclick="event.stopPropagation();">
                              <span class="material-symbols-outlined">download</span>
                              <span>Télécharger</span>
                            </a>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>

                  <!-- Sondage interactif redessiné -->
                  <?php if ($postType === 'sondage' || $postType === 'question'): ?>
                    <?php
                      $options = $pollOptions[$postId] ?? [];
                      $totalVotes = array_sum(array_map(static fn (array $opt): int => (int)$opt['votes'], $options));
                      $hasVoted = (bool)array_filter($options, static fn (array $opt): bool => (bool)$opt['user_voted']);
                    ?>
                    <?php if ($options): ?>
                      <form class="poll-form campus-poll-box" action="<?= $base ?>/publication/vote" method="post" data-publication-id="<?= $postId ?>">
                        <div class="campus-poll-header">
                          <div class="campus-poll-title-wrap">
                            <span class="material-symbols-outlined campus-poll-icon">poll</span>
                            <span class="campus-poll-badge-state <?= $hasVoted ? 'is-voted' : 'is-open' ?>">
                              <?= $hasVoted ? '✓ Vote enregistré' : 'Sondage ouvert' ?>
                            </span>
                          </div>
                          <span class="campus-poll-total-votes">
                            <strong><?= $totalVotes ?></strong> vote<?= $totalVotes > 1 ? 's' : '' ?> au total
                          </span>
                        </div>

                        <fieldset class="campus-poll-fieldset <?= $hasVoted ? 'poll-has-voted' : '' ?>">
                          <?php foreach ($options as $option): ?>
                            <?php 
                              $votePercent = $totalVotes > 0 ? (int)round(((int)$option['votes'] / $totalVotes) * 100) : 0; 
                              $isUserChoice = (bool)$option['user_voted'];
                            ?>
                            <label class="campus-poll-choice <?= $isUserChoice ? 'is-selected-choice' : '' ?>">
                              <input type="radio" name="option_id" value="<?= (int)$option['id'] ?>" <?= $isUserChoice ? 'checked' : '' ?> required>
                              <div class="campus-poll-bar" style="--vote-percent: <?= $votePercent ?>%">
                                <div class="campus-poll-label-group">
                                  <span class="campus-poll-radio-dot"></span>
                                  <span class="campus-poll-label"><?= htmlspecialchars($option['texte']) ?></span>
                                  <?php if ($isUserChoice): ?>
                                    <span class="campus-poll-my-vote">✓ Votre choix</span>
                                  <?php endif; ?>
                                </div>
                                <div class="campus-poll-stats-pill">
                                  <strong><?= $votePercent ?>%</strong>
                                  <span>(<?= (int)$option['votes'] ?>)</span>
                                </div>
                              </div>
                            </label>
                          <?php endforeach; ?>
                        </fieldset>
                        <input type="hidden" name="publication_id" value="<?= $postId ?>">
                        <div class="campus-poll-actions">
                          <button class="campus-poll-btn <?= $hasVoted ? 'has-voted-btn' : 'btn-vote-now' ?>" type="submit">
                            <span class="material-symbols-outlined"><?= $hasVoted ? 'edit' : 'how_to_vote' ?></span>
                            <span><?= $hasVoted ? 'Modifier mon vote' : 'Voter maintenant' ?></span>
                          </button>
                          <span class="poll-feedback" role="status" aria-live="polite"></span>
                        </div>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>

                </div>

                <!-- Pied de carte : Réactions Facebook, Commentaires, Partage, Sauvegarde, Signaler -->
                <div class="campus-post-footer">
                  <div class="campus-actions-left">
                    
                    <!-- Capsule Réactions style Facebook avec Sélecteur au Survol -->
                    <div class="epi-vote-capsule epi-reaction-container">
                      <div class="epi-reaction-picker" role="toolbar" aria-label="Choisir une réaction">
                        <button type="button" class="epi-reaction-option" data-reaction-type="like" title="J'aime"><span class="emoji-icon">👍</span><span class="reaction-label">J'aime</span></button>
                        <button type="button" class="epi-reaction-option" data-reaction-type="jadore" title="J'adore"><span class="emoji-icon">❤️</span><span class="reaction-label">J'adore</span></button>
                        <button type="button" class="epi-reaction-option" data-reaction-type="utile" title="Utile"><span class="emoji-icon">💡</span><span class="reaction-label">Utile</span></button>
                        <button type="button" class="epi-reaction-option" data-reaction-type="haha" title="Haha"><span class="emoji-icon">😂</span><span class="reaction-label">Haha</span></button>
                        <button type="button" class="epi-reaction-option" data-reaction-type="wouah" title="Wouah"><span class="emoji-icon">😮</span><span class="reaction-label">Wouah</span></button>
                        <button type="button" class="epi-reaction-option" data-reaction-type="triste" title="Triste"><span class="emoji-icon">😢</span><span class="reaction-label">Triste</span></button>
                      </div>

                      <button type="button" class="campus-reaction-trigger-btn <?= !empty($post['user_liked']) ? 'is-voted' : '' ?> <?= !empty($post['user_reaction']) ? 'is-reacted-' . htmlspecialchars((string)$post['user_reaction']) : '' ?>"
                        data-toggle-reaction data-target-type="publication" data-target-id="<?= $postId ?>"
                        data-current-reaction="<?= htmlspecialchars((string)($post['user_reaction'] ?? '')) ?>"
                        aria-label="Réagir ou aimer">
                        <span class="epi-btn-reaction-icon">
                          <?php
                          $uReact = (string)($post['user_reaction'] ?? '');
                          if ($uReact === 'jadore') echo '❤️';
                          elseif ($uReact === 'utile') echo '💡';
                          elseif ($uReact === 'haha') echo '😂';
                          elseif ($uReact === 'wouah') echo '😮';
                          elseif ($uReact === 'triste') echo '😢';
                          elseif ($uReact === 'like') echo '👍';
                          else echo '<span class="material-symbols-outlined" style="font-variation-settings: \'FILL\' 1;">thumb_up</span>';
                          ?>
                        </span>
                        <span class="campus-reaction-label"><?= !empty($post['user_liked']) ? ($uReact === 'jadore' ? 'J’adore' : ($uReact === 'utile' ? 'Utile' : ($uReact === 'haha' ? 'Haha' : ($uReact === 'wouah' ? 'Wouah' : ($uReact === 'triste' ? 'Triste' : 'J’aime'))))) : 'J’aime' ?></span>
                        <span class="campus-reaction-count publication-like-count" data-live-likes><?= (int)$post['likes_count'] ?></span>
                      </button>
                    </div>

                    <!-- Bouton Commentaires / Discussion -->
                    <?php if ($postType === 'discussion'): ?>
                      <button type="button" class="campus-action-pill post-discussion-button" data-open-drawer-discussion="<?= $postId ?>" aria-label="Commentaires">
                        <span class="material-symbols-outlined">chat_bubble_outline</span>
                        <span><span data-live-comment-count><?= (int)$post['comments_count'] ?></span> commentaires</span>
                      </button>
                    <?php else: ?>
                      <span class="campus-action-pill post-discussion-disabled" title="Espace de discussion fermé pour les annonces et sondages">
                        <span class="material-symbols-outlined">comments_disabled</span>
                        <span>Pas de discussion</span>
                      </span>
                    <?php endif; ?>
                  </div>

                  <div class="campus-actions-right">
                    <!-- Partager -->
                    <button type="button" class="campus-icon-action-btn epi-share-btn" data-share-url="<?= $base ?>/publication/<?= $postId ?>" title="Partager" aria-label="Partager">
                      <span class="material-symbols-outlined">share</span>
                    </button>

                    <!-- Sauvegarder -->
                    <form action="<?= $base ?>/salon/save" method="post" style="display:inline;">
                      <input type="hidden" name="target_type" value="publication">
                      <input type="hidden" name="target_id" value="<?= $postId ?>">
                      <input type="hidden" name="return_view" value="<?= htmlspecialchars($feedView) ?>">
                      <input type="hidden" name="return_category" value="<?= (int)($categoryId ?? 0) ?>">
                      <button type="submit" class="campus-icon-action-btn <?= $isSaved ? 'is-saved text-primary' : '' ?>" title="<?= $isSaved ? 'Retirer des sauvegardes' : 'Sauvegarder' ?>">
                        <span class="material-symbols-outlined" style="<?= $isSaved ? 'font-variation-settings:\'FILL\' 1;' : '' ?>">bookmark</span>
                      </button>
                    </form>

                    <!-- Signaler la publication (Drapeau toujours présent et visible) -->
                    <button type="button" class="campus-action-pill btn-report-trigger" 
                      data-report-type="publication" 
                      data-report-id="<?= $postId ?>" 
                      data-report-zone="<?= (int)($post['zone_id'] ?? $currentZone['id'] ?? 0) ?>" 
                      data-report-title="<?= htmlspecialchars($post['titre'], ENT_QUOTES, 'UTF-8') ?>"
                      title="Signaler cette publication" aria-label="Signaler" style="color:#ef4444; border:1px solid rgba(239,68,68,0.2); background:rgba(239,68,68,0.06); cursor:pointer;">
                      <span class="material-symbols-outlined" style="font-size:15px; color:#ef4444;">flag</span>
                      <span style="color:#ef4444;">Signaler</span>
                    </button>
                  </div>
                </div>

              </article>
            <?php endforeach; ?>

            <!-- Documents Sauvegardés si vue = saved -->
            <?php if ($feedView === 'saved' && $savedAttachments): ?>
              <div class="campus-section-heading">
                <h2>Documents sauvegardés</h2>
              </div>
              <div class="campus-docs-grid">
                <?php foreach ($savedAttachments as $att): ?>
                  <article class="campus-doc-card">
                    <div class="campus-doc-icon-wrap">
                      <span class="material-symbols-outlined">picture_as_pdf</span>
                    </div>
                    <div class="campus-doc-meta">
                      <strong><?= htmlspecialchars($att['nom_fichier']) ?></strong>
                      <span><?= htmlspecialchars($att['titre']) ?> • <?= htmlspecialchars($att['zone_name']) ?></span>
                    </div>
                    <div class="campus-doc-actions">
                      <a href="<?= $base ?>/attachment/download/<?= (int)$att['id'] ?>" class="campus-btn-primary">Télécharger</a>
                      <form action="<?= $base ?>/salon/save" method="post" style="display:inline;">
                        <input type="hidden" name="target_type" value="attachment">
                        <input type="hidden" name="target_id" value="<?= (int)$att['id'] ?>">
                        <input type="hidden" name="return_view" value="saved">
                        <button type="submit" class="campus-btn-outline danger">Retirer</button>
                      </form>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

          </div>
        <?php endif; ?>
        </section>

        <!-- ============================================================
         * COLONNE DROITE (Membres actifs, Zones recommandées, Focus BDE)
         * ============================================================ -->
        <aside class="campus-col-right">

          <!-- Carte 1 : Camarades en ligne -->
          <div class="campus-widget-card">
            <div class="campus-widget-header-row">
              <span class="campus-widget-label">Camarades en ligne</span>
              <span class="campus-pulse-dot"></span>
            </div>
            
            <div class="campus-online-users-list">
              <?php if (!empty($onlineUsers)): ?>
                <?php foreach (array_slice($onlineUsers, 0, 5) as $ou):
                  $ouName = trim(($ou['prenom'] ?? '') . ' ' . ($ou['nom'] ?? ''));
                  $ouFiliere = !empty($ou['filiere']) ? $ou['filiere'] : 'Campus';
                ?>
                  <div class="campus-online-row">
                    <div class="campus-online-user-info">
                      <div class="campus-user-avatar-sm">
                        <?php if (!empty($ou['avatar_url'])): ?>
                          <img class="campus-avatar-img" src="<?= url('public/' . ltrim((string)$ou['avatar_url'], '/')) ?>" alt="" onerror="this.style.display='none'; const fb = this.parentElement.querySelector('.campus-avatar-fallback'); if(fb) fb.style.setProperty('display', 'flex', 'important');" />
                          <span class="campus-avatar-fallback" style="display:none !important;"><?= htmlspecialchars(strtoupper(mb_substr($ou['prenom'] ?? 'M', 0, 1))) ?></span>
                        <?php else: ?>
                          <span class="campus-avatar-fallback"><?= htmlspecialchars(strtoupper(mb_substr($ou['prenom'] ?? 'M', 0, 1))) ?></span>
                        <?php endif; ?>
                        <span class="campus-online-dot"></span>
                      </div>
                      <div class="campus-online-text-wrap">
                        <strong class="campus-online-name"><?= htmlspecialchars($ouName) ?></strong>
                        <span class="campus-online-status-text"><?= htmlspecialchars($ouFiliere) ?> • En ligne</span>
                      </div>
                    </div>
                    <a href="<?= $base ?>/messages" class="campus-chat-icon-btn" title="Envoyer un message à <?= htmlspecialchars($ouName) ?>">
                      <span class="material-symbols-outlined">chat</span>
                    </a>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="campus-online-empty">
                  <span class="material-symbols-outlined">group_off</span>
                  <p>Aucun camarade en ligne</p>
                </div>
              <?php endif; ?>
            </div>

            <a href="<?= $base ?>/friends" class="campus-view-all-friends-btn">
              Voir tous les amis
            </a>
          </div>

          <!-- Carte 2 : Zones recommandées -->
          <div class="campus-widget-card">
            <div class="campus-widget-header-row">
              <span class="campus-widget-label">Zones pour vous</span>
              <span class="material-symbols-outlined icon-teal">explore</span>
            </div>
            <div class="campus-recommended-zones">
              <?php if (!empty($allZones)): ?>
                <?php foreach (array_slice($allZones, 0, 4) as $recZone): ?>
                  <div class="campus-recommend-box">
                    <div class="campus-recommend-info">
                      <a href="<?= $base ?>/salon?zone=<?= (int)($recZone['id'] ?? 0) ?>" style="color:inherit;text-decoration:none;" title="Voir le salon de cette zone">
                        <strong><?= htmlspecialchars($recZone['nom'] ?? $recZone['name'] ?? 'Zone') ?></strong>
                      </a>
                      <span><?= (int)($recZone['members_count'] ?? $recZone['membres_count'] ?? 0) ?> membres</span>
                    </div>
                    <form action="<?= $base ?>/zone/join" method="post" style="margin:0;">
                      <input type="hidden" name="zone_id" value="<?= (int)($recZone['id'] ?? 0) ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" class="campus-join-btn" title="Rejoindre directement cette zone">
                        <span class="material-symbols-outlined">group_add</span>
                        <span>Rejoindre</span>
                      </button>
                    </form>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="campus-zones-empty">
                  <span class="material-symbols-outlined">explore</span>
                  <p>Explorez les zones</p>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Carte 3 : Focus Événement BDE -->
          <!-- TODO: rendre dynamique quand la table événements sera créée -->
          <div class="campus-bde-banner">
            <div class="campus-bde-glow"></div>
            <div class="campus-bde-countdown">
              <span class="material-symbols-outlined">celebration</span>
              <span>Dans 3 jours</span>
            </div>
            <h4 class="campus-bde-title">Tournoi E-Sport Campus : Smash & Rocket League</h4>
            <p class="campus-bde-desc">Hall Polyvalent dès 19h. Lots tech et trophée étudiant à la clé.</p>
            <div class="campus-bde-footer">
              <span class="campus-bde-badge">84 inscrits</span>
              <button type="button" class="campus-bde-btn" onclick="alert('Inscription enregistrée pour le tournoi !');">
                Participer
              </button>
            </div>
          </div>

        </aside>

      </div>
    </main>
  </div>
  </div>

  <!-- ============================================================
       PANNEAU LATÉRAL À DROITE : DISCUSSION & COMMENTAIRES (Option A)
       S'ouvre à droite tout en laissant le fil central actif et scrollable
       ============================================================ -->
  <aside id="commentsSideDrawer" class="comments-side-drawer" aria-hidden="true" hidden>
    <div class="drawer-header">
      <div class="drawer-header-info">
        <span id="drawerCommentsHeaderCount" class="drawer-badge">Commentaires (0)</span>
        <h3 id="drawerPostTitle" class="drawer-title" title="Publication">Publication : « Chargement... »</h3>
      </div>
      <div class="drawer-header-actions">
        <button type="button" id="drawerReportPostBtn" class="drawer-action-btn btn-report-trigger" data-report-type="publication" data-report-id="" data-report-zone="" data-report-title="" title="Signaler cette publication" style="color:#ef4444;" aria-label="Signaler cette publication">
          <span class="material-symbols-outlined" style="font-size:18px;">flag</span>
        </button>
        <button type="button" id="closeCommentsDrawerBtn" class="drawer-close-btn" aria-label="Fermer le panneau de discussion" title="Fermer [X]">&times;</button>
      </div>
    </div>

    <div class="drawer-body">
      <!-- Publication principale résumée -->
      <div id="drawerPostContent" class="drawer-post-summary"></div>

      <!-- Encart Solution / Épinglé (plus de likes) -->
      <div id="drawerPinnedCommentContainer" class="drawer-pinned-container" hidden></div>

      <!-- Compteur et barre des commentaires -->
      <div class="drawer-comments-heading">
        <span id="drawerCommentsCount">0 commentaire</span>
      </div>

      <!-- Liste dynamique des commentaires -->
      <div id="drawerCommentsList" class="drawer-comments-list">
        <!-- Rempli en direct via AJAX -->
      </div>
    </div>

    <!-- Formulaire d'envoi de commentaire immédiat -->
    <div class="drawer-footer">
      <form id="drawerCommentForm" action="<?= $base ?>/comment/create" method="post" enctype="multipart/form-data">
        <input type="hidden" name="ajax" value="1">
        <input type="hidden" name="publication_id" id="drawerPublicationId" value="">
        <div class="drawer-input-row">
          <textarea name="contenu" id="drawerCommentInput" placeholder="Écrire un commentaire... (Entrée pour envoyer, Maj+Entrée pour saut de ligne)" rows="2" required></textarea>
          <button type="submit" id="drawerSubmitCommentBtn" class="drawer-send-btn" title="Envoyer le commentaire">
            <span class="drawer-send-label">Envoyer</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
          </button>
        </div>
      </form>
    </div>
  </aside>

  <?php include ROOT_PATH . '/resources/views/desktop/partials/post-composer-modal.php'; ?>

  <dialog class="story-composer-dialog" id="storyComposerDialog" aria-labelledby="storyComposerTitle">
    <form action="<?= $base ?>/stories/create" method="post" enctype="multipart/form-data" class="story-composer-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($storyCsrfToken, ENT_QUOTES, 'UTF-8') ?>" />
      <button type="button" class="story-dialog-close" data-close-story-dialog aria-label="Fermer">×</button>
      <h2 id="storyComposerTitle">Créer une story</h2>
      <p>Elle sera supprimée automatiquement après 24 heures.</p>
      <label for="storyText">Votre message <span>(300 caractères maximum)</span></label>
      <textarea id="storyText" name="texte" maxlength="300" rows="4" placeholder="Quoi de neuf sur le campus ?"></textarea>
      <label for="storyImage">Ajouter une image <span>(JPG, PNG ou WEBP, 10 Mo max.)</span></label>
      <input id="storyImage" name="image" type="file" accept="image/jpeg,image/png,image/webp" />
      <div id="storyImagePreview" class="story-image-preview" hidden></div>
      <label for="storyVisibility">Qui peut voir votre story ?</label>
      <select id="storyVisibility" name="visibilite">
        <option value="amis">Mes amis</option>
        <option value="public">Tout le monde</option>
      </select>
      <button type="submit" class="story-submit-button">Publier la story</button>
    </form>
  </dialog>

  <dialog class="story-viewer-dialog" id="storyViewerDialog" aria-label="Visionneuse de stories">
    <div class="story-viewer">
      <div class="story-progress-segments" id="storyProgress"></div>
      <div class="story-viewer-header">
        <div class="story-viewer-author-wrap">
          <div class="story-viewer-author-avatar" id="storyViewerAvatar"></div>
          <div class="story-viewer-meta-col">
            <div class="story-viewer-author-row">
              <span class="story-viewer-author" id="storyViewerAuthor"></span>
              <span class="story-viewer-group-pill" id="storyViewerGroup"></span>
            </div>
            <div class="story-viewer-subline">
              <span class="story-viewer-counter" id="storyViewerCounter">Story 1/1</span>
              <span class="story-viewer-dot">•</span>
              <span class="story-viewer-time" id="storyViewerTime"></span>
            </div>
          </div>
        </div>
        <button type="button" class="story-viewer-close-btn" data-close-story-dialog aria-label="Fermer la story">×</button>
      </div>
      <div class="story-viewer-content" id="storyViewerContent"></div>
      <button type="button" class="story-viewer-nav previous" id="storyPrevious" aria-label="Story précédente">‹</button>
      <button type="button" class="story-viewer-nav next" id="storyNext" aria-label="Story suivante">›</button>
      <div class="story-viewer-footer">
        <button type="button" class="story-view-count" id="storyViewersButton" hidden></button>
        <button type="button" class="story-delete-button" id="storyDeleteButton" hidden>Supprimer</button>
      </div>
      <div class="story-viewers-list" id="storyViewersList" hidden></div>
    </div>
  </dialog>

  <?php include ROOT_PATH . '/resources/views/desktop/partials/report-modal.php'; ?>
  <?php include ROOT_PATH . '/resources/views/desktop/partials/create-zone-modal.php'; ?>
  <?php include ROOT_PATH . '/resources/views/desktop/partials/invite-zone-modal.php'; ?>
  <?php include ROOT_PATH . '/resources/views/desktop/partials/attachment-preview-modal.php'; ?>

  <script src="<?= $asset ?>/js/desktop/stories.js?v=<?= time() ?>" defer></script>
  <script src="<?= $asset ?>/js/desktop/salon.js?v=<?= time() ?>"></script>
  <script src="<?= $asset ?>/js/feedback.js" defer></script>
</body>
</html>
