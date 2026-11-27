<?php
/**
 * ==============================================================
 * resources/views/desktop/friends/index.php
 * Camarades & Réseau d'Entraide Universitaire · EPI Tchach
 * Design Campus Hub (Teal #00685f, Amber #fea619)
 * ==============================================================
 *
 * @var string|null $baseUrl
 * @var string|null $assetBase
 * @var array|null $targetUser
 * @var array|null $friends
 * @var array|null $pendingRequests
 * @var array|null $suggestions
 * @var bool|null $isOwnProfile
 * @var int|null $unreadMessagesCount
 * @var string|null $csrfToken
 */

$base = is_string($baseUrl ?? null) ? $baseUrl : '';
$asset = is_string($assetBase ?? null)
  ? $assetBase
  : ($base !== '' ? $base . '/public/assets' : '/public/assets');

$targetUser = is_array($targetUser ?? null) ? $targetUser : [];
$friends = is_array($friends ?? null) ? $friends : [];
$pendingRequests = is_array($pendingRequests ?? null) ? $pendingRequests : [];
$outgoingRequests = is_array($outgoingRequests ?? null) ? $outgoingRequests : [];
$allCampusUsers = is_array($allCampusUsers ?? null) ? $allCampusUsers : [];
$filieres = is_array($filieres ?? null) ? $filieres : [];
$suggestions = is_array($suggestions ?? null) ? $suggestions : [];
$isOwnProfile = (bool)($isOwnProfile ?? false);
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$unreadMessagesCount = max(0, (int)($unreadMessagesCount ?? 0));
$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : ($_SESSION['csrf_token'] ?? '');

$targetName = trim(($targetUser['prenom'] ?? '') . ' ' . ($targetUser['nom'] ?? ''));
$targetAvatar = !empty($targetUser['avatar_url'])
  ? url('public/' . ltrim((string)$targetUser['avatar_url'], '/'))
  : '';
$targetInitial = strtoupper(mb_substr((string)($targetUser['prenom'] ?? 'M'), 0, 1) . mb_substr((string)($targetUser['nom'] ?? ''), 0, 1));
$currentUserName = trim(($_SESSION['user_prenom'] ?? '') . ' ' . ($_SESSION['user_nom'] ?? ''));

$roleLabels = [
    'etudiant' => 'Étudiant',
    'professeur' => 'Professeur',
    'moderateur' => 'Modérateur',
    'administrateur' => 'Administrateur',
    'delegue_general' => 'Délégué Général',
    'delegue_de_classe' => 'Délégué de Classe',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $isOwnProfile ? 'Camarades & Réseau d\'Entraide' : 'Amis de ' . htmlspecialchars($targetName) ?> · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($asset) ?>/images/logo_epi.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/community-shell.css" />
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/salon.css?v=<?= (int)filemtime(ROOT_PATH . '/public/assets/css/desktop/salon.css') ?>" />
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/friends.css?v=<?= (int)filemtime(ROOT_PATH . '/public/assets/css/desktop/friends.css') ?>" />
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/feedback.css" />
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body class="community-shell community-salon campus-friends-page" data-base-url="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>">
  <?php include ROOT_PATH . '/resources/views/partials/theme-toggle.php'; ?>
  <?php include ROOT_PATH . '/resources/views/partials/feedback-toast.php'; ?>

  <!-- Signature tricolore EPI -->
  <div class="tricolor-bar"></div>

  <!-- Topbar Header -->
  <header class="epi-topbar">
    <div class="epi-topbar-inner">
      <div class="epi-topbar-left">
        <a class="epi-brand" href="<?= htmlspecialchars($base) ?>/salon" aria-label="Accueil EPI Tchach">
          <div class="epi-brand-icon">
            <img src="<?= htmlspecialchars($asset) ?>/images/logo.jpeg" alt="EPI" />
          </div>
          <span class="epi-brand-title">EPI <span class="accent">Tchach</span></span>
        </a>
        <a class="epi-community-pill" href="<?= htmlspecialchars($base) ?>/profile">
          <span>u/<?= htmlspecialchars(strtolower(preg_replace('/[^a-zA-Z0-9_.]/', '', str_replace(' ', '.', $currentUserName)))) ?></span>
        </a>
      </div>

      <div class="epi-topbar-center">
        <span class="epi-topbar-brand-title">Réseau Universitaire</span>
      </div>

      <div class="epi-topbar-right">
        <a class="epi-icon-action" href="<?= htmlspecialchars($base) ?>/messages" aria-label="Messagerie" title="Messagerie">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
          <?php if ($unreadMessagesCount > 0): ?><span class="epi-badge-count"><?= $unreadMessagesCount > 99 ? '99+' : (int)$unreadMessagesCount ?></span><?php endif; ?>
        </a>
        <a class="epi-icon-action" href="<?= htmlspecialchars($base) ?>/salon" aria-label="Fil d'actualité" title="Fil d'actualité">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
        </a>
        <a class="epi-icon-action" href="<?= htmlspecialchars($base) ?>/notifications" aria-label="Notifications" title="Notifications">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        </a>
      </div>
    </div>
  </header>

  <!-- 2-Column Responsive Layout -->
  <div class="epi-salon-grid">
    <!-- LEFT SIDEBAR UNIFIÉE -->
    <?php 
      $activeNav = 'amis';
      include ROOT_PATH . '/resources/views/desktop/partials/desktop-sidebar.php'; 
    ?>

    <!-- CENTER FEED / MAIN -->
    <main class="epi-main-feed">
      <!-- Flash alerts -->
      <?php if (!empty($flashSuccess)): ?>
        <div class="campus-alert is-success" role="status">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          <span><?= htmlspecialchars($flashSuccess) ?></span>
        </div>
      <?php endif; ?>
      <?php if (!empty($flashError)): ?>
        <div class="campus-alert is-error" role="alert">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <span><?= htmlspecialchars($flashError) ?></span>
        </div>
      <?php endif; ?>

      <!-- 1. Hero Campus Header Card -->
      <section class="campus-network-hero">
        <div class="campus-hero-content">
          <div class="campus-hero-badge">
            <span class="campus-badge-dot"></span>
            <span>Réseau Étudiant EPI</span>
          </div>
          <h1 class="campus-hero-title"><?= $isOwnProfile ? 'Mes Amis & Contacts Campus' : 'Amis de ' . htmlspecialchars($targetName) ?></h1>
          <p class="campus-hero-subtitle">
            <?= $isOwnProfile ? 'Gérez vos relations universitaires, répondez à vos demandes d\'amis et explorez l\'annuaire complet du campus.' : 'Découvrez les contacts et camarades de ce profil.' ?>
          </p>
        </div>
        <div class="campus-hero-actions">
          <a href="<?= htmlspecialchars($base) ?>/messages" class="campus-hero-btn secondary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <span>Ouvrir la messagerie</span>
          </a>
        </div>
      </section>

      <!-- 2. Segmented Navigation Bar -->
      <div class="campus-nav-toolbar">
        <div class="campus-tabs-segment" role="tablist">
          <button type="button" class="campus-tab is-active" data-tab-target="tab-friends" role="tab" aria-selected="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span>Mes Amis</span>
            <span class="campus-tab-badge"><?= count($friends) ?></span>
          </button>
          <?php if ($isOwnProfile): ?>
            <?php $totalRequests = count($pendingRequests) + count($outgoingRequests); ?>
            <button type="button" class="campus-tab" data-tab-target="tab-requests" role="tab" aria-selected="false">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>
              <span>Demandes d'amis</span>
              <?php if ($totalRequests > 0): ?>
                <span class="campus-tab-badge is-urgent"><?= $totalRequests ?></span>
              <?php endif; ?>
            </button>
            <button type="button" class="campus-tab" data-tab-target="tab-directory" role="tab" aria-selected="false">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              <span>Annuaire du Campus</span>
              <span class="campus-tab-badge"><?= count($allCampusUsers) ?></span>
            </button>
          <?php endif; ?>
        </div>

        <div class="campus-search-filter">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="search" id="friendsSearchInput" placeholder="Filtrer mes amis..." autocomplete="off">
        </div>
      </div>

      <!-- TAB 1 : MES AMIS -->
      <section class="campus-tab-pane is-active" id="tab-friends">
        <?php if (!$friends): ?>
          <div class="campus-empty-box">
            <div class="campus-empty-icon">👥</div>
            <h3>Aucun ami pour le moment</h3>
            <p>Utilisez l'annuaire du campus pour rechercher vos camarades de classe et leur envoyer une demande d'amitié.</p>
          </div>
        <?php else: ?>
          <div class="campus-friends-grid" id="friendsGrid">
            <?php foreach ($friends as $friend):
              $fId = (int)$friend['id'];
              $fName = trim($friend['prenom'] . ' ' . $friend['nom']);
              $fAvatar = !empty($friend['avatar_url'])
                ? url('public/' . ltrim((string)$friend['avatar_url'], '/'))
                : '';
              $fRole = $roleLabels[$friend['role']] ?? ucfirst((string)$friend['role']);
              $fInitials = mb_substr((string)$friend['prenom'], 0, 1) . mb_substr((string)$friend['nom'], 0, 1);
            ?>
              <div class="campus-friend-card" data-search-text="<?= htmlspecialchars(mb_strtolower($fName . ' ' . $fRole . ' ' . ($friend['filiere'] ?? ''))) ?>">
                <div class="campus-friend-card-top">
                  <div class="campus-friend-avatar">
                    <?php if ($fAvatar !== ''): ?>
                      <img src="<?= htmlspecialchars($fAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                    <?php else: ?>
                      <span><?= htmlspecialchars($fInitials) ?></span>
                    <?php endif; ?>
                    <span class="campus-online-dot" title="Actif"></span>
                  </div>
                  <div class="campus-friend-meta">
                    <a href="<?= htmlspecialchars($base) ?>/profile/<?= $fId ?>" class="campus-friend-name"><?= htmlspecialchars($fName) ?></a>
                    <span class="campus-friend-role"><?= htmlspecialchars($fRole) ?><?= !empty($friend['filiere']) ? ' • ' . htmlspecialchars($friend['filiere']) : '' ?></span>
                  </div>
                </div>

                <div class="campus-friend-actions">
                  <a href="<?= htmlspecialchars($base) ?>/messages?user=<?= $fId ?>" class="campus-action-btn primary" title="Envoyer un message direct">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                    <span>Discuter</span>
                  </a>
                  <a href="<?= htmlspecialchars($base) ?>/profile/<?= $fId ?>" class="campus-action-btn secondary" title="Voir le profil">
                    <span>Profil</span>
                  </a>
                  <?php if ($isOwnProfile): ?>
                    <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action" onsubmit="return confirm('Retirer ce membre de vos amis ?')">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="target_user_id" value="<?= $fId ?>">
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="return_url" value="friends">
                      <button type="submit" class="campus-action-btn danger" title="Retirer des amis">
                        ✕
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- TAB 2 : DEMANDES D'AMIS (REÇUES & ENVOYÉES) -->
      <?php if ($isOwnProfile): ?>
        <section class="campus-tab-pane" id="tab-requests" hidden>
          
          <!-- Sous-section A : Demandes reçues -->
          <div style="margin-bottom:2rem;">
            <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1rem;">
              <span class="material-symbols-outlined" style="color:var(--primary, #00685f);">move_to_inbox</span>
              <h3 style="margin:0; font-size:1.1rem; font-weight:700;">Demandes reçues (<?= count($pendingRequests) ?>)</h3>
            </div>

            <?php if (!$pendingRequests): ?>
              <div class="campus-empty-box" style="padding:2rem 1.5rem;">
                <div class="campus-empty-icon">📬</div>
                <h4>Aucune demande reçue en attente</h4>
                <p>Vos futures invitations reçues s'afficheront ici.</p>
              </div>
            <?php else: ?>
              <div class="campus-requests-list">
                <?php foreach ($pendingRequests as $req):
                  $rId = (int)$req['id'];
                  $rName = trim($req['prenom'] . ' ' . $req['nom']);
                  $rAvatar = !empty($req['avatar_url'])
                    ? url('public/' . ltrim((string)$req['avatar_url'], '/'))
                    : '';
                  $rRole = $roleLabels[$req['role']] ?? ucfirst((string)$req['role']);
                  $rInitials = mb_substr((string)$req['prenom'], 0, 1) . mb_substr((string)$req['nom'], 0, 1);
                ?>
                  <div class="campus-request-card">
                    <div class="campus-request-user">
                      <div class="campus-friend-avatar">
                        <?php if ($rAvatar !== ''): ?>
                          <img src="<?= htmlspecialchars($rAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                        <?php else: ?>
                          <span><?= htmlspecialchars($rInitials) ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="campus-request-info">
                        <strong><?= htmlspecialchars($rName) ?></strong>
                        <span><?= htmlspecialchars($rRole) ?><?= !empty($req['filiere']) ? ' • ' . htmlspecialchars($req['filiere']) : '' ?></span>
                        <small>Souhaite vous ajouter à ses amis</small>
                      </div>
                    </div>
                    <div class="campus-request-buttons">
                      <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_user_id" value="<?= $rId ?>">
                        <input type="hidden" name="action" value="accept">
                        <input type="hidden" name="return_url" value="friends">
                        <button type="submit" class="campus-btn-accept">Accepter</button>
                      </form>
                      <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_user_id" value="<?= $rId ?>">
                        <input type="hidden" name="action" value="decline">
                        <input type="hidden" name="return_url" value="friends">
                        <button type="submit" class="campus-btn-decline">Refuser</button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Sous-section B : Demandes envoyées -->
          <div>
            <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1rem;">
              <span class="material-symbols-outlined" style="color:var(--primary, #00685f);">outbox</span>
              <h3 style="margin:0; font-size:1.1rem; font-weight:700;">Demandes envoyées en attente (<?= count($outgoingRequests) ?>)</h3>
            </div>

            <?php if (!$outgoingRequests): ?>
              <div class="campus-empty-box" style="padding:2rem 1.5rem;">
                <div class="campus-empty-icon">📤</div>
                <h4>Aucune demande envoyée en attente</h4>
                <p>Vos demandes en attente de réponse apparaîtront ici.</p>
              </div>
            <?php else: ?>
              <div class="campus-requests-list">
                <?php foreach ($outgoingRequests as $outReq):
                  $outId = (int)$outReq['id'];
                  $outName = trim($outReq['prenom'] . ' ' . $outReq['nom']);
                  $outAvatar = !empty($outReq['avatar_url'])
                    ? url('public/' . ltrim((string)$outReq['avatar_url'], '/'))
                    : '';
                  $outRole = $roleLabels[$outReq['role']] ?? ucfirst((string)$outReq['role']);
                  $outInitials = mb_substr((string)$outReq['prenom'], 0, 1) . mb_substr((string)$outReq['nom'], 0, 1);
                ?>
                  <div class="campus-request-card">
                    <div class="campus-request-user">
                      <div class="campus-friend-avatar">
                        <?php if ($outAvatar !== ''): ?>
                          <img src="<?= htmlspecialchars($outAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                        <?php else: ?>
                          <span><?= htmlspecialchars($outInitials) ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="campus-request-info">
                        <strong><?= htmlspecialchars($outName) ?></strong>
                        <span><?= htmlspecialchars($outRole) ?><?= !empty($outReq['filiere']) ? ' • ' . htmlspecialchars($outReq['filiere']) : '' ?></span>
                        <small style="color:#d97706;">⏳ Demande envoyée — En attente de validation</small>
                      </div>
                    </div>
                    <div class="campus-request-buttons">
                      <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_user_id" value="<?= $outId ?>">
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="return_url" value="friends">
                        <button type="submit" class="campus-action-btn secondary" style="font-size:0.8rem; padding:0.4rem 0.8rem;">Annuler l'invitation</button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

        </section>

        <!-- TAB 3 : ANNUAIRE DU CAMPUS (TOUS LES UTILISATEURS AVEC FILTRES) -->
        <section class="campus-tab-pane" id="tab-directory" hidden>
          <div style="background:var(--profile-card-bg, #fff); border:1px solid var(--profile-border, #e2e8f0); border-radius:16px; padding:1.25rem; margin-bottom:1.5rem;">
            <div style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center;">
              <div style="flex:2; min-width:220px; position:relative;">
                <input type="search" id="dirSearchInput" placeholder="Rechercher par nom, prénom..." class="form-control" style="width:100%; padding:0.6rem 0.85rem; border-radius:10px; border:1px solid var(--profile-border, #cbd5e1); font-size:0.9rem;" autocomplete="off">
              </div>
              <div style="flex:1; min-width:180px;">
                <select id="dirFiliereFilter" class="form-control" style="width:100%; padding:0.6rem 0.85rem; border-radius:10px; border:1px solid var(--profile-border, #cbd5e1); font-size:0.9rem;">
                  <option value="">Toutes les filières</option>
                  <?php foreach ($filieres as $fItem): ?>
                    <option value="<?= htmlspecialchars(mb_strtolower($fItem['nom'])) ?>"><?= htmlspecialchars($fItem['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="flex:1; min-width:150px;">
                <select id="dirRoleFilter" class="form-control" style="width:100%; padding:0.6rem 0.85rem; border-radius:10px; border:1px solid var(--profile-border, #cbd5e1); font-size:0.9rem;">
                  <option value="">Tous les rôles</option>
                  <option value="etudiant">Étudiants</option>
                  <option value="professeur">Professeurs</option>
                  <option value="delegue">Délégués</option>
                  <option value="administrateur">Administration</option>
                </select>
              </div>
            </div>
          </div>

          <?php if (empty($allCampusUsers)): ?>
            <div class="campus-empty-box">
              <div class="campus-empty-icon">🎓</div>
              <h3>Aucun utilisateur trouvé</h3>
              <p>L'annuaire universitaire n'a retourné aucun membre actif.</p>
            </div>
          <?php else: ?>
            <div class="campus-friends-grid" id="directoryGrid">
              <?php foreach ($allCampusUsers as $u):
                $uId = (int)$u['id'];
                $uName = trim($u['prenom'] . ' ' . $u['nom']);
                $uAvatar = !empty($u['avatar_url'])
                  ? url('public/' . ltrim((string)$u['avatar_url'], '/'))
                  : '';
                $uRole = $roleLabels[$u['role']] ?? ucfirst((string)$u['role']);
                $uFiliere = (string)($u['filiere'] ?? '');
                $uInitials = mb_substr((string)$u['prenom'], 0, 1) . mb_substr((string)$u['nom'], 0, 1);
                $isFriend = ($u['friend_status'] === 'accepte');
                $isPendingSent = ($u['friend_status'] === 'en_attente' && (int)$u['requested_by'] === $currentUserId);
                $isPendingReceived = ($u['friend_status'] === 'en_attente' && (int)$u['requested_by'] !== $currentUserId);
              ?>
                <div class="campus-friend-card dir-user-card" 
                     data-name="<?= htmlspecialchars(mb_strtolower($uName)) ?>"
                     data-filiere="<?= htmlspecialchars(mb_strtolower($uFiliere)) ?>"
                     data-role="<?= htmlspecialchars(mb_strtolower((string)$u['role'])) ?>">
                  
                  <div class="campus-friend-card-top">
                    <div class="campus-friend-avatar">
                      <?php if ($uAvatar !== ''): ?>
                        <img src="<?= htmlspecialchars($uAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
                      <?php else: ?>
                        <span><?= htmlspecialchars($uInitials) ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="campus-friend-meta">
                      <a href="<?= htmlspecialchars($base) ?>/profile/<?= $uId ?>" class="campus-friend-name"><?= htmlspecialchars($uName) ?></a>
                      <span class="campus-friend-role"><?= htmlspecialchars($uRole) ?><?= $uFiliere !== '' ? ' • ' . htmlspecialchars($uFiliere) : '' ?></span>
                      <?php if (!empty($u['annee'])): ?>
                        <small style="color:var(--profile-text-muted, #64748b);"><?= (int)$u['annee'] ?>ème année</small>
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="campus-friend-actions" style="margin-top:0.75rem;">
                    <?php if ($isFriend): ?>
                      <span style="font-size:0.75rem; font-weight:700; color:#059669; background:rgba(5,150,105,0.1); padding:0.3rem 0.6rem; border-radius:8px; display:inline-flex; align-items:center; gap:3px;">
                        ✓ Ami
                      </span>
                      <a href="<?= htmlspecialchars($base) ?>/messages?user=<?= $uId ?>" class="campus-action-btn primary" title="Message">
                        <span>Discuter</span>
                      </a>
                      <a href="<?= htmlspecialchars($base) ?>/profile/<?= $uId ?>" class="campus-action-btn secondary">
                        <span>Profil</span>
                      </a>
                    <?php elseif ($isPendingSent): ?>
                      <span style="font-size:0.75rem; font-weight:700; color:#d97706; background:rgba(217,119,6,0.1); padding:0.3rem 0.6rem; border-radius:8px;">
                        ⏳ Demande envoyée
                      </span>
                      <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_user_id" value="<?= $uId ?>">
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="return_url" value="friends">
                        <button type="submit" class="campus-action-btn secondary" style="font-size:0.75rem;">Annuler</button>
                      </form>
                      <a href="<?= htmlspecialchars($base) ?>/profile/<?= $uId ?>" class="campus-action-btn secondary">
                        <span>Profil</span>
                      </a>
                    <?php elseif ($isPendingReceived): ?>
                      <span style="font-size:0.75rem; font-weight:700; color:#0284c7; background:rgba(2,132,199,0.1); padding:0.3rem 0.6rem; border-radius:8px;">
                        📬 Vous a invité
                      </span>
                      <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_user_id" value="<?= $uId ?>">
                        <input type="hidden" name="action" value="accept">
                        <input type="hidden" name="return_url" value="friends">
                        <button type="submit" class="campus-btn-accept" style="padding:0.3rem 0.6rem; font-size:0.75rem;">Accepter</button>
                      </form>
                      <a href="<?= htmlspecialchars($base) ?>/profile/<?= $uId ?>" class="campus-action-btn secondary">
                        <span>Profil</span>
                      </a>
                    <?php else: ?>
                      <form method="post" action="<?= htmlspecialchars($base) ?>/friends/action" style="flex:1;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_user_id" value="<?= $uId ?>">
                        <input type="hidden" name="action" value="request">
                        <input type="hidden" name="return_url" value="friends">
                        <button type="submit" class="campus-action-btn primary w-full" style="justify-content:center;">
                          + Ajouter en ami
                        </button>
                      </form>
                      <a href="<?= htmlspecialchars($base) ?>/profile/<?= $uId ?>" class="campus-action-btn secondary">
                        <span>Profil</span>
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </main>

    <!-- RIGHT SIDEBAR -->
    <aside class="epi-sidebar-right">
      <div class="campus-sidebar-card">
        <div class="campus-card-header">
          <span class="campus-card-icon">🏛️</span>
          <h4>Communauté Campus EPI</h4>
        </div>
        <p class="campus-card-body">
          Échangez avec l'ensemble des étudiants et enseignants de toutes les filières, créez des liens d'amitié solides et enrichissez votre réseau universitaire.
        </p>
      </div>

      <div class="campus-sidebar-card">
        <div class="campus-card-header">
          <span class="campus-card-icon">📜</span>
          <h4>Charte de la Communauté</h4>
        </div>
        <ul class="campus-card-list">
          <li>Bienveillance et respect mutuel dans tous les échanges.</li>
          <li>Partage solidaire d'expériences académiques.</li>
          <li>Confidentialité des conversations privées.</li>
        </ul>
      </div>
    </aside>
  </div>

  <script>
    // Tab switching behavior
    const tabs = document.querySelectorAll('[data-tab-target]');
    const panes = document.querySelectorAll('.campus-tab-pane');

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => {
          t.classList.remove('is-active');
          t.setAttribute('aria-selected', 'false');
        });
        panes.forEach(p => p.hidden = true);

        tab.classList.add('is-active');
        tab.setAttribute('aria-selected', 'true');
        const targetPane = document.getElementById(tab.dataset.tabTarget);
        if (targetPane) {
          targetPane.hidden = false;
        }
      });
    });

    // Real-time search filter in friends list
    const searchInput = document.getElementById('friendsSearchInput');
    const friendCards = document.querySelectorAll('#friendsGrid .campus-friend-card[data-search-text]');
    if (searchInput) {
      searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim().toLowerCase();
        friendCards.forEach(card => {
          const text = card.dataset.searchText || '';
          card.style.display = text.includes(query) ? '' : 'none';
        });
      });
    }

    // Filtres combinés Annuaire Campus (Recherche nom, Filtre filière, Filtre rôle)
    const dirSearchInput = document.getElementById('dirSearchInput');
    const dirFiliereFilter = document.getElementById('dirFiliereFilter');
    const dirRoleFilter = document.getElementById('dirRoleFilter');
    const dirCards = document.querySelectorAll('#directoryGrid .dir-user-card');

    function filterDirectory() {
      const q = dirSearchInput ? dirSearchInput.value.trim().toLowerCase() : '';
      const fil = dirFiliereFilter ? dirFiliereFilter.value.trim().toLowerCase() : '';
      const rol = dirRoleFilter ? dirRoleFilter.value.trim().toLowerCase() : '';

      dirCards.forEach(card => {
        const cName = card.dataset.name || '';
        const cFil = card.dataset.filiere || '';
        const cRol = card.dataset.role || '';

        const matchesName = !q || cName.includes(q);
        const matchesFil = !fil || cFil.includes(fil);
        const matchesRol = !rol || (rol === 'delegue' ? (cRol.includes('delegue')) : cRol === rol);

        if (matchesName && matchesFil && matchesRol) {
          card.style.display = '';
        } else {
          card.style.display = 'none';
        }
      });
    }

    if (dirSearchInput) dirSearchInput.addEventListener('input', filterDirectory);
    if (dirFiliereFilter) dirFiliereFilter.addEventListener('change', filterDirectory);
    if (dirRoleFilter) dirRoleFilter.addEventListener('change', filterDirectory);
  </script>
</body>
</html>
