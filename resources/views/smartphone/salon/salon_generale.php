<?php
/**
 * resources/views/smartphone/salon/salon_generale.php
 * Version mobile dédiée et responsive du salon général et des zones.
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
$postAttachments = is_array($postAttachments ?? null) ? $postAttachments : [];
$activeTags = is_array($activeTags ?? null) ? $activeTags : [];
$selectedTag = is_array($selectedTag ?? null) ? $selectedTag : null;
$unreadCount = max(0, (int)($unreadCount ?? 0));
$unreadMessagesCount = max(0, (int)($unreadMessagesCount ?? 0));
$userPendingInvitations = is_array($userPendingInvitations ?? null) ? $userPendingInvitations : [];
$isZoneMember = isset($isZoneMember) ? (bool)$isZoneMember : true;
$zoneUserRole = isset($zoneUserRole) ? (string)$zoneUserRole : null;
$storyGroups = is_array($storyGroups ?? null) ? $storyGroups : [];
$storyCsrfToken = is_string($storyCsrfToken ?? null) ? $storyCsrfToken : '';
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : '';
$flashError = is_string($flashError ?? null) ? $flashError : '';
$hideMobileBottomNav = true;
$userId = (int)($_SESSION['user_id'] ?? 0);
$userRole = strtolower(trim((string)($_SESSION['user_role'] ?? 'etudiant')));
$sessionAvatar = !empty($_SESSION['user_avatar']) ? (string)$_SESSION['user_avatar'] : null;
$formatMobileSalonDate = static function ($date): string {
  if (!is_string($date) || $date === '') {
    return '';
  }
  try {
    $createdAt = new DateTimeImmutable($date);
    $seconds = max(0, time() - $createdAt->getTimestamp());
    if ($seconds < 60) return "À l'instant";
    if ($seconds < 3600) return 'Il y a ' . (int)floor($seconds / 60) . ' min';
    if ($seconds < 86400) return 'Il y a ' . (int)floor($seconds / 3600) . ' h';
    return 'Il y a ' . (int)floor($seconds / 86400) . ' j';
  } catch (Exception $exception) {
    return '';
  }
};
$feedContext = [];
if ($selectedZone !== null) {
  $feedContext['zone'] = (int)$selectedZone['id'];
}
if ($categoryId !== null && $categoryId > 0) {
  $feedContext['category'] = $categoryId;
}
$feedUrl = static function (array $parameters) use ($base, $feedContext): string {
  return $base . '/salon?' . htmlspecialchars(
    http_build_query(array_merge($feedContext, $parameters)),
    ENT_QUOTES,
    'UTF-8'
  );
};

// Normalisation des catégories pour le modal compositeur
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title><?= $selectedZone !== null ? htmlspecialchars($selectedZone['nom']) : 'Salon Campus' ?> · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= $asset ?>/images/logo_epi.svg">
  <link rel="apple-touch-icon" href="<?= $asset ?>/images/logo.jpeg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  
  <link rel="stylesheet" href="<?= $asset ?>/css/desktop/community-shell.css">
  <link rel="stylesheet" href="<?= $asset ?>/css/smartphone/app-shell.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= $asset ?>/css/smartphone/salon.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= $asset ?>/css/desktop/stories.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= $asset ?>/css/feedback.css">
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body class="mobile-app mobile-without-bottom-nav community-shell" data-base-url="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>">
  <?php include ROOT_PATH . '/resources/views/partials/feedback-toast.php'; ?>

  <!-- ==================== 1. TOPBAR MOBILE ==================== -->
  <header class="mobile-topbar">
    <button type="button" class="mobile-brand-group mobile-brand-trigger" id="mobileOpenZonesDrawer" aria-label="Ouvrir la navigation">
      <img src="<?= htmlspecialchars($logoFile, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" class="mobile-brand-logo" onerror="this.src='/public/assets/images/logo.jpeg'">
      <span class="mobile-brand-title">EPI <span style="color:#f59e0b;">Tchach</span></span>
    </button>

    <div class="mobile-topbar-actions">
      <!-- Bouton Notifications -->
      <a href="<?= $base ?>/notifications" class="mobile-icon-btn" aria-label="Notifications">
        <span class="material-symbols-outlined" style="font-size:22px;">notifications</span>
        <?php if ($unreadCount > 0): ?>
          <span class="mobile-badge-counter"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
        <?php endif; ?>
      </a>

      <!-- Avatar Utilisateur Profil -->
      <a href="<?= $base ?>/profile" aria-label="Mon profil" style="display:flex; align-items:center;">
        <?= renderAvatar($_SESSION['user_prenom'] ?? '', $_SESSION['user_nom'] ?? '', $sessionAvatar, 34, true) ?>
      </a>
    </div>
  </header>

  <main class="mobile-main-content">
    
    <!-- Messages Flash -->
    <?php if ($flashSuccess): ?>
      <div style="margin:0.75rem 0.75rem 0; padding:0.75rem 1rem; border-radius:12px; background:#dcfce7; color:#15803d; font-size:0.85rem; font-weight:600; display:flex; align-items:center; gap:6px;">
        <span class="material-symbols-outlined" style="font-size:20px;">check_circle</span>
        <span><?= htmlspecialchars($flashSuccess) ?></span>
      </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
      <div style="margin:0.75rem 0.75rem 0; padding:0.75rem 1rem; border-radius:12px; background:#fee2e2; color:#b91c1c; font-size:0.85rem; font-weight:600; display:flex; align-items:center; gap:6px;">
        <span class="material-symbols-outlined" style="font-size:20px;">error</span>
        <span><?= htmlspecialchars($flashError) ?></span>
      </div>
    <?php endif; ?>

    <!-- Invitations de zone en attente -->
    <?php if (!empty($userPendingInvitations)): ?>
      <div style="margin:0.75rem 0.75rem 0;">
        <?php foreach ($userPendingInvitations as $invitation): ?>
          <div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:14px; padding:0.85rem 1rem; margin-bottom:0.5rem;">
            <div style="font-size:0.88rem; font-weight:800; color:#065f46;">
              Invitation : <?= htmlspecialchars($invitation['zone_nom']) ?>
            </div>
            <div style="font-size:0.78rem; color:#047857; margin:2px 0 0.6rem;">
              Invité par <?= htmlspecialchars($invitation['inviteur_prenom'] . ' ' . $invitation['inviteur_nom']) ?>
            </div>
            <div style="display:flex; gap:0.5rem;">
              <form method="post" action="<?= $base ?>/zone/invitation/respond" style="margin:0;">
                <input type="hidden" name="invitation_id" value="<?= (int)$invitation['id'] ?>">
                <input type="hidden" name="zone_id" value="<?= (int)$invitation['zone_id'] ?>">
                <input type="hidden" name="decision" value="acceptee">
                <button type="submit" style="background:#059669; color:#fff; border:none; padding:4px 10px; border-radius:6px; font-weight:700; font-size:0.8rem; cursor:pointer;">Accepter</button>
              </form>
              <form method="post" action="<?= $base ?>/zone/invitation/respond" style="margin:0;">
                <input type="hidden" name="invitation_id" value="<?= (int)$invitation['id'] ?>">
                <input type="hidden" name="zone_id" value="<?= (int)$invitation['zone_id'] ?>">
                <input type="hidden" name="decision" value="refusee">
                <button type="submit" style="background:#fff; color:#dc2626; border:1px solid #fca5a5; padding:4px 10px; border-radius:6px; font-weight:600; font-size:0.8rem; cursor:pointer;">Décliner</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Bannière de Zone active -->
    <div class="mobile-banner-card">
      <div class="mobile-banner-top">
        <h1 class="mobile-banner-title">
          <?= $selectedZone !== null ? htmlspecialchars($selectedZone['nom']) : 'Salon Général' ?>
        </h1>
        <?php if ($selectedZone !== null): ?>
          <span style="font-size:0.75rem; font-weight:700; padding:2px 7px; border-radius:999px; background:rgba(0,104,95,0.1); color:#00685f;">
            <?= ($selectedZone['visibilite'] ?? 'public') === 'prive' ? '🔒 Privée' : '🌍 Publique' ?>
          </span>
        <?php endif; ?>
      </div>
      <p class="mobile-banner-desc">
        <?= $selectedZone !== null
          ? htmlspecialchars((string)($selectedZone['description'] ?? 'Espace d’échange pour cette zone.'))
          : 'L’agora du campus : discussions, cours partagés, entraide et annonces officielles.' ?>
      </p>

      <?php if ($selectedZone !== null): ?>
        <div class="mobile-banner-actions">
          <?php if ($isZoneMember): ?>
            <button type="button" data-open-invite-zone-modal data-zone-id="<?= (int)$selectedZone['id'] ?>" data-zone-name="<?= htmlspecialchars($selectedZone['nom'], ENT_QUOTES, 'UTF-8') ?>" style="background:rgba(0,104,95,0.1); border:1px solid #00685f; color:#00685f; font-size:0.78rem; font-weight:700; padding:4px 10px; border-radius:8px; display:inline-flex; align-items:center; gap:3px;">
              <span class="material-symbols-outlined" style="font-size:16px;">person_add</span>
              <span>Inviter</span>
            </button>
            <?php if ($zoneInviteUrl !== ''): ?>
              <button type="button" data-copy-zone-link="<?= htmlspecialchars($zoneInviteUrl, ENT_QUOTES, 'UTF-8') ?>" style="background:#fff; border:1px solid #cbd5e1; color:#475569; font-size:0.78rem; font-weight:700; padding:4px 10px; border-radius:8px; display:inline-flex; align-items:center; gap:3px;">
                <span class="material-symbols-outlined" style="font-size:16px;">link</span>
                <span>Copier le lien</span>
              </button>
              <span data-zone-link-copy-status role="status" style="font-size:0.72rem;color:#00685f;"></span>
            <?php endif; ?>
            <?php if (($selectedZone['type_zone'] ?? '') !== 'filiere'): ?>
              <form method="post" action="<?= $base ?>/zone/leave" onsubmit="return confirm('Quitter cette zone ?');" style="margin:0; display:inline;">
                <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
                <button type="submit" style="background:none; border:1px solid #cbd5e1; color:#64748b; font-size:0.78rem; font-weight:600; padding:4px 8px; border-radius:8px;">Quitter</button>
              </form>
            <?php endif; ?>
          <?php else: ?>
            <?php if (($selectedZone['visibilite'] ?? 'public') === 'public'): ?>
              <form method="post" action="<?= $base ?>/zone/join" style="margin:0; display:inline;">
                <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" style="background:#00685f; color:#fff; border:none; font-size:0.8rem; font-weight:700; padding:5px 12px; border-radius:8px;">Rejoindre la zone</button>
              </form>
            <?php else: ?>
              <?php if (($zoneJoinRequestStatus ?? null) === 'en_attente'): ?>
                <span role="status" style="font-size:0.78rem; color:#a15c08; font-weight:700;">Demande en attente de validation</span>
              <?php else: ?>
                <form method="post" action="<?= $base ?>/zone/join" style="margin:0; display:inline;">
                  <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" style="background:#00685f; color:#fff; border:none; font-size:0.8rem; font-weight:700; padding:5px 12px; border-radius:8px;">Demander à rejoindre</button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Stories Rail Mobile -->
    <section class="story-rail mobile-salon-stories" aria-label="Statuts des étudiants" data-story-csrf="<?= htmlspecialchars($storyCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <div class="mobile-salon-section-heading">
        <div>
          <h2>Statuts</h2>
          <p>Les dernières nouvelles du campus</p>
        </div>
        <span><?= count($storyGroups) ?> en direct</span>
      </div>
      <div class="story-bubbles">
        <!-- Bouton Ajouter Story -->
        <button type="button" class="story-bubble is-owner mobile-story-create" id="openStoryComposer">
          <span class="mobile-story-cover mobile-story-create-cover">
            <span class="story-avatar">
            <span class="material-symbols-outlined">add</span>
            </span>
            <span class="mobile-story-cover-title">Partager un moment</span>
          </span>
          <span class="story-bubble-name">Ajouter</span>
        </button>

        <?php foreach ($storyGroups as $group):
          $groupJson = json_encode($group, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
          $initials = strtoupper(mb_substr((string)($group['name'] ?? 'E'), 0, 1));
          $avatarPath = !empty($group['avatar_url']) ? url('public/' . ltrim((string)$group['avatar_url'], '/')) : '';
          $firstStory = is_array($group['stories'][0] ?? null) ? $group['stories'][0] : [];
          $storyImagePath = !empty($firstStory['image_url'])
            ? url('public/' . ltrim((string)$firstStory['image_url'], '/'))
            : '';
        ?>
          <button type="button" class="story-bubble<?= !empty($group['is_owner']) ? ' is-owner' : '' ?>" data-story-group="<?= htmlspecialchars((string)$groupJson, ENT_QUOTES, 'UTF-8') ?>">
            <span class="mobile-story-cover<?= empty($group['has_unseen']) && empty($group['is_owner']) ? ' is-viewed' : '' ?>">
              <?php if ($storyImagePath !== ''): ?>
                <img class="mobile-story-background" src="<?= htmlspecialchars($storyImagePath, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
              <?php endif; ?>
              <span class="mobile-story-cover-shade"></span>
              <span class="story-avatar">
                <?php if ($avatarPath !== ''): ?>
                  <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                <?php else: ?>
                  <?= htmlspecialchars($initials) ?>
                <?php endif; ?>
              </span>
              <span class="mobile-story-cover-title"><?= htmlspecialchars((string)$group['name'], ENT_QUOTES, 'UTF-8') ?></span>
            </span>
            <span class="story-bubble-name"><?= !empty($group['is_owner']) ? 'Votre statut' : htmlspecialchars((string)$group['name'], ENT_QUOTES, 'UTF-8') ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Zone Verrouillée si privée pour non-membres -->
    <?php if ($selectedZone !== null && !$isZoneMember && ($selectedZone['visibilite'] ?? 'public') === 'prive'): ?>
      <div style="margin:1rem 0.75rem; padding:2.5rem 1.5rem; text-align:center; background:#ffffff; border-radius:18px; border:1px solid #e2e8f0;">
        <span class="material-symbols-outlined" style="font-size:42px; color:#ef4444; margin-bottom:0.75rem;">lock</span>
        <h3 style="font-size:1.15rem; font-weight:800; color:#0f172a; margin:0 0 0.5rem;">Cette zone est privée</h3>
        <p style="font-size:0.85rem; color:#64748b; margin:0 0 1.25rem;">Envoyez une demande d’accès ; un administrateur devra l’approuver.</p>
        <?php if (($zoneJoinRequestStatus ?? null) === 'en_attente'): ?>
          <p role="status" style="font-size:.85rem;color:#a15c08;font-weight:700;margin:0 0 1.25rem;">Votre demande est en attente de validation.</p>
        <?php else: ?>
          <form method="post" action="<?= $base ?>/zone/join" style="margin:0 0 1.25rem;">
            <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" style="padding:.55rem 1rem;border:0;border-radius:8px;background:#00685f;color:#fff;font-weight:700;">Demander à rejoindre</button>
          </form>
        <?php endif; ?>
        <a href="<?= $base ?>/salon" style="display:inline-block; padding:0.5rem 1rem; border-radius:8px; background:#00685f; color:#ffffff; font-weight:700; text-decoration:none; font-size:0.85rem;">Retour au Salon Général</a>
      </div>
    <?php else: ?>

      <section class="mobile-salon-feed-heading">
        <div>
          <h2>Le Salon</h2>
          <p>Échanges académiques en direct</p>
        </div>
        <span class="material-symbols-outlined" aria-hidden="true">forum</span>
      </section>

      <?php if (!$isZoneMember): ?>
        <div style="margin:0 0.75rem 1rem; padding:0.85rem 1rem; background:rgba(0,104,95,0.06); border-radius:14px; display:flex; align-items:center; justify-content:space-between; gap:0.5rem;">
          <span style="font-size:0.82rem; color:#00685f; font-weight:600;">Rejoignez cette zone pour publier.</span>
          <form method="post" action="<?= $base ?>/zone/join" style="margin:0;">
            <input type="hidden" name="zone_id" value="<?= (int)$selectedZone['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" style="background:#00685f; color:#fff; border:none; padding:4px 10px; border-radius:6px; font-weight:700; font-size:0.8rem;">Rejoindre</button>
          </form>
        </div>
      <?php endif; ?>

      <!-- Filtres Horizontaux Mobile (Tabs) -->
      <nav class="mobile-feed-tabs" aria-label="Filtres de publications">
        <a href="<?= $feedUrl(['view' => 'latest']) ?>" class="mobile-tab-pill <?= $feedView === 'latest' && !$filterType ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined" style="font-size:15px;">auto_awesome</span>
          <span>Pour toi</span>
        </a>
        <a href="<?= $feedUrl(['view' => 'popular']) ?>" class="mobile-tab-pill <?= $feedView === 'popular' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined" style="font-size:15px;">trending_up</span>
          <span>Tendances</span>
        </a>
        <a href="<?= $feedUrl(['type' => 'sondage']) ?>" class="mobile-tab-pill <?= $filterType === 'sondage' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined" style="font-size:15px;">ballot</span>
          <span>Sondages</span>
        </a>
        <a href="<?= $feedUrl(['type' => 'annonce']) ?>" class="mobile-tab-pill <?= $filterType === 'annonce' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined" style="font-size:15px;">campaign</span>
          <span>Annonces</span>
        </a>
        <a href="<?= $feedUrl(['view' => 'saved']) ?>" class="mobile-tab-pill <?= $feedView === 'saved' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined" style="font-size:15px;">bookmark</span>
          <span>Sauvegardes</span>
        </a>
      </nav>

      <?php if (!empty($activeTags)): ?>
        <nav class="mobile-topic-chips" aria-label="Sujets populaires">
          <?php foreach (array_slice($activeTags, 0, 6) as $tag): ?>
            <a href="<?= $feedUrl(['tag' => (int)$tag['id']]) ?>" class="mobile-topic-chip<?= $selectedTag !== null && (int)$selectedTag['id'] === (int)$tag['id'] ? ' is-active' : '' ?>">
              #<?= htmlspecialchars((string)$tag['nom']) ?>
            </a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>

      <!-- Flux de Publications Mobile -->
      <section class="mobile-posts-stream" id="publicationList">
        <?php if (empty($feedPosts)): ?>
          <div style="padding:2.5rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0;">
            <span class="material-symbols-outlined" style="font-size:38px; color:#94a3b8; margin-bottom:0.5rem;">forum</span>
            <p style="font-size:0.9rem; font-weight:700; color:#475569; margin:0 0 0.25rem;">Aucune publication</p>
            <span style="font-size:0.8rem; color:#94a3b8;">Soyez le premier à poster dans ce salon !</span>
          </div>
        <?php endif; ?>

        <?php foreach ($feedPosts as $post):
          $postId = (int)$post['id'];
          $postLikes = (int)($post['likes_count'] ?? 0);
          $userLiked = !empty($post['user_liked']);
          $postCommentsCount = (int)($post['comments_count'] ?? $post['commentaires_count'] ?? 0);
          $canCommentOnPost = ($post['type_publication'] ?? '') === 'discussion'
            && empty($post['commentaires_fermes']);
          $authorName = trim(($post['prenom'] ?? '') . ' ' . ($post['nom'] ?? ''));
          $attachments = $postAttachments[$postId] ?? [];
          $images = array_filter($attachments, static fn($a) => str_starts_with((string)$a['type_mime'], 'image/'));
          $files = array_filter($attachments, static fn($a) => !str_starts_with((string)$a['type_mime'], 'image/'));
          $postPinned = ($post['statut'] ?? '') === 'epingle' || !empty($post['est_epingle']);
        ?>
          <article class="mobile-post-card<?= $postPinned ? ' is-pinned' : '' ?>" id="publication-<?= $postId ?>" data-publication-card="<?= $postId ?>" data-publication-url="<?= htmlspecialchars($base . '/publication/' . $postId, ENT_QUOTES, 'UTF-8') ?>" data-live-publication-id="<?= $postId ?>" data-post-type="<?= htmlspecialchars((string)($post['type_publication'] ?? 'discussion'), ENT_QUOTES, 'UTF-8') ?>" data-comments-closed="<?= !empty($post['commentaires_fermes']) ? 'true' : 'false' ?>">
            <!-- En-tête -->
            <div class="mobile-post-header">
              <div class="mobile-post-author-wrap">
                <?= renderAvatar($post['prenom'] ?? '', $post['nom'] ?? '', $post['avatar_url'] ?? null, 38) ?>
                <div class="mobile-author-meta">
                  <div class="mobile-author-line">
                    <span class="mobile-author-name"><?= htmlspecialchars($authorName) ?></span>
                    <?= renderUserBadges(getUserBadges($post), 2) ?>
                  </div>
                  <span class="mobile-post-time">
                    <?= htmlspecialchars($formatMobileSalonDate($post['date_creation'] ?? null)) ?>
                    <?php if (!empty($post['category_name'])): ?>
                      • #<?= htmlspecialchars($post['category_name']) ?>
                    <?php endif; ?>
                  </span>
                </div>
              </div>

              <!-- Menu signalement / options -->
              <div class="mobile-post-header-actions">
                <?php if ($postPinned): ?>
                  <span class="mobile-post-pinned-label"><span class="material-symbols-outlined">push_pin</span>Épinglée</span>
                <?php endif; ?>
                <?php if (($post['type_publication'] ?? '') === 'annonce'): ?>
                  <span class="mobile-post-type-label"><span class="material-symbols-outlined">campaign</span>Annonce</span>
                <?php elseif (in_array($post['type_publication'] ?? '', ['sondage', 'question'], true)): ?>
                  <span class="mobile-post-type-label is-poll"><span class="material-symbols-outlined">ballot</span>Sondage</span>
                <?php endif; ?>
              <button type="button" class="mobile-icon-btn" style="width:30px; height:30px; background:none;" data-open-report-modal data-cible-type="publication" data-cible-id="<?= $postId ?>" data-zone-id="<?= (int)($selectedZone['id'] ?? 0) ?>" aria-label="Options">
                <span class="material-symbols-outlined" style="font-size:18px; color:#94a3b8;">more_vert</span>
              </button>
              </div>
            </div>

            <!-- Titre & Contenu -->
            <?php if (!empty($post['titre'])): ?>
              <h2 class="mobile-post-title"><?= htmlspecialchars($post['titre']) ?></h2>
            <?php endif; ?>
            <div class="mobile-post-body">
              <?= nl2br(htmlspecialchars($post['contenu'])) ?>
            </div>

            <!-- Médias / Images attachées -->
            <?php if (!empty($images)): ?>
              <div class="mobile-post-media">
                <?php foreach ($images as $img): ?>
                  <img src="<?= $base ?>/attachment/view/<?= (int)$img['id'] ?>" alt="" loading="lazy">
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($files)): ?>
              <div class="mobile-post-attachments">
                <?php foreach ($files as $file): ?>
                  <a class="mobile-post-attachment" href="<?= $base ?>/attachment/view/<?= (int)$file['id'] ?>" target="_blank" rel="noopener">
                    <span class="material-symbols-outlined"><?= str_contains((string)$file['type_mime'], 'pdf') ? 'picture_as_pdf' : 'attach_file' ?></span>
                    <span class="mobile-post-attachment-meta">
                      <strong><?= htmlspecialchars((string)$file['nom_fichier']) ?></strong>
                      <small><?= htmlspecialchars(strtoupper(pathinfo((string)$file['nom_fichier'], PATHINFO_EXTENSION) ?: 'FICHIER')) ?> · <?= number_format((int)$file['taille'] / 1048576, 1, ',', ' ') ?> Mo</small>
                    </span>
                    <span class="material-symbols-outlined mobile-post-attachment-download">download</span>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <!-- Sondage interactif mobile -->
            <?php if (!empty($pollOptions[$postId])): ?>
              <div style="background:rgba(0,104,95,0.04); border-radius:12px; padding:0.75rem; margin-bottom:0.75rem;">
                <form method="post" action="<?= $base ?>/poll/vote" style="display:flex; flex-direction:column; gap:0.4rem;">
                  <input type="hidden" name="publication_id" value="<?= $postId ?>">
                  <?php foreach ($pollOptions[$postId] as $opt): ?>
                    <button type="submit" name="option_id" value="<?= (int)$opt['id'] ?>" style="width:100%; text-align:left; padding:0.6rem 0.85rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff; font-size:0.85rem; font-weight:600; cursor:pointer;">
                      <?= htmlspecialchars($opt['texte']) ?> (<?= (int)$opt['nb_votes'] ?>)
                    </button>
                  <?php endforeach; ?>
                </form>
              </div>
            <?php endif; ?>

            <!-- Barre d'actions -->
            <div class="mobile-post-actions-bar">
              <button type="button" class="mobile-action-btn <?= $userLiked ? 'is-voted' : '' ?>" data-toggle-reaction data-target-type="publication" data-target-id="<?= $postId ?>" data-current-reaction="<?= $userLiked ? 'like' : '' ?>">
                <span class="material-symbols-outlined" style="font-size:18px; <?= $userLiked ? "font-variation-settings: 'FILL' 1; color:#ef4444;" : '' ?>">favorite</span>
                <span data-live-likes><?= $postLikes ?></span>
              </button>

              <?php if ($canCommentOnPost): ?>
                <a class="mobile-action-btn" href="<?= htmlspecialchars($base . '/publication/' . $postId, ENT_QUOTES, 'UTF-8') ?>" aria-label="Ouvrir la publication et commenter">
                  <span class="material-symbols-outlined" style="font-size:18px;">chat_bubble</span>
                  <span data-live-comment-count><?= $postCommentsCount ?></span>
                </a>
              <?php endif; ?>

              <button type="button" class="mobile-action-btn" data-toggle-save data-target-type="publication" data-target-id="<?= $postId ?>" aria-label="Sauvegarder">
                <span class="material-symbols-outlined" style="font-size:18px;">bookmark</span>
              </button>

              <button type="button" class="mobile-action-btn" onclick="navigator.share ? navigator.share({title: 'EPI Tchach', url: '<?= $base ?>/publication/<?= $postId ?>'}) : prompt('Lien de la publication :', '<?= $base ?>/publication/<?= $postId ?>')" aria-label="Partager">
                <span class="material-symbols-outlined" style="font-size:18px;">share</span>
              </button>
            </div>
          </article>
        <?php endforeach; ?>
      </section>

    <?php endif; ?>
  </main>

  <?php if ($isZoneMember): ?>
    <button type="button" class="mobile-floating-post" data-open-create-post-modal aria-label="Créer une publication">
      <span class="material-symbols-outlined" aria-hidden="true">add</span>
      <span>Publier</span>
    </button>
  <?php endif; ?>

  <!-- Tiroir de discussion & commentaires (Drawer bottom-sheet sur mobile) -->
  <aside id="discussionDrawer" class="campus-discussion-drawer" hidden aria-hidden="true">
    <div class="drawer-header">
      <div class="drawer-title-wrap">
        <span class="material-symbols-outlined">forum</span>
        <h3>Commentaires</h3>
      </div>
      <button type="button" class="drawer-close-btn" id="closeDiscussionDrawer" aria-label="Fermer">✕</button>
    </div>
    <div class="drawer-body">
      <div id="drawerPostContent" class="drawer-post-summary"></div>
      <div id="drawerPinnedCommentContainer" class="drawer-pinned-container" hidden></div>
      <div class="drawer-comments-heading"><span id="drawerCommentsCount">0 commentaire</span></div>
      <div id="drawerCommentsList" class="drawer-comments-list"></div>
    </div>
    <div class="drawer-footer">
      <form id="drawerCommentForm" action="<?= $base ?>/comment/create" method="post" enctype="multipart/form-data">
        <input type="hidden" name="ajax" value="1">
        <input type="hidden" name="publication_id" id="drawerPublicationId" value="">
        <div class="drawer-input-row">
          <input type="text" name="contenu" id="drawerCommentInput" placeholder="Écrire une réponse..." required autocomplete="off">
          <button type="submit" class="drawer-send-btn" aria-label="Envoyer"><span class="material-symbols-outlined">send</span></button>
        </div>
      </form>
    </div>
  </aside>

  <!-- Navigation latérale mobile -->
  <?php include ROOT_PATH . '/resources/views/smartphone/partials/mobile-nav.php'; ?>

  <!-- Modales universelles -->
  <?php include ROOT_PATH . '/resources/views/desktop/partials/post-composer-modal.php'; ?>
  <?php include ROOT_PATH . '/resources/views/desktop/partials/create-zone-modal.php'; ?>
  <?php include ROOT_PATH . '/resources/views/desktop/partials/invite-zone-modal.php'; ?>
  <?php include ROOT_PATH . '/resources/views/desktop/partials/report-modal.php'; ?>

  <!-- Dialog Story -->
  <dialog class="story-composer-dialog" id="storyComposerDialog" aria-labelledby="storyComposerTitle">
    <form action="<?= $base ?>/stories/create" method="post" enctype="multipart/form-data" class="story-composer-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($storyCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <button type="button" class="story-dialog-close" data-close-story-dialog aria-label="Fermer">✕</button>
      <h2 id="storyComposerTitle">Créer une story</h2>
      <p>Visible 24 h sur le campus.</p>
      <textarea id="storyText" name="texte" maxlength="300" rows="3" placeholder="Quoi de neuf ?"></textarea>
      <input id="storyImage" name="image" type="file" accept="image/*">
      <button type="submit" class="story-submit-button">Publier</button>
    </form>
  </dialog>

  <dialog class="story-viewer-dialog" id="storyViewerDialog" aria-label="Visionneuse de stories">
    <div class="story-viewer">
      <div class="story-progress-segments" id="storyProgress" aria-hidden="true"></div>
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
              <span class="story-viewer-dot" aria-hidden="true">·</span>
              <span class="story-viewer-time" id="storyViewerTime"></span>
            </div>
          </div>
        </div>
        <div class="mobile-story-viewer-controls">
          <button type="button" class="story-viewer-control" id="btn-toggle-play" aria-label="Mettre en pause la story" aria-pressed="false">
            <span class="material-symbols-outlined" id="play-pause-icon">pause</span>
          </button>
          <button type="button" class="story-viewer-close-btn" data-close-story-dialog aria-label="Fermer la story">×</button>
        </div>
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

  <script src="<?= $asset ?>/js/desktop/stories.js?v=<?= time() ?>" defer></script>
  <script src="<?= $asset ?>/js/desktop/salon.js?v=<?= time() ?>"></script>
  <script src="<?= $asset ?>/js/feedback.js" defer></script>
</body>
</html>
