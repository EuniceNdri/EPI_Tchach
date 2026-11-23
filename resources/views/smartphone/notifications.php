<?php
/**
 * resources/views/smartphone/notifications.php
 * Vue mobile dédiée pour le centre de notifications campus.
 */
$pageBase = $pageBase ?? ($baseUrl ?? '');
$base = is_string($pageBase) ? $pageBase : '';
$pageAsset = $pageAsset ?? ($assetBase ?? ($base . '/public/assets'));
$asset = is_string($pageAsset) ? $pageAsset : ($base . '/public/assets');
$notifications = is_array($notifications ?? null) ? $notifications : [];
$unreadCount = max(0, (int)($unreadCount ?? 0));
$unreadMessagesCount = max(0, (int)($unreadMessagesCount ?? 0));
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : '';
$flashError = is_string($flashError ?? null) ? $flashError : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>Notifications · EPI Tchach</title>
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
      <span style="font-family:'Plus Jakarta Sans', sans-serif; font-weight:800; font-size:1.05rem; color:#00685f;">Notifications</span>
    </div>

    <?php if ($unreadCount > 0): ?>
      <form method="post" action="<?= htmlspecialchars($base) ?>/notifications/mark-all-read" style="margin:0;">
        <button type="submit" style="background:none; border:none; color:#00685f; font-size:0.78rem; font-weight:700; padding:6px; cursor:pointer;">
          Tout marquer lu
        </button>
      </form>
    <?php endif; ?>
  </header>

  <main style="padding:0.75rem 0.75rem 2rem;">
    <?php if (empty($notifications)): ?>
      <div style="padding:3rem 1.5rem; text-align:center; background:#ffffff; border-radius:18px; border:1px solid #e2e8f0; color:#94a3b8; margin-top:1rem;">
        <span class="material-symbols-outlined" style="font-size:42px; margin-bottom:0.5rem; color:#cbd5e1;">notifications_off</span>
        <h3 style="font-size:1rem; font-weight:800; color:#475569; margin:0 0 0.35rem;">Aucune notification</h3>
        <p style="font-size:0.82rem; margin:0;">Vous êtes à jour ! Vos interactions et mentions apparaîtront ici.</p>
      </div>
    <?php else: ?>
      <div style="display:flex; flex-direction:column; gap:0.6rem;">
        <?php foreach ($notifications as $n):
          $isUnread = empty($n['est_lu']);
          $nType = (string)($n['type'] ?? 'info');
          $nTitle = (string)($n['titre'] ?? 'Notification');
          $nMessage = (string)($n['message'] ?? '');
          $nLink = !empty($n['lien']) ? (string)$n['lien'] : ($base . '/salon');

          $icon = 'notifications';
          $iconColor = '#00685f';
          $iconBg = 'rgba(0,104,95,0.1)';
          if (str_contains($nType, 'like') || str_contains($nType, 'reaction')) {
              $icon = 'favorite';
              $iconColor = '#ef4444';
              $iconBg = 'rgba(239,68,68,0.1)';
          } elseif (str_contains($nType, 'comment')) {
              $icon = 'chat_bubble';
              $iconColor = '#0284c7';
              $iconBg = 'rgba(2,132,199,0.1)';
          } elseif (str_contains($nType, 'zone') || str_contains($nType, 'invitation')) {
              $icon = 'mail';
              $iconColor = '#10b981';
              $iconBg = 'rgba(16,185,129,0.1)';
          } elseif (str_contains($nType, 'binome') || str_contains($nType, 'mentor')) {
              $icon = 'volunteer_activism';
              $iconColor = '#0d9488';
              $iconBg = 'rgba(13,148,136,0.1)';
          }
        ?>
          <a href="<?= htmlspecialchars($nLink) ?>" style="display:flex; align-items:flex-start; gap:0.75rem; padding:0.85rem 1rem; border-radius:14px; background:<?= $isUnread ? '#ffffff' : 'rgba(255,255,255,0.6)' ?>; border:1px solid <?= $isUnread ? '#99f6e4' : '#e2e8f0' ?>; text-decoration:none; color:inherit; box-shadow:<?= $isUnread ? '0 2px 8px rgba(0,104,95,0.06)' : 'none' ?>;">
            <div style="width:38px; height:38px; border-radius:10px; background:<?= $iconBg ?>; color:<?= $iconColor ?>; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
              <span class="material-symbols-outlined" style="font-size:20px;"><?= $icon ?></span>
            </div>
            <div style="flex:1; min-width:0;">
              <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:2px;">
                <strong style="font-size:0.88rem; color:var(--community-text, #0f172a);"><?= htmlspecialchars($nTitle) ?></strong>
                <?php if ($isUnread): ?>
                  <span style="width:8px; height:8px; border-radius:50%; background:#00685f; flex-shrink:0;"></span>
                <?php endif; ?>
              </div>
              <p style="font-size:0.82rem; color:#64748b; margin:0 0 0.35rem; line-height:1.4;">
                <?= htmlspecialchars($nMessage) ?>
              </p>
              <span style="font-size:0.7rem; color:#94a3b8;">
                <?= htmlspecialchars(date('d/m/Y à H:i', strtotime((string)$n['date_creation']))) ?>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <!-- Bottom Navigation Bar Mobile -->
  <?php include ROOT_PATH . '/resources/views/smartphone/partials/mobile-nav.php'; ?>

  <script src="<?= htmlspecialchars($asset) ?>/js/feedback.js" defer></script>
</body>
</html>
