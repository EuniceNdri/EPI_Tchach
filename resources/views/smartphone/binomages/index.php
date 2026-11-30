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
$isEligible = isset($isEligible) ? (bool)$isEligible : true;
$mentor = is_array($mentor ?? null) ? $mentor : null;
$candidates = is_array($candidates ?? null) ? $candidates : [];
$pendingRequests = is_array($pendingRequests ?? null) ? $pendingRequests : [];
$outgoingRequests = is_array($outgoingRequests ?? null) ? $outgoingRequests : [];
$mentees = is_array($mentees ?? null) ? $mentees : [];
$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : '';
$activeTab = (string)($activeTab ?? ($isFirstYear ? 'mentor' : 'mentores'));
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : '';
$flashError = is_string($flashError ?? null) ? $flashError : '';
$hideMobileBottomNav = true;
$zones = is_array($zones ?? null) ? $zones : [];
$selectedZone = is_array($selectedZone ?? null) ? $selectedZone : null;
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
<body class="mobile-app mobile-without-bottom-nav community-shell" data-base-url="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>">
  <?php include ROOT_PATH . '/resources/views/partials/feedback-toast.php'; ?>

  <header class="mobile-topbar">
    <button type="button" class="mobile-brand-group mobile-brand-trigger" id="mobileOpenZonesDrawer" aria-label="Ouvrir la navigation">
      <img src="<?= htmlspecialchars($asset) ?>/images/logo.jpeg" alt="Logo EPI" class="mobile-brand-logo">
      <span class="mobile-brand-title">EPI <span>Tchach</span></span>
    </button>
    <div class="mobile-topbar-actions">
      <a href="<?= htmlspecialchars($base) ?>/search" class="mobile-icon-btn" aria-label="Rechercher">
        <span class="material-symbols-outlined">search</span>
      </a>
      <a href="<?= htmlspecialchars($base) ?>/notifications" class="mobile-icon-btn" aria-label="Notifications">
        <span class="material-symbols-outlined">notifications</span>
      </a>
      <a href="<?= htmlspecialchars($base) ?>/profile" class="mobile-icon-btn" aria-label="Mon profil">
        <span class="material-symbols-outlined">person</span>
      </a>
    </div>
  </header>

  <main class="mobile-binome-page">
    <section class="mobile-binome-intro">
      <span class="mobile-binome-eyebrow"><span class="material-symbols-outlined">handshake</span> Entraide étudiante</span>
      <h1>Trouvez votre binôme idéal</h1>
      <p><?= $isFirstYear
        ? "Trouvez un mentor de votre filière pour vous accompagner dans votre première année."
        : "Partagez votre expérience et accompagnez des étudiants de première année." ?></p>
    </section>

    <?php if ($flashSuccess !== '' || $flashError !== ''): ?>
      <div class="mobile-binome-feedback<?= $flashError !== '' ? ' is-error' : '' ?>" role="status">
        <span class="material-symbols-outlined"><?= $flashError !== '' ? 'error' : 'check_circle' ?></span>
        <span><?= htmlspecialchars($flashError !== '' ? $flashError : $flashSuccess, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    <?php endif; ?>

    <?php if ($isEligible): ?>
    <nav class="mobile-feed-tabs mobile-binome-tabs" aria-label="Sections du binômage">
      <?php if ($isFirstYear): ?>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=mentor" class="mobile-tab-pill <?= $activeTab === 'mentor' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined">school</span><span>Mon mentor</span>
        </a>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=candidats" class="mobile-tab-pill <?= $activeTab === 'candidats' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined">person_search</span><span>Mentors</span>
        </a>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=demandes" class="mobile-tab-pill <?= $activeTab === 'demandes' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined">outgoing_mail</span><span>Demandes</span>
          <?php if (!empty($outgoingRequests)): ?><span class="mobile-binome-count"><?= count($outgoingRequests) ?></span><?php endif; ?>
        </a>
      <?php else: ?>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=mentores" class="mobile-tab-pill <?= $activeTab === 'mentores' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined">groups</span><span>Mes mentorés</span>
          <span class="mobile-binome-count"><?= count($mentees) ?></span>
        </a>
        <a href="<?= htmlspecialchars($base) ?>/binomes?tab=demandes" class="mobile-tab-pill <?= $activeTab === 'demandes' ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined">inbox</span><span>Demandes reçues</span>
          <?php if (!empty($pendingRequests)): ?><span class="mobile-binome-count is-alert"><?= count($pendingRequests) ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
    </nav>
    <?php endif; ?>

    <!-- CONTENU ONGLET 1 (1ÈRE ANNÉE) : MON MENTOR -->
    <?php if (!$isEligible): ?>
      <div class="mobile-binome-empty">
        <span class="material-symbols-outlined">school</span>
        <h2>Binômage réservé aux étudiants</h2>
        <p>Le programme de mentorat est disponible pour les étudiants ayant une filière renseignée.</p>
      </div>
    <?php elseif ($isFirstYear && $activeTab === 'mentor'): ?>
      <?php if ($mentor): ?>
        <article class="mobile-binome-card mobile-post-card">
          <div class="mobile-binome-person">
            <?= renderAvatar($mentor['mentor_prenom'], $mentor['mentor_nom'], (string)($mentor['mentor_avatar'] ?? null), 52) ?>
            <div>
              <div class="mobile-binome-name">
                <strong><?= htmlspecialchars($mentor['mentor_prenom'] . ' ' . $mentor['mentor_nom']) ?></strong>
                <?= renderUserBadges([['code' => 'mentor', 'label' => 'Mentor', 'icon' => 'volunteer_activism', 'class' => 'badge-mentor', 'priority' => 1]], 1) ?>
              </div>
              <span class="mobile-binome-subtitle"><?= htmlspecialchars((string)($mentor['filiere'] ?? '')) ?> · <?= (int)($mentor['mentor_annee'] ?? 2) ?>e année</span>
            </div>
          </div>
          <p class="mobile-binome-description">Votre binômage est actif. Vous pouvez contacter votre mentor pour échanger sur vos cours et votre parcours.</p>
          <div class="mobile-binome-actions">
            <a class="mobile-binome-primary" href="<?= htmlspecialchars($base) ?>/messages?user=<?= (int)$mentor['mentor_id'] ?>">
              <span class="material-symbols-outlined">chat</span> Contacter mon mentor
            </a>
            <a class="mobile-binome-secondary" href="<?= htmlspecialchars($base) ?>/profile?id=<?= (int)$mentor['mentor_id'] ?>">Voir le profil</a>
          </div>
        </article>
      <?php else: ?>
        <div class="mobile-binome-empty">
          <span class="material-symbols-outlined">school</span>
          <h2>Pas encore de mentor</h2>
          <p>Consultez les mentors disponibles de votre filière et envoyez une demande.</p>
          <a class="mobile-binome-primary" href="<?= htmlspecialchars($base) ?>/binomes?tab=candidats">Trouver un mentor</a>
        </div>
      <?php endif; ?>

    <!-- CONTENU ONGLET 2 (1ÈRE ANNÉE) : CANDIDATS MENTORS -->
    <?php elseif ($isFirstYear && $activeTab === 'candidats'): ?>
      <?php if (empty($candidates)): ?>
        <div class="mobile-binome-empty">
          <span class="material-symbols-outlined">person_search</span>
          <h2>Aucun mentor disponible</h2>
          <p>Nous n’avons pas trouvé de mentor avec des places disponibles dans votre filière pour le moment.</p>
        </div>
      <?php else: ?>
        <div class="mobile-binome-list">
          <?php foreach ($candidates as $cand):
            $candId = (int)$cand['id'];
            $candName = trim($cand['prenom'] . ' ' . $cand['nom']);
            $mentorCount = (int)($cand['mentor_count'] ?? 0);
          ?>
            <article class="mobile-binome-card mobile-post-card">
              <div class="mobile-binome-card-head">
                <div class="mobile-binome-person">
                  <?= renderAvatar($cand['prenom'], $cand['nom'], (string)($cand['avatar_url'] ?? null), 48) ?>
                  <div>
                    <div class="mobile-binome-name">
                      <strong><?= htmlspecialchars($candName) ?></strong>
                      <?= renderUserBadges(getUserBadges($cand), 2) ?>
                    </div>
                    <span class="mobile-binome-subtitle"><?= htmlspecialchars((string)($cand['filiere'] ?? '')) ?> · <?= (int)($cand['annee'] ?? 2) ?>e année</span>
                  </div>
                </div>
                <span class="mobile-binome-capacity"><span class="material-symbols-outlined">group</span><?= $mentorCount ?>/3</span>
              </div>
              <p class="mobile-binome-description">Mentor étudiant disponible pour vous accompagner dans votre parcours au sein de la filière.</p>
              <div class="mobile-binome-actions">
                <form method="post" action="<?= htmlspecialchars($base) ?>/binomes/action">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="mentor_id" value="<?= $candId ?>">
                  <input type="hidden" name="action" value="send">
                  <input type="hidden" name="return_url" value="binomage?tab=candidats">
                  <button class="mobile-binome-primary" type="submit">
                    <span class="material-symbols-outlined">person_add</span> Proposer un binôme
                  </button>
                </form>
                <a class="mobile-binome-secondary" href="<?= htmlspecialchars($base) ?>/profile?id=<?= $candId ?>">Voir le profil</a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <!-- Demandes envoyées par un étudiant de première année -->
    <?php elseif ($isFirstYear && $activeTab === 'demandes'): ?>
      <?php if (empty($outgoingRequests)): ?>
        <div class="mobile-binome-empty">
          <span class="material-symbols-outlined">outgoing_mail</span>
          <h2>Aucune demande en cours</h2>
          <p>Les demandes envoyées aux mentors apparaîtront ici.</p>
        </div>
      <?php else: ?>
        <div class="mobile-binome-list">
          <?php foreach ($outgoingRequests as $request): ?>
            <article class="mobile-binome-card mobile-post-card">
              <div class="mobile-binome-person">
                <?= renderAvatar($request['mentor_prenom'], $request['mentor_nom'], (string)($request['mentor_avatar'] ?? null), 44) ?>
                <div>
                  <div class="mobile-binome-name"><strong><?= htmlspecialchars($request['mentor_prenom'] . ' ' . $request['mentor_nom']) ?></strong></div>
                  <span class="mobile-binome-subtitle"><?= htmlspecialchars((string)($request['filiere'] ?? '')) ?> · <?= (int)($request['mentor_annee'] ?? 2) ?>e année</span>
                </div>
              </div>
              <?php if (!empty($request['message_demande'])): ?>
                <p class="mobile-binome-description"><?= htmlspecialchars((string)$request['message_demande']) ?></p>
              <?php endif; ?>
              <div class="mobile-binome-request-status"><span class="material-symbols-outlined">schedule</span> En attente de réponse</div>
              <form method="post" action="<?= htmlspecialchars($base) ?>/binomes/action">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="relation_id" value="<?= (int)$request['id'] ?>">
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="return_url" value="binomage?tab=demandes">
                <button class="mobile-binome-secondary mobile-binome-cancel" type="submit">Annuler la demande</button>
              </form>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <!-- CONTENU ONGLET 1 (2ÈME ANNÉE) : MES MENTORÉS -->
    <?php elseif (!$isFirstYear && $activeTab === 'mentores'): ?>
      <?php if (empty($mentees)): ?>
        <div class="mobile-binome-empty">
          <span class="material-symbols-outlined">group</span>
          <h2>Aucun mentoré pour le moment</h2>
          <p>Vous pouvez accompagner jusqu’à trois étudiants de première année.</p>
        </div>
      <?php else: ?>
        <div class="mobile-binome-list">
          <?php foreach ($mentees as $m):
            $mId = (int)$m['mentore_id'];
            $mName = trim($m['mentore_prenom'] . ' ' . $m['mentore_nom']);
          ?>
            <article class="mobile-binome-card mobile-post-card">
              <div class="mobile-binome-person">
                <?= renderAvatar($m['mentore_prenom'], $m['mentore_nom'], (string)($m['mentore_avatar'] ?? null), 48) ?>
                <div>
                  <div class="mobile-binome-name">
                    <strong><?= htmlspecialchars($mName) ?></strong>
                    <?= renderUserBadges([['code' => 'mentore', 'label' => 'Mentoré', 'icon' => 'group', 'class' => 'badge-mentore', 'priority' => 1]], 1) ?>
                  </div>
                  <span class="mobile-binome-subtitle">1re année · <?= htmlspecialchars((string)($m['filiere'] ?? '')) ?></span>
                </div>
              </div>
              <div class="mobile-binome-actions">
                <a class="mobile-binome-primary" href="<?= htmlspecialchars($base) ?>/messages?user=<?= $mId ?>">
                  <span class="material-symbols-outlined">chat</span> Contacter
                </a>
                <a class="mobile-binome-secondary" href="<?= htmlspecialchars($base) ?>/profile?id=<?= $mId ?>">Voir le profil</a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <!-- CONTENU ONGLET 2 (2ÈME ANNÉE) : DEMANDES REÇUES -->
    <?php elseif (!$isFirstYear && $activeTab === 'demandes'): ?>
      <?php if (empty($pendingRequests)): ?>
        <div class="mobile-binome-empty">
          <span class="material-symbols-outlined">inbox</span>
          <h2>Aucune demande en attente</h2>
          <p>Les nouvelles demandes de mentorat apparaîtront ici.</p>
        </div>
      <?php else: ?>
        <div class="mobile-binome-list">
          <?php foreach ($pendingRequests as $p):
            $pId = (int)$p['id'];
            $pName = trim($p['mentore_prenom'] . ' ' . $p['mentore_nom']);
            $returnTab = 'binomage?tab=demandes';
          ?>
            <article class="mobile-binome-card mobile-post-card">
              <div class="mobile-binome-person">
                <?= renderAvatar($p['mentore_prenom'], $p['mentore_nom'], (string)($p['mentore_avatar'] ?? null), 44) ?>
                <div>
                  <div class="mobile-binome-name"><strong><?= htmlspecialchars($pName) ?></strong></div>
                  <span class="mobile-binome-subtitle">1re année · <?= htmlspecialchars((string)($p['filiere'] ?? '')) ?></span>
                </div>
              </div>
              <?php if (!empty($p['message_demande'])): ?>
                <p class="mobile-binome-description"><?= htmlspecialchars((string)$p['message_demande']) ?></p>
              <?php endif; ?>
              <div class="mobile-binome-actions">
                <?php foreach (['accept' => 'Accepter', 'refuse' => 'Décliner'] as $action => $label): ?>
                  <form method="post" action="<?= htmlspecialchars($base) ?>/binomes/action">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="relation_id" value="<?= $pId ?>">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <input type="hidden" name="return_url" value="<?= $returnTab ?>">
                    <button class="<?= $action === 'accept' ? 'mobile-binome-primary' : 'mobile-binome-secondary' ?>" type="submit"><?= $label ?></button>
                  </form>
                <?php endforeach; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <div class="mobile-binome-empty">
        <span class="material-symbols-outlined">school</span>
        <h2>Cette section est indisponible</h2>
        <p>Choisissez une section de binômage pour continuer.</p>
      </div>
    <?php endif; ?>
  </main>

  <!-- Bottom Navigation Bar Mobile -->
  <?php include ROOT_PATH . '/resources/views/smartphone/partials/mobile-nav.php'; ?>

  <script src="<?= htmlspecialchars($asset) ?>/js/feedback.js" defer></script>
</body>
</html>
