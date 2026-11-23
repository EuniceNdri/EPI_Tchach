<?php
/**
 * resources/views/smartphone/profile/index.php
 * Vue mobile dédiée pour le profil utilisateur (App Mobile First).
 */
$pageBase = $pageBase ?? ($baseUrl ?? '');
$base = is_string($pageBase) ? $pageBase : '';
$pageAsset = $pageAsset ?? ($assetBase ?? ($base . '/public/assets'));
$asset = is_string($pageAsset) ? $pageAsset : ($base . '/public/assets');
$user = is_array($user ?? null) ? $user : [];
$isOwnProfile = (bool)($isOwnProfile ?? false);
$userPublications = is_array($userPublications ?? null) ? $userPublications : [];
$friendshipState = (string)($friendshipState ?? 'none');
$stats = is_array($stats ?? null) ? $stats : [];
$sessionFullName = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
$sessionAvatar = !empty($user['avatar_url']) ? (string)$user['avatar_url'] : null;
$sessionRole = (string)($user['role'] ?? 'etudiant');
$sessionFiliere = (string)($user['filiere_nom'] ?? ($user['filiere'] ?? ''));
$sessionAnnee = (int)($user['annee'] ?? 0);
$sessionBio = (string)($user['biographie'] ?? '');
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$targetUserId = (int)($user['id'] ?? 0);
$unreadMessagesCount = max(0, (int)($unreadMessagesCount ?? 0));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($sessionFullName) ?> · Profil EPI Tchach</title>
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

  <!-- Topbar Mobile -->
  <header class="mobile-topbar">
    <div style="display:flex; align-items:center; gap:0.5rem;">
      <a href="<?= htmlspecialchars($base) ?>/salon" class="mobile-icon-btn" aria-label="Retour">
        <span class="material-symbols-outlined">arrow_back</span>
      </a>
      <span style="font-family:'Plus Jakarta Sans', sans-serif; font-weight:800; font-size:1.05rem; color:#00685f;"><?= $isOwnProfile ? 'Mon Profil' : 'Profil' ?></span>
    </div>
    <div class="mobile-topbar-actions">
      <?php if ($isOwnProfile): ?>
        <a href="<?= htmlspecialchars($base) ?>/logout" class="mobile-icon-btn" style="color:#ef4444;" title="Déconnexion" aria-label="Déconnexion">
          <span class="material-symbols-outlined" style="font-size:20px;">logout</span>
        </a>
      <?php else: ?>
        <button type="button" class="mobile-icon-btn" data-open-report-modal data-cible-type="utilisateur" data-cible-id="<?= $targetUserId ?>" aria-label="Signaler">
          <span class="material-symbols-outlined" style="font-size:20px;">flag</span>
        </button>
      <?php endif; ?>
    </div>
  </header>

  <main style="padding:1rem 0.75rem 2rem;">
    <!-- Carte d'en-tête du profil -->
    <div style="background:var(--community-surface, #ffffff); border:1px solid var(--community-line, #e2e8f0); border-radius:20px; padding:1.5rem 1.25rem 1.25rem; text-align:center; box-shadow:0 4px 16px rgba(0,0,0,0.04); margin-bottom:1rem;">
      <!-- Avatar grand format -->
      <div style="display:flex; justify-content:center; margin-bottom:0.75rem;">
        <?= renderAvatar($user['prenom'] ?? '', $user['nom'] ?? '', $sessionAvatar, 78, true) ?>
      </div>

      <h1 style="font-size:1.25rem; font-weight:800; color:var(--community-text, #0f172a); margin:0 0 0.35rem;">
        <?= htmlspecialchars($sessionFullName) ?>
      </h1>

      <!-- Badges de décoration -->
      <div style="display:flex; justify-content:center; margin-bottom:0.6rem;">
        <?= renderUserBadges(getUserBadges($user), 10, 'profile-mobile-badges') ?>
      </div>

      <!-- Métadonnées & Filière -->
      <div style="font-size:0.82rem; color:#64748b; margin-bottom:0.75rem;">
        <?php if (!empty($sessionFiliere)): ?>
          <span><?= htmlspecialchars($sessionFiliere) ?></span>
        <?php endif; ?>
        <?php if ($sessionAnnee > 0): ?>
          <span> • <?= $sessionAnnee ?>ème année</span>
        <?php endif; ?>
      </div>

      <?php if (!empty($sessionBio)): ?>
        <p style="font-size:0.85rem; color:var(--community-text, #334155); margin:0 0 1rem; line-height:1.45; font-style:italic;">
          « <?= nl2br(htmlspecialchars($sessionBio)) ?> »
        </p>
      <?php endif; ?>

      <!-- Actions de profil -->
      <div style="display:flex; gap:0.5rem; justify-content:center; flex-wrap:wrap;">
        <?php if ($isOwnProfile): ?>
          <a href="<?= htmlspecialchars($base) ?>/friends" style="flex:1; padding:0.55rem 0.85rem; border-radius:10px; background:rgba(0,104,95,0.08); color:#00685f; font-weight:700; font-size:0.82rem; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; gap:4px;">
            <span class="material-symbols-outlined" style="font-size:16px;">group</span>
            <span>Amis (<?= (int)($stats['friends_count'] ?? 0) ?>)</span>
          </a>
          <a href="<?= htmlspecialchars($base) ?>/binomage" style="flex:1; padding:0.55rem 0.85rem; border-radius:10px; background:rgba(0,104,95,0.08); color:#00685f; font-weight:700; font-size:0.82rem; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; gap:4px;">
            <span class="material-symbols-outlined" style="font-size:16px;">school</span>
            <span>Binômage</span>
          </a>
        <?php else: ?>
          <a href="<?= htmlspecialchars($base) ?>/messages?user=<?= $targetUserId ?>" style="flex:1; padding:0.6rem 1rem; border-radius:10px; background:#00685f; color:#ffffff; font-weight:700; font-size:0.85rem; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; gap:4px;">
            <span class="material-symbols-outlined" style="font-size:18px;">chat</span>
            <span>Message privé</span>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Publications récentes de l'utilisateur -->
    <div style="font-size:0.75rem; font-weight:800; text-transform:uppercase; color:#94a3b8; letter-spacing:0.05em; margin:1rem 0.5rem 0.5rem;">
      Publications récentes (<?= count($userPublications) ?>)
    </div>

    <div class="mobile-posts-stream">
      <?php if (empty($userPublications)): ?>
        <div style="padding:2rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0; color:#94a3b8; font-size:0.85rem;">
          Aucune publication pour le moment.
        </div>
      <?php endif; ?>

      <?php foreach ($userPublications as $post):
        $postId = (int)$post['id'];
      ?>
        <article class="mobile-post-card">
          <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.4rem;">
            <span style="font-size:0.75rem; font-weight:700; color:#00685f;">
              #<?= htmlspecialchars((string)($post['category_name'] ?? 'Général')) ?>
            </span>
            <span style="font-size:0.7rem; color:#94a3b8;">
              <?= htmlspecialchars(date('d/m/Y', strtotime((string)$post['date_creation']))) ?>
            </span>
          </div>
          <?php if (!empty($post['titre'])): ?>
            <h2 class="mobile-post-title" style="font-size:0.95rem; margin-bottom:0.35rem;">
              <a href="<?= htmlspecialchars($base) ?>/publication/<?= $postId ?>" style="text-decoration:none; color:inherit;">
                <?= htmlspecialchars((string)$post['titre']) ?>
              </a>
            </h2>
          <?php endif; ?>
          <p style="font-size:0.85rem; color:#475569; margin:0 0 0.5rem; line-height:1.45;">
            <?= nl2br(htmlspecialchars(mb_strimwidth((string)$post['contenu'], 0, 140, '...'))) ?>
          </p>
          <div style="display:flex; align-items:center; gap:1rem; font-size:0.75rem; color:#94a3b8;">
            <span>❤️ <?= (int)($post['likes_count'] ?? 0) ?></span>
            <span>💬 <?= (int)($post['commentaires_count'] ?? 0) ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </main>

  <!-- Bottom Navigation Bar Mobile -->
  <?php include ROOT_PATH . '/resources/views/smartphone/partials/mobile-nav.php'; ?>

  <?php include ROOT_PATH . '/resources/views/desktop/partials/report-modal.php'; ?>

  <script src="<?= htmlspecialchars($asset) ?>/js/feedback.js" defer></script>
</body>
</html>
