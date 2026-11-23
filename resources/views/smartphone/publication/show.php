<?php
if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

/**
 * resources/views/smartphone/publication/show.php
 * Vue mobile dédiée pour l'affichage détaillé d'une publication et de ses commentaires.
 */
$pageBase = $pageBase ?? ($baseUrl ?? '');
$base = is_string($pageBase) ? $pageBase : '';
$pageAsset = $pageAsset ?? ($assetBase ?? ($base . '/public/assets'));
$asset = is_string($pageAsset) ? $pageAsset : ($base . '/public/assets');
$publication = is_array($publication ?? null) ? $publication : [];
$comments = is_array($comments ?? null) ? $comments : [];
$publicationAttachments = is_array($publicationAttachments ?? null) ? $publicationAttachments : [];
$commentAttachments = is_array($commentAttachments ?? null) ? $commentAttachments : [];
$pollOptions = is_array($pollOptions ?? null) ? $pollOptions : [];
$unreadMessagesCount = (int)($unreadMessagesCount ?? 0);
$unreadCount = (int)($unreadCount ?? 0);
$currentUserId = (int)($_SESSION['user_id'] ?? 0);

$authorName = trim((string)($publication['prenom'] ?? '') . ' ' . (string)($publication['nom'] ?? ''));
$authorAvatar = !empty($publication['avatar_url']) ? (string)$publication['avatar_url'] : null;
$commentCount = count($comments);

$images = array_filter($publicationAttachments, static fn($a) => str_starts_with((string)$a['type_mime'], 'image/'));
$otherFiles = array_filter($publicationAttachments, static fn($a) => !str_starts_with((string)$a['type_mime'], 'image/'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars((string)($publication['titre'] ?? 'Publication'), ENT_QUOTES, 'UTF-8') ?> · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($asset) ?>/images/logo_epi.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/community-shell.css">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/smartphone/app-shell.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/smartphone/salon.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/feedback.css">
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body class="mobile-app community-shell" data-base-url="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>">
  <?php include ROOT_PATH . '/resources/views/partials/feedback-toast.php'; ?>

  <!-- Topbar Mobile avec bouton retour -->
  <header class="mobile-topbar">
    <div style="display:flex; align-items:center; gap:0.5rem;">
      <a href="<?= htmlspecialchars($base) ?>/salon" class="mobile-icon-btn" aria-label="Retour au salon">
        <span class="material-symbols-outlined">arrow_back</span>
      </a>
      <span style="font-family:'Plus Jakarta Sans', sans-serif; font-weight:800; font-size:1.05rem; color:#00685f;">Discussion</span>
    </div>
    <div class="mobile-topbar-actions">
      <button type="button" class="mobile-icon-btn" onclick="navigator.share ? navigator.share({title: document.title, url: window.location.href}) : prompt('Lien :', window.location.href)" aria-label="Partager">
        <span class="material-symbols-outlined" style="font-size:20px;">share</span>
      </button>
    </div>
  </header>

  <main style="padding:0.75rem 0.75rem 5rem;">
    <!-- Carte de la publication -->
    <article class="mobile-post-card" style="box-shadow:0 4px 14px rgba(0,0,0,0.05); margin-bottom:1rem;">
      <!-- Auteur & Métadonnées -->
      <div class="mobile-post-header">
        <div class="mobile-post-author-wrap">
          <?= renderAvatar((string)($publication['prenom'] ?? ''), (string)($publication['nom'] ?? ''), $authorAvatar, 42) ?>
          <div class="mobile-author-meta">
            <div class="mobile-author-line">
              <span class="mobile-author-name"><?= htmlspecialchars($authorName) ?></span>
              <?= renderUserBadges(getUserBadges($publication), 2) ?>
            </div>
            <span class="mobile-post-time">
              <?= htmlspecialchars(date('d/m/Y à H:i', strtotime((string)$publication['date_creation']))) ?>
              <?php if (!empty($publication['category_name'])): ?>
                • #<?= htmlspecialchars((string)$publication['category_name']) ?>
              <?php endif; ?>
            </span>
          </div>
        </div>
      </div>

      <!-- Titre et Contenu -->
      <?php if (!empty($publication['titre'])): ?>
        <h1 class="mobile-post-title" style="font-size:1.15rem; margin-bottom:0.6rem;"><?= htmlspecialchars((string)$publication['titre']) ?></h1>
      <?php endif; ?>
      <div class="mobile-post-body" style="font-size:0.95rem; line-height:1.55;">
        <?= nl2br(htmlspecialchars((string)$publication['contenu'])) ?>
      </div>

      <!-- Images attachées -->
      <?php if (!empty($images)): ?>
        <div class="mobile-post-media">
          <?php foreach ($images as $img): ?>
            <img src="<?= htmlspecialchars($base) ?>/attachment/view/<?= (int)$img['id'] ?>" alt="" loading="lazy">
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Fichiers joints / PDF -->
      <?php if (!empty($otherFiles)): ?>
        <div style="display:flex; flex-direction:column; gap:0.4rem; margin-bottom:0.75rem;">
          <?php foreach ($otherFiles as $file): ?>
            <a href="<?= htmlspecialchars($base) ?>/attachment/download/<?= (int)$file['id'] ?>" style="display:flex; align-items:center; gap:0.5rem; padding:0.6rem 0.85rem; border-radius:10px; background:rgba(0,104,95,0.06); text-decoration:none; color:#00685f; font-size:0.85rem; font-weight:700;">
              <span class="material-symbols-outlined" style="font-size:20px;">attachment</span>
              <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars((string)$file['nom_fichier']) ?></span>
              <span class="material-symbols-outlined" style="font-size:18px;">download</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Actions réactives -->
      <div class="mobile-post-actions-bar">
        <button type="button" class="mobile-action-btn <?= !empty($publication['user_liked']) ? 'is-voted' : '' ?>" data-toggle-reaction data-target-type="publication" data-target-id="<?= (int)$publication['id'] ?>" data-current-reaction="<?= !empty($publication['user_liked']) ? 'like' : '' ?>">
          <span class="material-symbols-outlined" style="font-size:18px; <?= !empty($publication['user_liked']) ? "font-variation-settings: 'FILL' 1; color:#ef4444;" : '' ?>">favorite</span>
          <span data-live-likes><?= (int)($publication['likes_count'] ?? 0) ?></span>
        </button>

        <span class="mobile-action-btn" style="cursor:default;">
          <span class="material-symbols-outlined" style="font-size:18px;">chat_bubble</span>
          <span><?= $commentCount ?></span>
        </span>

        <button type="button" class="mobile-action-btn" data-toggle-save data-target-type="publication" data-target-id="<?= (int)$publication['id'] ?>">
          <span class="material-symbols-outlined" style="font-size:18px;">bookmark</span>
        </button>
      </div>
    </article>

    <!-- Section Commentaires -->
    <section>
      <h3 style="font-size:1rem; font-weight:800; color:var(--community-text, #0f172a); margin:0 0 0.75rem; display:flex; align-items:center; gap:6px;">
        <span>Commentaires</span>
        <span style="font-size:0.75rem; background:#00685f; color:#fff; padding:1px 7px; border-radius:999px;"><?= $commentCount ?></span>
      </h3>

      <?php if (empty($comments)): ?>
        <div style="padding:2rem 1rem; text-align:center; background:#ffffff; border-radius:14px; border:1px solid #e2e8f0;">
          <p style="color:#64748b; font-size:0.85rem; margin:0;">Aucun commentaire pour le moment. Soyez le premier à répondre !</p>
        </div>
      <?php endif; ?>

      <div style="display:flex; flex-direction:column; gap:0.65rem;">
        <?php foreach ($comments as $comment):
          $cName = trim((string)$comment['prenom'] . ' ' . (string)$comment['nom']);
          $cAvatar = !empty($comment['avatar_url']) ? (string)$comment['avatar_url'] : null;
        ?>
          <article class="mobile-post-card" style="padding:0.85rem 1rem; <?= !empty($comment['est_solution']) ? 'border-color:#10b981; background:rgba(16,185,129,0.03);' : '' ?>">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.4rem;">
              <div style="display:flex; align-items:center; gap:0.5rem;">
                <?= renderAvatar((string)($comment['prenom'] ?? ''), (string)($comment['nom'] ?? ''), $cAvatar, 32) ?>
                <div>
                  <div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap;">
                    <strong style="font-size:0.85rem; color:var(--community-text, #0f172a);"><?= htmlspecialchars($cName) ?></strong>
                    <?= renderUserBadges(getUserBadges($comment), 1) ?>
                  </div>
                  <span style="font-size:0.7rem; color:#94a3b8;"><?= htmlspecialchars(date('d/m H:i', strtotime((string)$comment['date_creation']))) ?></span>
                </div>
              </div>
              <?php if (!empty($comment['est_solution'])): ?>
                <span style="font-size:0.7rem; font-weight:700; color:#059669; background:rgba(5,150,105,0.1); padding:2px 6px; border-radius:4px;">✓ Solution</span>
              <?php endif; ?>
            </div>
            <p style="margin:0 0 0.5rem; font-size:0.88rem; line-height:1.45; color:var(--community-text, #1e293b);">
              <?= nl2br(htmlspecialchars((string)$comment['contenu'])) ?>
            </p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </main>

  <!-- Formulaire d'envoi de commentaire fixé en bas -->
  <?php if (empty($publication['commentaires_fermes'])): ?>
    <div style="position:fixed; bottom:0; left:0; right:0; background:var(--community-surface, #ffffff); border-top:1px solid var(--community-line, #e2e8f0); padding:0.65rem 0.75rem calc(0.65rem + env(safe-area-inset-bottom, 0px)); z-index:900; box-shadow:0 -4px 16px rgba(0,0,0,0.05);">
      <form action="<?= htmlspecialchars($base) ?>/publication/comment/create" method="post" enctype="multipart/form-data" style="display:flex; align-items:center; gap:0.5rem; margin:0;">
        <input type="hidden" name="publication_id" value="<?= (int)$publication['id'] ?>">
        <input type="text" name="contenu" placeholder="Votre réponse..." required style="flex:1; padding:0.65rem 0.95rem; border-radius:999px; border:1.5px solid #cbd5e1; font-size:0.88rem; background:var(--community-bg, #f8fafc); outline:none;">
        <button type="submit" style="width:40px; height:40px; border-radius:50%; border:none; background:#00685f; color:#ffffff; display:flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0;">
          <span class="material-symbols-outlined" style="font-size:20px;">send</span>
        </button>
      </form>
    </div>
  <?php endif; ?>

  <script src="<?= htmlspecialchars($asset) ?>/js/desktop/salon.js?v=<?= time() ?>"></script>
  <script src="<?= htmlspecialchars($asset) ?>/js/feedback.js" defer></script>
</body>
</html>
