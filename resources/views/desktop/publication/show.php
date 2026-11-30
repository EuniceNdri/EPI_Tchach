<?php
if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

/**
 * @var string|null $pageBase
 * @var string|null $pageAsset
 * @var array $publication
 * @var array $comments
 * @var array $publicationAttachments
 * @var array $pollOptions
 * @var int $unreadMessagesCount
 * @var int $unreadCount
 */
$pageBase = $pageBase ?? ($baseUrl ?? '');
$base = is_string($pageBase) ? $pageBase : '';
$pageAsset = $pageAsset ?? ($assetBase ?? ($base . '/public/assets'));
$asset = is_string($pageAsset) ? $pageAsset : ($base . '/public/assets');
$publication = is_array($publication ?? null) ? $publication : [];
$comments = is_array($comments ?? null) ? $comments : [];
$publicationAttachments = is_array($publicationAttachments ?? null) ? $publicationAttachments : [];
$pollOptions = is_array($pollOptions ?? null) ? $pollOptions : [];
$unreadMessagesCount = (int)($unreadMessagesCount ?? 0);
$unreadCount = (int)($unreadCount ?? 0);
$currentUserId = (int)($_SESSION['user_id'] ?? 0);

$authorName = trim((string)($publication['prenom'] ?? '') . ' ' . (string)($publication['nom'] ?? ''));
$authorAvatar = !empty($publication['avatar_url'])
    ? (string)$publication['avatar_url']
    : '';
$currentAvatar = !empty($_SESSION['user_avatar'])
    ? (string)$_SESSION['user_avatar']
    : '';
$commentCount = count($comments);
$roleLabels = [
    'etudiant' => 'Étudiant',
    'professeur' => 'Professeur',
    'moderateur' => 'Modérateur',
    'delegue_general' => 'Délégué général',
    'administrateur' => 'Administrateur',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars((string)($publication['titre'] ?? 'Publication'), ENT_QUOTES, 'UTF-8') ?> · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($asset) ?>/images/logo_epi.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/community-shell.css">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/salon.css?v=<?= (int)filemtime(ROOT_PATH . '/public/assets/css/desktop/salon.css') ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/feedback.css">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/publication.css?v=<?= (int)filemtime(ROOT_PATH . '/public/assets/css/desktop/publication.css') ?>">
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body class="community-shell community-salon publication-detail-page" data-base-url="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>" data-publication-id="<?= (int)$publication['id'] ?>">
  <?php include ROOT_PATH . '/resources/views/partials/theme-toggle.php'; ?>
  <?php include ROOT_PATH . '/resources/views/partials/feedback-toast.php'; ?>
  <div class="tricolor-bar"></div>
  <header class="epi-topbar">
    <div class="epi-topbar-inner">
      <div class="epi-topbar-left">
        <a class="mobile-page-nav mobile-back-button" href="<?= htmlspecialchars($base) ?>/salon" data-history-back aria-label="Retour" title="Retour">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/><path d="M9 12h12"/></svg>
        </a>
        <a class="epi-brand" href="<?= htmlspecialchars($base) ?>/salon" aria-label="Accueil EPI Tchach">
          <div class="epi-brand-icon"><img src="<?= htmlspecialchars($asset) ?>/images/logo.jpeg" alt="EPI"></div>
          <span class="epi-brand-title">EPI <span class="accent">Tchach</span></span>
        </a>
        <a class="epi-community-pill" href="<?= htmlspecialchars($base) ?>/salon">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          <span>Accueil</span>
        </a>
      </div>
      <div class="epi-topbar-center">
        <div class="epi-search-box">
          <span class="epi-search-icon" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          </span>
          <input type="search" class="epi-search-input" placeholder="Rechercher des publications ou des profils..." aria-label="Rechercher des publications ou des profils" autocomplete="off">
        </div>
      </div>
      <div class="epi-topbar-right">
        <a href="<?= htmlspecialchars($base) ?>/messages" class="epi-icon-action" title="Messagerie" aria-label="Messagerie">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
          <?php if ($unreadMessagesCount > 0): ?><span class="epi-badge-count"><?= $unreadMessagesCount > 99 ? '99+' : (int)$unreadMessagesCount ?></span><?php endif; ?>
        </a>
        <a class="epi-create-post-btn" href="<?= htmlspecialchars($base) ?>/salon?compose=1" aria-label="Créer une publication">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          <span>Créer</span>
        </a>
        <a href="<?= htmlspecialchars($base) ?>/notifications" class="epi-icon-action epi-notif-action" title="Notifications" aria-label="Notifications">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <?php if ($unreadCount > 0): ?><span class="epi-badge-count"><?= (int)$unreadCount ?></span><?php endif; ?>
        </a>
        <div class="epi-user-menu-wrapper">
          <button type="button" class="epi-profile-pill" id="userMenuToggle" aria-label="Menu du profil utilisateur" aria-expanded="false">
            <?= renderAvatar((string)($_SESSION['user_prenom'] ?? 'M'), (string)($_SESSION['user_nom'] ?? ''), (string)($_SESSION['user_avatar'] ?? null), 36, true) ?>
            <div class="epi-profile-info">
              <span class="epi-profile-name"><?= htmlspecialchars($_SESSION['user_prenom'] ?? 'Membre') ?></span>
              <span class="epi-profile-role"><?= htmlspecialchars($roleLabels[$_SESSION['user_role'] ?? 'etudiant'] ?? 'Étudiant') ?></span>
            </div>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="epi-user-dropdown" id="userMenuDropdown" hidden>
            <div class="epi-dropdown-header">
              <strong><?= htmlspecialchars(($_SESSION['user_prenom'] ?? '') . ' ' . ($_SESSION['user_nom'] ?? '')) ?></strong>
              <small><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></small>
            </div>
            <a href="<?= htmlspecialchars($base) ?>/profile" class="epi-dropdown-item">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><span>Mon profil</span>
            </a>
            <a href="<?= htmlspecialchars($base) ?>/salon?view=saved" class="epi-dropdown-item">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg><span>Mes sauvegardes</span>
            </a>
            <?php if (strtolower((string)($_SESSION['user_role'] ?? '')) === 'administrateur'): ?>
              <a href="<?= htmlspecialchars($base) ?>/admin" class="epi-dropdown-item" style="color:var(--community-orange);">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg><span>Panneau Admin</span>
              </a>
            <?php endif; ?>
            <div class="epi-dropdown-divider"></div>
            <a href="<?= htmlspecialchars($base) ?>/logout" class="epi-dropdown-item epi-logout-item">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg><span>Déconnexion</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Layout Harmonisé avec Sidebar Unifiée -->
  <div class="epi-salon-grid has-rightbar">
    <?php 
      $activeNav = 'salon';
      include ROOT_PATH . '/resources/views/desktop/partials/desktop-sidebar.php'; 
    ?>

    <main class="publication-detail-layout">
    <section class="publication-detail-main" aria-label="Publication et commentaires">
      <article class="epi-post-card publication-full-card" data-live-publication-id="<?= (int)$publication['id'] ?>">
        <div class="epi-card-header">
          <div class="epi-card-meta">
            <a class="epi-salon-tag" href="<?= htmlspecialchars($base) ?>/salon?category=<?= (int)$publication['categorie_id'] ?>">
              <span>s/<?= htmlspecialchars((string)$publication['category_name']) ?></span>
            </a>
            <span>•</span>
            <span class="epi-author-badge">Posté par <?= htmlspecialchars($authorName) ?></span>
            <?= renderUserBadges(getUserBadges($publication), 2) ?>
            <span>•</span>
            <time datetime="<?= htmlspecialchars((string)$publication['date_creation']) ?>"><?= htmlspecialchars(date('d/m/Y à H:i', strtotime((string)$publication['date_creation']))) ?></time>
          </div>
          <?php if ($publication['statut'] === 'epingle' || !empty($publication['est_epingle'])): ?><span class="epi-status-pill is-pinned">📌 Épinglée</span><?php endif; ?>
          <?php if ($publication['statut'] === 'resolu'): ?><span class="epi-status-pill is-solved">✓ Résolue</span><?php endif; ?>
        </div>
        <div class="publication-detail-author" style="display:flex; align-items:center; gap:0.75rem; margin-bottom:1rem;">
          <?= renderAvatar((string)($publication['prenom'] ?? ''), (string)($publication['nom'] ?? ''), (string)($publication['avatar_url'] ?? null), 46) ?>
          <div>
            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
              <strong style="font-size:1.05rem;"><?= htmlspecialchars($authorName) ?></strong>
              <?= renderUserBadges(getUserBadges($publication), 2) ?>
            </div>
            <span style="font-size:0.83rem; color:var(--community-muted);"><?= htmlspecialchars((string)$publication['zone_name']) ?> · <?= htmlspecialchars((string)$publication['category_name']) ?></span>
          </div>
        </div>
        <h1 class="epi-post-title publication-detail-title"><?= htmlspecialchars((string)$publication['titre']) ?></h1>
        <div class="epi-post-body publication-detail-body"><?= nl2br(htmlspecialchars((string)$publication['contenu'])) ?></div>
        <?php if ($publicationTags || $publicationMentions): ?>
          <div class="epi-post-metadata">
            <?php foreach ($publicationTags as $postTag): ?>
              <a class="epi-post-metadata-chip" href="<?= htmlspecialchars($base) ?>/salon?tag=<?= (int)$postTag['id'] ?>">#<?= htmlspecialchars((string)$postTag['nom']) ?></a>
            <?php endforeach; ?>
            <?php if ($publicationMentions): ?>
              <span class="epi-post-metadata-label">Avec</span>
              <?php foreach ($publicationMentions as $mentionedPerson): ?>
                <span class="epi-post-metadata-chip"><?= htmlspecialchars(trim((string)$mentionedPerson['prenom'] . ' ' . (string)$mentionedPerson['nom'])) ?></span>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if ($publicationAttachments): ?>
          <?php
            $showImages = [];
            $showFiles = [];
            foreach ($publicationAttachments as $att) {
              if (str_starts_with((string)$att['type_mime'], 'image/')) {
                $showImages[] = $att;
              } else {
                $showFiles[] = $att;
              }
            }
          ?>
          
          <?php if (!empty($showImages)): ?>
            <?php $imgCount = count($showImages); ?>
            <?php if ($imgCount === 1): ?>
              <div class="campus-post-image-hero">
                <a href="<?= htmlspecialchars($base) ?>/attachment/view/<?= (int)$showImages[0]['id'] ?>" class="campus-image-lightbox-link" target="_blank" rel="noopener">
                  <img src="<?= htmlspecialchars($base) ?>/attachment/view/<?= (int)$showImages[0]['id'] ?>" alt="<?= htmlspecialchars((string)$showImages[0]['nom_fichier']) ?>" loading="lazy" class="campus-single-image" />
                  <span class="campus-image-zoom-overlay">
                    <span class="material-symbols-outlined">zoom_in</span>
                  </span>
                </a>
              </div>
            <?php else: ?>
              <div class="campus-post-images-gallery <?= $imgCount === 2 ? 'is-grid-2' : 'is-grid-multi' ?>">
                <?php foreach ($showImages as $idx => $imgAtt): ?>
                  <a href="<?= htmlspecialchars($base) ?>/attachment/view/<?= (int)$imgAtt['id'] ?>" class="campus-post-image-item" target="_blank" rel="noopener">
                    <img src="<?= htmlspecialchars($base) ?>/attachment/view/<?= (int)$imgAtt['id'] ?>" alt="<?= htmlspecialchars((string)$imgAtt['nom_fichier']) ?>" loading="lazy" />
                    <span class="campus-image-zoom-overlay">
                      <span class="material-symbols-outlined">zoom_in</span>
                    </span>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <?php if (!empty($showFiles)): ?>
            <div class="campus-post-files-list">
              <?php foreach ($showFiles as $fileAtt): ?>
                <?php 
                  $ext = strtoupper(pathinfo((string)$fileAtt['nom_fichier'], PATHINFO_EXTENSION) ?: 'DOC');
                  $sizeMo = number_format((int)$fileAtt['taille'] / 1048576, 2, ',', ' ') . ' Mo';
                ?>
                <div class="campus-file-attachment-card">
                  <div class="campus-file-ext-icon"><?= htmlspecialchars($ext) ?></div>
                  <div class="campus-file-info">
                    <span class="campus-file-name" title="<?= htmlspecialchars((string)$fileAtt['nom_fichier']) ?>"><?= htmlspecialchars((string)$fileAtt['nom_fichier']) ?></span>
                    <span class="campus-file-meta"><?= $sizeMo ?></span>
                  </div>
                  <a href="<?= htmlspecialchars($base) ?>/attachment/download/<?= (int)$fileAtt['id'] ?>" class="campus-doc-btn" download>
                    <span class="material-symbols-outlined">download</span>
                    <span>Télécharger</span>
                  </a>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($publication['type_publication']) && ($publication['type_publication'] === 'question' || $publication['type_publication'] === 'sondage') && !empty($pollOptions)): ?>
          <?php
            $pollTotal = array_sum(array_map(static fn ($option): int => (int)($option['votes'] ?? 0), $pollOptions));
            $hasVoted = (bool)array_filter($pollOptions, static fn ($option): bool => !empty($option['user_voted']));
          ?>
          <div class="campus-poll-box" style="margin: 1.5rem 0;">
            <form class="poll-form publication-detail-poll" action="<?= htmlspecialchars($base) ?>/publication/vote" method="post">
              <div class="campus-poll-header">
                <div class="campus-poll-title-wrap">
                  <span class="material-symbols-outlined campus-poll-icon">poll</span>
                  <span class="campus-poll-badge-state <?= $hasVoted ? 'is-voted' : 'is-open' ?>">
                    <?= $hasVoted ? '✓ Vote enregistré' : 'Sondage ouvert' ?>
                  </span>
                </div>
                <span class="campus-poll-total-votes">
                  <strong><?= $pollTotal ?></strong> vote<?= $pollTotal > 1 ? 's' : '' ?> au total
                </span>
              </div>

              <fieldset class="campus-poll-fieldset <?= $hasVoted ? 'poll-has-voted' : '' ?>">
                <?php foreach ($pollOptions as $option): ?>
                  <?php 
                    $percent = $pollTotal ? (int)round((int)$option['votes'] / $pollTotal * 100) : 0;
                    $isUserChoice = (bool)$option['user_voted'];
                  ?>
                  <label class="campus-poll-choice <?= $isUserChoice ? 'is-selected-choice' : '' ?>">
                    <input type="radio" name="option_id" value="<?= (int)$option['id'] ?>" <?= $isUserChoice ? 'checked' : '' ?> required>
                    <div class="campus-poll-bar" style="--vote-percent: <?= $percent ?>%">
                      <div class="campus-poll-label-group">
                        <span class="campus-poll-radio-dot"></span>
                        <span class="campus-poll-label"><?= htmlspecialchars((string)$option['texte']) ?></span>
                        <?php if ($isUserChoice): ?>
                          <span class="campus-poll-my-vote">✓ Votre choix</span>
                        <?php endif; ?>
                      </div>
                      <div class="campus-poll-stats-pill">
                        <strong><?= $percent ?>%</strong>
                        <span>(<?= (int)$option['votes'] ?>)</span>
                      </div>
                    </div>
                  </label>
                <?php endforeach; ?>
              </fieldset>
              <input type="hidden" name="publication_id" value="<?= (int)$publication['id'] ?>">
              <div class="campus-poll-actions" style="margin-top:0.8rem;">
                <button class="campus-poll-btn <?= $hasVoted ? 'has-voted-btn' : 'btn-vote-now' ?>" type="submit">
                  <span class="material-symbols-outlined"><?= $hasVoted ? 'edit' : 'how_to_vote' ?></span>
                  <span><?= $hasVoted ? 'Modifier mon vote' : 'Voter maintenant' ?></span>
                </button>
                <span class="poll-feedback" role="status" aria-live="polite"></span>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <div class="epi-card-actions publication-detail-actions">
          <div class="epi-vote-capsule epi-reaction-container">
            <div class="epi-reaction-picker" role="toolbar" aria-label="Choisir une réaction">
              <button type="button" class="epi-reaction-option" data-reaction-type="like" title="J'aime"><span class="emoji-icon">👍</span><span class="reaction-label">J'aime</span></button>
              <button type="button" class="epi-reaction-option" data-reaction-type="jadore" title="J'adore"><span class="emoji-icon">❤️</span><span class="reaction-label">J'adore</span></button>
              <button type="button" class="epi-reaction-option" data-reaction-type="utile" title="Utile"><span class="emoji-icon">💡</span><span class="reaction-label">Utile</span></button>
              <button type="button" class="epi-reaction-option" data-reaction-type="haha" title="Haha"><span class="emoji-icon">😂</span><span class="reaction-label">Haha</span></button>
              <button type="button" class="epi-reaction-option" data-reaction-type="wouah" title="Wouah"><span class="emoji-icon">😮</span><span class="reaction-label">Wouah</span></button>
              <button type="button" class="epi-reaction-option" data-reaction-type="triste" title="Triste"><span class="emoji-icon">😢</span><span class="reaction-label">Triste</span></button>
            </div>
            <button type="button" class="epi-vote-btn upvote <?= !empty($publication['user_liked']) ? 'is-voted' : '' ?> <?= !empty($publication['user_reaction']) ? 'is-reacted-' . htmlspecialchars((string)$publication['user_reaction']) : '' ?>"
              data-toggle-reaction data-target-type="publication" data-target-id="<?= (int)$publication['id'] ?>"
              data-current-reaction="<?= htmlspecialchars((string)($publication['user_reaction'] ?? '')) ?>"
              aria-label="Aimer la publication" aria-pressed="<?= !empty($publication['user_liked']) ? 'true' : 'false' ?>">
              <span class="epi-btn-reaction-icon">
                <?php
                $uReact = (string)($publication['user_reaction'] ?? '');
                if ($uReact === 'jadore') echo '❤️';
                elseif ($uReact === 'utile') echo '💡';
                elseif ($uReact === 'haha') echo '😂';
                elseif ($uReact === 'wouah') echo '😮';
                elseif ($uReact === 'triste') echo '😢';
                elseif ($uReact === 'like') echo '👍';
                else echo '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg>';
                ?>
              </span>
            </button>
            <span class="epi-vote-count publication-like-count" data-live-likes><?= (int)$publication['likes_count'] ?></span>
            <button type="button" class="epi-vote-btn downvote" aria-label="Vote bas">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
          </div>
          <a class="epi-pill-btn post-discussion-button publication-comment-count" href="#publicationCommentsTitle" aria-label="Commentaires" title="Commentaires">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-.9 1.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg>
            <span><span data-live-comment-count><?= $commentCount ?></span><span class="epi-action-label" data-live-comment-label> commentaire<?= $commentCount === 1 ? '' : 's' ?></span></span>
          </a>
          <button type="button" class="epi-pill-btn epi-share-btn" data-share-url="<?= htmlspecialchars($base) ?>/publication/<?= (int)$publication['id'] ?>" aria-label="Partager" title="Partager">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
            <span>Partager</span>
          </button>
          <form class="publication-save-form" action="<?= htmlspecialchars($base) ?>/salon/save" method="post">
            <input type="hidden" name="target_type" value="publication">
            <input type="hidden" name="target_id" value="<?= (int)$publication['id'] ?>">
            <input type="hidden" name="return_page" value="publication">
            <input type="hidden" name="return_publication_id" value="<?= (int)$publication['id'] ?>">
            <button type="submit" class="epi-pill-btn epi-save-post-btn <?= !empty($publication['saved_id']) ? 'is-saved' : '' ?>" aria-label="<?= !empty($publication['saved_id']) ? 'Retirer des sauvegardes' : 'Sauvegarder' ?>" title="<?= !empty($publication['saved_id']) ? 'Retirer des sauvegardes' : 'Sauvegarder' ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= !empty($publication['saved_id']) ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
              <span><?= !empty($publication['saved_id']) ? 'Sauvegardé' : 'Sauvegarder' ?></span>
            </button>
          </form>

          <button type="button" class="epi-pill-btn btn-report-trigger" 
            data-report-type="publication" 
            data-report-id="<?= (int)$publication['id'] ?>" 
            data-report-zone="<?= (int)($publication['zone_id'] ?? 0) ?>" 
            data-report-title="<?= htmlspecialchars($publication['titre'] ?? 'Publication', ENT_QUOTES, 'UTF-8') ?>"
            aria-label="Signaler" title="Signaler cette publication" style="color:#ef4444; border-color:rgba(239,68,68,0.25); background:rgba(239,68,68,0.06); margin-left:auto;">
            <span class="material-symbols-outlined" style="font-size:16px; color:#ef4444;">flag</span>
            <span style="color:#ef4444; font-weight:600;">Signaler</span>
          </button>
        </div>
      </article>

      <section class="publication-comments-section" data-live-publication-id="<?= (int)$publication['id'] ?>" aria-labelledby="publicationCommentsTitle">
        <div class="publication-comments-heading">
          <h2 id="publicationCommentsTitle">Commentaires <span data-live-comment-count><?= $commentCount ?></span></h2>
          <span>La conversation continue ici</span>
        </div>

        <?php if (!(bool)$publication['commentaires_fermes']): ?>
          <form class="discussion-comment-form publication-comment-form" action="<?= htmlspecialchars($base) ?>/comment/create" method="post">
            <input type="hidden" name="ajax" value="1">
            <input type="hidden" name="publication_id" value="<?= (int)$publication['id'] ?>">
            <div class="publication-comment-input-avatar">
              <?= renderAvatar((string)($_SESSION['user_prenom'] ?? 'M'), (string)($_SESSION['user_nom'] ?? ''), (string)($_SESSION['user_avatar'] ?? null), 36) ?>
            </div>
            <div class="publication-comment-editor">
              <label class="sr-only" for="publicationCommentContent">Votre commentaire</label>
              <textarea class="epi-form-control" id="publicationCommentContent" name="contenu" maxlength="5000" required placeholder="Ajouter un commentaire…"></textarea>
              <div><span class="discussion-form-feedback" role="status" aria-live="polite"></span><button class="epi-btn-submit" type="submit">Commenter</button></div>
            </div>
          </form>
        <?php else: ?>
          <p class="publication-comments-closed">Les commentaires sont fermés pour cette publication.</p>
        <?php endif; ?>

        <?php if (!$comments): ?>
          <div class="publication-no-comments">
            <span>💬</span>
            <strong><?= (bool)$publication['commentaires_fermes'] ? 'Aucun commentaire' : 'Pas encore de commentaire' ?></strong>
            <p><?= (bool)$publication['commentaires_fermes']
              ? 'Les commentaires sont fermés pour cette publication.'
              : 'Soyez la première personne à répondre à cette publication.' ?></p>
          </div>
        <?php else: ?>
          <div class="publication-comment-list">
            <?php foreach ($comments as $comment): ?>
              <?php
                $commentAvatar = !empty($comment['avatar_url']) ? url('public/' . ltrim((string)$comment['avatar_url'], '/')) : '';
                $commentName = trim((string)$comment['prenom'] . ' ' . (string)$comment['nom']);
              ?>
              <article class="publication-comment<?= !empty($comment['est_solution']) ? ' is-solution' : '' ?><?= $comment['parent_comment_id'] !== null ? ' is-reply' : '' ?>"
                data-live-comment-id="<?= (int)$comment['id'] ?>"
                data-parent-comment-id="<?= $comment['parent_comment_id'] !== null ? (int)$comment['parent_comment_id'] : '' ?>">
                <div class="publication-comment-avatar">
                  <?= renderAvatar((string)($comment['prenom'] ?? 'M'), (string)($comment['nom'] ?? ''), (string)($comment['avatar_url'] ?? null), 36) ?>
                </div>
                <div class="publication-comment-content">
                  <div class="publication-comment-meta" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                    <strong><?= htmlspecialchars($commentName) ?></strong>
                    <?= renderUserBadges(getUserBadges($comment), 1) ?>
                    <time datetime="<?= htmlspecialchars((string)$comment['date_creation']) ?>"><?= htmlspecialchars(date('d/m/Y à H:i', strtotime((string)$comment['date_creation']))) ?></time>
                    <?php if (!empty($comment['est_epingle'])): ?><span class="epi-status-pill is-pinned">📌 Épinglé</span><?php endif; ?>
                    <?php if (!empty($comment['est_solution'])): ?><span class="epi-status-pill is-solved">✓ Solution</span><?php endif; ?>
                  </div>
                  <p><?= nl2br(htmlspecialchars((string)$comment['contenu'])) ?></p>
                  <?php foreach ($commentAttachments[(int)$comment['id']] ?? [] as $attachment): ?>
                    <?php if (str_starts_with((string)$attachment['type_mime'], 'image/')): ?>
                      <a class="publication-comment-attachment-image" href="<?= htmlspecialchars($base) ?>/attachment/view/<?= (int)$attachment['id'] ?>" target="_blank" rel="noopener"><img src="<?= htmlspecialchars($base) ?>/attachment/view/<?= (int)$attachment['id'] ?>" alt="<?= htmlspecialchars((string)$attachment['nom_fichier']) ?>"></a>
                    <?php else: ?>
                      <a class="epi-pill-btn publication-comment-attachment-file" href="<?= htmlspecialchars($base) ?>/attachment/download/<?= (int)$attachment['id'] ?>">📎 <?= htmlspecialchars((string)$attachment['nom_fichier']) ?></a>
                    <?php endif; ?>
                  <?php endforeach; ?>
                  <div class="publication-comment-actions">
                    <button type="button" class="epi-pill-btn <?= !empty($comment['user_liked']) ? 'is-voted' : '' ?>" data-toggle-reaction data-target-type="commentaire" data-target-id="<?= (int)$comment['id'] ?>" aria-pressed="<?= !empty($comment['user_liked']) ? 'true' : 'false' ?>">
                      <?= !empty($comment['user_liked']) ? '♥ Aimé' : '♡ J’aime' ?> · <span data-live-comment-likes><?= (int)$comment['likes_count'] ?></span>
                    </button>
                    <?php if (!(bool)$publication['commentaires_fermes']): ?>
                      <button type="button" class="epi-pill-btn publication-reply-toggle" aria-expanded="false">↩ Répondre</button>
                    <?php endif; ?>
                    <button type="button" class="epi-pill-btn btn-report-trigger" 
                      data-report-type="commentaire" 
                      data-report-id="<?= (int)$comment['id'] ?>" 
                      data-report-zone="<?= (int)($publication['zone_id'] ?? 0) ?>" 
                      data-report-title="<?= htmlspecialchars($commentName, ENT_QUOTES, 'UTF-8') ?>"
                      aria-label="Signaler" title="Signaler ce commentaire" style="margin-left:auto; color:#ef4444; background:rgba(239,68,68,0.06);">
                      <span class="material-symbols-outlined" style="font-size:14px; color:#ef4444;">flag</span>
                      <span style="color:#ef4444;">Signaler</span>
                    </button>
                  </div>
                  <?php if (!(bool)$publication['commentaires_fermes']): ?>
                    <form class="discussion-comment-form publication-reply-form" action="<?= htmlspecialchars($base) ?>/comment/create" method="post" hidden>
                      <input type="hidden" name="ajax" value="1">
                      <input type="hidden" name="publication_id" value="<?= (int)$publication['id'] ?>">
                      <input type="hidden" name="parent_comment_id" value="<?= (int)$comment['id'] ?>">
                      <label class="sr-only" for="replyContent<?= (int)$comment['id'] ?>">Votre réponse à <?= htmlspecialchars($commentName) ?></label>
                      <textarea class="epi-form-control" id="replyContent<?= (int)$comment['id'] ?>" name="contenu" maxlength="5000" required placeholder="Répondre à <?= htmlspecialchars($comment['prenom']) ?>…"></textarea>
                      <div>
                        <span class="discussion-form-feedback" role="status" aria-live="polite"></span>
                        <button class="epi-btn-submit" type="submit">Répondre</button>
                      </div>
                    </form>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </section>
    <aside class="publication-detail-sidebar">
      <div class="publication-sidebar-card">
        <span class="publication-sidebar-kicker">Fil public</span>
        <h2>Visible par tous</h2>
        <p>Catégorie : <strong><?= htmlspecialchars((string)$publication['category_name']) ?></strong>.</p>
        <a class="epi-pill-btn" href="<?= htmlspecialchars($base) ?>/salon">Retour au fil public</a>
      </div>
      <div class="publication-sidebar-card publication-sidebar-guidelines">
        <strong>Gardons la discussion constructive</strong>
        <p>Échangez avec respect et restez dans le sujet.</p>
      </div>
    </aside>
  </main>
  </div><!-- /.epi-salon-grid -->
  <?php include ROOT_PATH . '/resources/views/desktop/partials/report-modal.php'; ?>
  <script src="<?= htmlspecialchars($asset) ?>/js/desktop/salon.js?v=<?= (int)filemtime(ROOT_PATH . '/public/assets/js/desktop/salon.js') ?>"></script>
  <script src="<?= htmlspecialchars($asset) ?>/js/feedback.js" defer></script>
</body>
</html>
