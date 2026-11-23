<?php
/**
 * resources/views/smartphone/binomages/index.php
 * Vue mobile dédiée pour le programme de parrainage et mentorat (Binômage).
 */
$pageBase = $pageBase ?? ($baseUrl ?? '');
$base = is_string($pageBase) ? $pageBase : '';
$pageAsset = $pageAsset ?? ($assetBase ?? ($base . '/public/assets'));
$asset = is_string($pageAsset) ? $pageAsset : ($base . '/public/assets');
$isFirstYear = (bool)($isFirstYear ?? false);
$mentor = is_array($mentor ?? null) ? $mentor : null;
$candidates = is_array($candidates ?? null) ? $candidates : [];
$pendingRequests = is_array($pendingRequests ?? null) ? $pendingRequests : [];
$mentees = is_array($mentees ?? null) ? $mentees : [];
$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : '';
$activeTab = (string)($activeTab ?? ($isFirstYear ? 'mentor' : 'mentores'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title>Binômage & Mentorat · EPI Tchach</title>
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
      <span style="font-family:'Plus Jakarta Sans', sans-serif; font-weight:800; font-size:1.05rem; color:#00685f;">Binômage</span>
    </div>
  </header>

  <main style="padding:0.75rem 0.75rem 2rem;">
    <!-- En-tête informatif -->
    <div style="background:linear-gradient(135deg, rgba(13,148,136,0.1) 0%, rgba(5,150,105,0.05) 100%); border:1px solid rgba(13,148,136,0.2); border-radius:16px; padding:1rem 1.15rem; margin-bottom:1rem;">
      <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.25rem;">
        <span class="material-symbols-outlined" style="color:#0d9488; font-size:22px;">volunteer_activism</span>
        <strong style="font-size:0.95rem; color:#0f766e;">Programme Mentorat EPI</strong>
      </div>
      <p style="font-size:0.8rem; color:#334155; margin:0; line-height:1.4;">
        <?= $isFirstYear
          ? "Bénéficiez des conseils et de l'aide méthodologique d'un aîné de 2ème année de votre filière."
          : "Partagez votre expérience et accompagnez des nouveaux arrivants dans leur réussite académique." ?>
      </p>
    </div>

    <!-- Onglets dynamiques selon le niveau de l'étudiant -->
    <nav class="mobile-feed-tabs" style="padding:0 0 0.85rem; margin-bottom:0.5rem;">
      <?php if ($isFirstYear): ?>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=mentor" class="mobile-tab-pill <?= $activeTab === 'mentor' ? 'is-active' : '' ?>">
          <span>Mon Mentor</span>
        </a>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=candidats" class="mobile-tab-pill <?= $activeTab === 'candidats' ? 'is-active' : '' ?>">
          <span>Trouver un mentor</span>
        </a>
      <?php else: ?>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=mentores" class="mobile-tab-pill <?= $activeTab === 'mentores' ? 'is-active' : '' ?>">
          <span>Mes Mentorés</span>
          <span style="font-size:0.72rem; opacity:0.85;">(<?= count($mentees) ?>)</span>
        </a>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=demandes" class="mobile-tab-pill <?= $activeTab === 'demandes' ? 'is-active' : '' ?>">
          <span>Demandes reçues</span>
          <?php if (!empty($pendingRequests)): ?>
            <span style="background:#ef4444; color:#fff; font-size:0.68rem; padding:1px 5px; border-radius:999px;"><?= count($pendingRequests) ?></span>
          <?php endif; ?>
        </a>
      <?php endif; ?>
    </nav>

    <!-- CONTENU ONGLET 1 (1ÈRE ANNÉE) : MON MENTOR -->
    <?php if ($isFirstYear && $activeTab === 'mentor'): ?>
      <?php if ($mentor): ?>
        <div class="mobile-post-card" style="border:2px solid #0d9488; padding:1.25rem 1rem;">
          <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:0.75rem;">
            <?= renderAvatar($mentor['mentor_prenom'], $mentor['mentor_nom'], (string)($mentor['mentor_avatar'] ?? null), 52) ?>
            <div>
              <div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap;">
                <strong style="font-size:1rem; color:var(--community-text, #0f172a);"><?= htmlspecialchars($mentor['mentor_prenom'] . ' ' . $mentor['mentor_nom']) ?></strong>
                <?= renderUserBadges([['code' => 'mentor', 'label' => 'Mentor', 'icon' => 'volunteer_activism', 'class' => 'badge-mentor', 'priority' => 1]], 1) ?>
              </div>
              <span style="font-size:0.78rem; color:#64748b;"><?= htmlspecialchars((string)($mentor['filiere'] ?? '')) ?> · 2ème année</span>
            </div>
          </div>
          <div style="background:rgba(13,148,136,0.06); padding:0.75rem; border-radius:10px; font-size:0.82rem; color:#0f766e; margin-bottom:1rem; line-height:1.4;">
            🤝 <strong>Binômage validé :</strong> Vous pouvez contacter votre mentor directement pour toute question sur les cours ou les examens.
          </div>
          <a href="<?= htmlspecialchars($base) ?>/messages?user=<?= (int)$mentor['mentor_id'] ?>" style="display:flex; align-items:center; justify-content:center; gap:6px; padding:0.65rem 1rem; border-radius:10px; background:#0d9488; color:#fff; font-weight:700; font-size:0.88rem; text-decoration:none;">
            <span class="material-symbols-outlined" style="font-size:18px;">chat</span>
            <span>Contacter mon mentor</span>
          </a>
        </div>
      <?php else: ?>
        <div style="padding:2.5rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0; color:#94a3b8;">
          <span class="material-symbols-outlined" style="font-size:38px; color:#0d9488; margin-bottom:0.5rem;">school</span>
          <p style="margin:0 0 0.5rem; font-weight:700; color:#475569;">Vous n'avez pas encore de mentor</p>
          <p style="font-size:0.82rem; margin:0 0 1.25rem;">Consultez les mentors disponibles de 2ème année et envoyez une demande de parrainage !</p>
          <a href="<?= htmlspecialchars($base) ?>/binomes?tab=candidats" style="display:inline-block; padding:0.55rem 1.25rem; border-radius:8px; background:#00685f; color:#fff; font-weight:700; font-size:0.85rem; text-decoration:none;">
            Explorer les mentors disponibles
          </a>
        </div>
      <?php endif; ?>

    <!-- CONTENU ONGLET 2 (1ÈRE ANNÉE) : CANDIDATS MENTORS -->
    <?php elseif ($isFirstYear && $activeTab === 'candidats'): ?>
      <?php if (empty($candidates)): ?>
        <div style="padding:2.5rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0; color:#94a3b8;">
          <p style="margin:0; font-size:0.85rem;">Aucun mentor disponible pour le moment dans votre filière.</p>
        </div>
      <?php endif; ?>

      <div style="display:flex; flex-direction:column; gap:0.75rem;">
        <?php foreach ($candidates as $cand):
          $candId = (int)$cand['id'];
          $candName = trim($cand['prenom'] . ' ' . $cand['nom']);
        ?>
          <div class="mobile-post-card" style="padding:0.95rem 1rem;">
            <div style="display:flex; align-items:center; gap:0.65rem; margin-bottom:0.6rem;">
              <?= renderAvatar($cand['prenom'], $cand['nom'], (string)($cand['avatar_url'] ?? null), 42) ?>
              <div>
                <div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap;">
                  <strong style="font-size:0.9rem; color:var(--community-text, #0f172a);"><?= htmlspecialchars($candName) ?></strong>
                  <?= renderUserBadges(getUserBadges($cand), 2) ?>
                </div>
                <span style="font-size:0.75rem; color:#64748b;"><?= htmlspecialchars((string)($cand['filiere'] ?? '')) ?> · 2ème année</span>
              </div>
            </div>
            <form method="post" action="<?= htmlspecialchars($base) ?>/binomes/action" style="margin:0;">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="mentor_id" value="<?= $candId ?>">
              <input type="hidden" name="action" value="request">
              <button type="submit" style="width:100%; padding:0.55rem; border-radius:8px; border:none; background:#00685f; color:#fff; font-weight:700; font-size:0.82rem; cursor:pointer;">
                Demander comme mentor
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>

    <!-- CONTENU ONGLET 1 (2ÈME ANNÉE) : MES MENTORÉS -->
    <?php elseif (!$isFirstYear && $activeTab === 'mentores'): ?>
      <?php if (empty($mentees)): ?>
        <div style="padding:2.5rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0; color:#94a3b8;">
          <span class="material-symbols-outlined" style="font-size:38px; color:#0d9488; margin-bottom:0.5rem;">group</span>
          <p style="margin:0 0 0.25rem; font-weight:700; color:#475569;">Aucun mentoré actuellement</p>
          <span style="font-size:0.82rem;">Vous pouvez accompagner jusqu'à 3 étudiants de 1ère année.</span>
        </div>
      <?php endif; ?>

      <div style="display:flex; flex-direction:column; gap:0.75rem;">
        <?php foreach ($mentees as $m):
          $mId = (int)$m['mentore_id'];
          $mName = trim($m['mentore_prenom'] . ' ' . $m['mentore_nom']);
        ?>
          <div class="mobile-post-card" style="padding:0.95rem 1rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.6rem;">
              <div style="display:flex; align-items:center; gap:0.65rem;">
                <?= renderAvatar($m['mentore_prenom'], $m['mentore_nom'], (string)($m['mentore_avatar'] ?? null), 42) ?>
                <div>
                  <div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap;">
                    <strong style="font-size:0.9rem; color:var(--community-text, #0f172a);"><?= htmlspecialchars($mName) ?></strong>
                    <?= renderUserBadges([['code' => 'mentore', 'label' => 'Mentoré', 'icon' => 'group', 'class' => 'badge-mentore', 'priority' => 1]], 1) ?>
                  </div>
                  <span style="font-size:0.75rem; color:#64748b;">1ère année · <?= htmlspecialchars((string)($m['filiere'] ?? '')) ?></span>
                </div>
              </div>
              <a href="<?= htmlspecialchars($base) ?>/messages?user=<?= $mId ?>" class="mobile-icon-btn" style="width:36px; height:36px; background:#00685f; color:#fff;" aria-label="Message">
                <span class="material-symbols-outlined" style="font-size:18px;">chat</span>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <!-- CONTENU ONGLET 2 (2ÈME ANNÉE) : DEMANDES REÇUES -->
    <?php else: ?>
      <?php if (empty($pendingRequests)): ?>
        <div style="padding:2.5rem 1rem; text-align:center; background:#ffffff; border-radius:16px; border:1px solid #e2e8f0; color:#94a3b8;">
          <p style="margin:0; font-size:0.85rem;">Aucune demande de mentorat en attente.</p>
        </div>
      <?php endif; ?>

      <div style="display:flex; flex-direction:column; gap:0.75rem;">
        <?php foreach ($pendingRequests as $p):
          $pId = (int)$p['id'];
          $pName = trim($p['prenom'] . ' ' . $p['nom']);
        ?>
          <div class="mobile-post-card" style="padding:0.95rem 1rem;">
            <div style="display:flex; align-items:center; gap:0.65rem; margin-bottom:0.75rem;">
              <?= renderAvatar($p['prenom'], $p['nom'], (string)($p['avatar_url'] ?? null), 40) ?>
              <div>
                <strong style="font-size:0.9rem; color:var(--community-text, #0f172a); display:block;"><?= htmlspecialchars($pName) ?></strong>
                <span style="font-size:0.75rem; color:#64748b;">1ère année · <?= htmlspecialchars((string)($p['filiere'] ?? '')) ?></span>
              </div>
            </div>
            <div style="display:flex; gap:0.5rem;">
              <form method="post" action="<?= htmlspecialchars($base) ?>/binomes/action" style="flex:1; margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="binomage_id" value="<?= $pId ?>">
                <input type="hidden" name="action" value="accept">
                <button type="submit" style="width:100%; padding:0.5rem; border-radius:8px; border:none; background:#00685f; color:#fff; font-weight:700; font-size:0.82rem; cursor:pointer;">Accepter</button>
              </form>
              <form method="post" action="<?= htmlspecialchars($base) ?>/binomes/action" style="flex:1; margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="binomage_id" value="<?= $pId ?>">
                <input type="hidden" name="action" value="refuse">
                <button type="submit" style="width:100%; padding:0.5rem; border-radius:8px; border:1px solid #cbd5e1; background:#fff; color:#dc2626; font-weight:600; font-size:0.82rem; cursor:pointer;">Décliner</button>
              </form>
            </div>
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
