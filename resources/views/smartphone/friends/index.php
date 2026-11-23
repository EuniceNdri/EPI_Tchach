<?php
/**
 * resources/views/smartphone/friends/index.php
 * Vue mobile dédiée pour les amis, contacts et demandes de connexion.
 */
$pageBase = $pageBase ?? ($baseUrl ?? '');
$base = is_string($pageBase) ? $pageBase : '';
$pageAsset = $pageAsset ?? ($assetBase ?? ($base . '/public/assets'));
$asset = is_string($pageAsset) ? $pageAsset : ($base . '/public/assets');
$friends = is_array($friends ?? null) ? $friends : [];
$receivedRequests = is_array($receivedRequests ?? null) ? $receivedRequests : [];
$sentRequests = is_array($sentRequests ?? null) ? $sentRequests : [];
$isOwnProfile = (bool)($isOwnProfile ?? true);
$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : '';
$activeTab = $_GET['tab'] ?? 'friends';
if (!in_array($activeTab, ['friends', 'received', 'sent'], true)) {
    $activeTab = 'friends';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>Amis & Entraide · EPI Tchach</title>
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
      <span style="font-family:'Plus Jakarta Sans', sans-serif; font-weight:800; font-size:1.05rem; color:#00685f;">Amis & Entraide</span>
    </div>
  </header>

  <main style="padding:0.75rem 0.75rem 2rem;">
    <!-- Onglets Amis / Demandes -->
    <nav class="mobile-feed-tabs" style="padding:0 0 0.85rem; margin-bottom:0.5rem;">
      <a href="<?= htmlspecialchars($base) ?>/amis?tab=friends" class="mobile-tab-pill <?= $activeTab === 'friends' ? 'is-active' : '' ?>">
        <span>Mes Amis</span>
        <span style="font-size:0.72rem; opacity:0.85;">(<?= count($friends) ?>)</span>
      </a>
      <a href="<?= htmlspecialchars($base) ?>/amis?tab=received" class="mobile-tab-pill <?= $activeTab === 'received' ? 'is-active' : '' ?>">
        <span>Reçues</span>
        <?php if (!empty($receivedRequests)): ?>
          <span style="background:#ef4444; color:#fff; font-size:0.68rem; padding:1px 5px; border-radius:999px;"><?= count($receivedRequests) ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= htmlspecialchars($base) ?>/amis?tab=sent" class="mobile-tab-pill <?= $activeTab === 'sent' ? 'is-active' : '' ?>">
        <span>Envoyées</span>
        <span style="font-size:0.72rem; opacity:0.85;">(<?= count($sentRequests) ?>)</span>
      </a>
    </nav>

    <!-- 1. Liste des Amis confirmés -->
    <?php if ($activeTab === 'friends'): ?>
      <?php if (empty($friends)): ?>
        <div style="padding:2.5rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0; color:#94a3b8;">
          <span class="material-symbols-outlined" style="font-size:38px; margin-bottom:0.5rem;">group_off</span>
          <p style="margin:0 0 0.25rem; font-weight:700; color:#475569;">Aucun ami pour l'instant</p>
          <span style="font-size:0.82rem;">Explorez le salon pour faire connaissance avec vos camarades !</span>
        </div>
      <?php endif; ?>

      <div style="display:flex; flex-direction:column; gap:0.65rem;">
        <?php foreach ($friends as $f):
          $fId = (int)$f['id'];
          $fName = trim($f['prenom'] . ' ' . $f['nom']);
          $fAvatar = !empty($f['avatar_url']) ? (string)$f['avatar_url'] : null;
        ?>
          <div class="mobile-post-card" style="padding:0.85rem 1rem; display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
            <div style="display:flex; align-items:center; gap:0.65rem; min-width:0; flex:1;">
              <?= renderAvatar($f['prenom'], $f['nom'], $fAvatar, 42, true) ?>
              <div style="min-width:0; flex:1;">
                <div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap;">
                  <a href="<?= htmlspecialchars($base) ?>/profil/<?= $fId ?>" style="font-weight:800; font-size:0.9rem; color:var(--community-text, #0f172a); text-decoration:none;">
                    <?= htmlspecialchars($fName) ?>
                  </a>
                  <?= renderUserBadges(getUserBadges($f), 1) ?>
                </div>
                <span style="font-size:0.75rem; color:#64748b;"><?= htmlspecialchars((string)($f['filiere_nom'] ?? ($f['filiere'] ?? 'Campus'))) ?></span>
              </div>
            </div>

            <div style="display:flex; align-items:center; gap:0.4rem;">
              <a href="<?= htmlspecialchars($base) ?>/messages?user=<?= $fId ?>" class="mobile-icon-btn" style="width:36px; height:36px; background:#00685f; color:#ffffff;" aria-label="Discuter">
                <span class="material-symbols-outlined" style="font-size:18px;">chat</span>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <!-- 2. Demandes reçues -->
    <?php elseif ($activeTab === 'received'): ?>
      <?php if (empty($receivedRequests)): ?>
        <div style="padding:2.5rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0; color:#94a3b8;">
          <span class="material-symbols-outlined" style="font-size:38px; margin-bottom:0.5rem;">inbox</span>
          <p style="margin:0; font-size:0.85rem;">Aucune demande reçue en attente.</p>
        </div>
      <?php endif; ?>

      <div style="display:flex; flex-direction:column; gap:0.65rem;">
        <?php foreach ($receivedRequests as $req):
          $reqId = (int)$req['id'];
          $reqName = trim($req['prenom'] . ' ' . $req['nom']);
        ?>
          <div class="mobile-post-card" style="padding:0.85rem 1rem;">
            <div style="display:flex; align-items:center; gap:0.65rem; margin-bottom:0.75rem;">
              <?= renderAvatar($req['prenom'], $req['nom'], (string)($req['avatar_url'] ?? null), 40) ?>
              <div>
                <strong style="font-size:0.9rem; color:var(--community-text, #0f172a); display:block;"><?= htmlspecialchars($reqName) ?></strong>
                <span style="font-size:0.75rem; color:#64748b;"><?= htmlspecialchars((string)($req['filiere_nom'] ?? 'Campus')) ?></span>
              </div>
            </div>
            <div style="display:flex; gap:0.5rem;">
              <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action" style="flex:1; margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="target_user_id" value="<?= $reqId ?>">
                <input type="hidden" name="action" value="accept">
                <button type="submit" style="width:100%; padding:0.5rem; border-radius:8px; border:none; background:#00685f; color:#fff; font-weight:700; font-size:0.82rem; cursor:pointer;">Accepter</button>
              </form>
              <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action" style="flex:1; margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="target_user_id" value="<?= $reqId ?>">
                <input type="hidden" name="action" value="decline">
                <button type="submit" style="width:100%; padding:0.5rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff; color:#dc2626; font-weight:600; font-size:0.82rem; cursor:pointer;">Décliner</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <!-- 3. Demandes envoyées -->
    <?php else: ?>
      <?php if (empty($sentRequests)): ?>
        <div style="padding:2.5rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0; color:#94a3b8;">
          <span class="material-symbols-outlined" style="font-size:38px; margin-bottom:0.5rem;">outgoing_mail</span>
          <p style="margin:0; font-size:0.85rem;">Aucune demande envoyée en attente.</p>
        </div>
      <?php endif; ?>

      <div style="display:flex; flex-direction:column; gap:0.65rem;">
        <?php foreach ($sentRequests as $s):
          $sId = (int)$s['id'];
          $sName = trim($s['prenom'] . ' ' . $s['nom']);
        ?>
          <div class="mobile-post-card" style="padding:0.85rem 1rem; display:flex; align-items:center; justify-content:space-between; gap:0.5rem;">
            <div style="display:flex; align-items:center; gap:0.65rem;">
              <?= renderAvatar($s['prenom'], $s['nom'], (string)($s['avatar_url'] ?? null), 40) ?>
              <div>
                <strong style="font-size:0.9rem; color:var(--community-text, #0f172a);"><?= htmlspecialchars($sName) ?></strong>
                <span style="font-size:0.75rem; color:#94a3b8; display:block;">En attente de réponse...</span>
              </div>
            </div>
            <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action" style="margin:0;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="target_user_id" value="<?= $sId ?>">
              <input type="hidden" name="action" value="cancel">
              <button type="submit" style="padding:4px 8px; border-radius:6px; border:1px solid #cbd5e1; background:none; color:#64748b; font-size:0.75rem; cursor:pointer;">Annuler</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <!-- Bottom Navigation Bar Mobile -->
  <?php include ROOT_PATH . '/resources/views/smartphone/partials/mobile-nav.php'; ?>

  <script src="<?= htmlspecialchars($asset) ?>/js/feedback.js" defer></script>
</body>
</html>
