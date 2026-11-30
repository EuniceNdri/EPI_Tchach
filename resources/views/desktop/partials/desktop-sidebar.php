<?php
/**
 * ==============================================================
 * resources/views/desktop/partials/desktop-sidebar.php
 * Barre latérale unifiée moderne (Style Carte Soft / macOS Dots)
 * ==============================================================
 * 
 * @var string|null $activeNav    'salon' | 'zones' | 'binomes' | 'messages' | 'notifications' | 'amis' | 'profil' | 'admin'
 * @var array|null  $zones        Liste des zones de l'utilisateur
 * @var int|null    $unreadCount
 * @var int|null    $unreadMessagesCount
 */

$base = $base ?? ($baseUrl ?? '');
$asset = $asset ?? ($assetBase ?? ($base . '/public/assets'));
$activeNav = $activeNav ?? 'salon';

$userPrenom = (string)($_SESSION['user_prenom'] ?? 'Étudiant');
$userNom = (string)($_SESSION['user_nom'] ?? '');
$sidebarUserRole = strtolower((string)($_SESSION['user_role'] ?? 'etudiant'));
$userFiliere = (string)($_SESSION['filiere'] ?? 'Campus EPI');
$userAnnee = (int)($_SESSION['annee'] ?? 1);
$sessionAvatarUrl = !empty($_SESSION['user_avatar']) ? url('public/' . ltrim((string)$_SESSION['user_avatar'], '/')) : '';

// Récupération des zones si non fournies
if (!isset($zones) || !is_array($zones)) {
    $zones = [];
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        try {
            $stmt = $GLOBALS['pdo']->query("SELECT id, nom, type_zone, visibilite FROM zones WHERE est_active = 1 ORDER BY date_creation DESC LIMIT 4");
            $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $zones = [];
        }
    }
}

// Récupération des messages non lus si non fournis
if (!isset($unreadMessagesCount)) {
    $unreadMessagesCount = 0;
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO && !empty($_SESSION['user_id'])) {
        try {
            $stmt = $GLOBALS['pdo']->prepare("SELECT COUNT(*) FROM messages_prives WHERE destinataire_id = :uid AND lu = 0");
            $stmt->execute(['uid' => (int)$_SESSION['user_id']]);
            $unreadMessagesCount = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}
    }
}

// Récupération des notifications non lues si non fournies
if (!isset($unreadCount)) {
    $unreadCount = 0;
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO && !empty($_SESSION['user_id'])) {
        try {
            $stmt = $GLOBALS['pdo']->prepare("SELECT COUNT(*) FROM notifications WHERE utilisateur_id = :uid AND lu = 0");
            $stmt->execute(['uid' => (int)$_SESSION['user_id']]);
            $unreadCount = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}
    }
}

$isAdmin = in_array($sidebarUserRole, ['administrateur', 'moderateur', 'delegue_general', 'delegue_de_classe']);
?>
<!-- SIDEBAR UNIFIÉE DESKTOP (Inspirée Design Soft Card / Image 2) -->
<aside class="campus-unified-sidebar" id="campusUnifiedSidebar" aria-label="Navigation latérale principale">
  
  <!-- 1. En-tête macOS Traffic Dots -->
  <div class="sidebar-traffic-header">
    <div class="sidebar-traffic-lights" aria-hidden="true">
      <span class="traffic-dot dot-red" title="Fermer"></span>
      <span class="traffic-dot dot-amber" title="Réduire"></span>
      <span class="traffic-dot dot-green" title="Agrandir"></span>
    </div>
    <span class="sidebar-version-tag">EPI Tchach</span>
    <button type="button" class="sidebar-collapse-btn" data-sidebar-toggle aria-label="Réduire le menu latéral" aria-expanded="true" title="Réduire le menu latéral">
      <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
    </button>
  </div>

  <!-- 2. Carte Profil Utilisateur -->
  <a href="<?= htmlspecialchars($base) ?>/profile" class="sidebar-user-header" title="Accéder à mon profil">
    <div class="sidebar-user-avatar-wrap">
      <?php if (!empty($sessionAvatarUrl)): ?>
        <img src="<?= htmlspecialchars($sessionAvatarUrl) ?>" alt="Avatar" class="sidebar-user-avatar" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"/>
        <div class="sidebar-user-avatar-fallback" style="display:none;"><?= htmlspecialchars(strtoupper(mb_substr($userPrenom, 0, 1))) ?></div>
      <?php else: ?>
        <div class="sidebar-user-avatar-fallback"><?= htmlspecialchars(strtoupper(mb_substr($userPrenom, 0, 1))) ?></div>
      <?php endif; ?>
      <span class="sidebar-user-status-dot" title="En ligne"></span>
    </div>
    <div class="sidebar-user-details">
      <div class="sidebar-user-greeting">Bonjour 👋</div>
      <div class="sidebar-user-name"><?= htmlspecialchars(trim($userPrenom . ' ' . $userNom)) ?></div>
    </div>
    <span class="material-symbols-outlined sidebar-user-chevron">chevron_right</span>
  </a>

  <!-- 3. Navigation Principale (Menu : 6) -->
  <div class="sidebar-nav-section">
    <div class="sidebar-section-header">
      <span class="sidebar-section-title">Menu</span>
      <span class="sidebar-section-count">6</span>
    </div>
    <nav class="sidebar-nav-menu">
      <!-- 1. Fil public / Salon -->
      <a href="<?= htmlspecialchars($base) ?>/salon" class="sidebar-nav-item <?= $activeNav === 'salon' ? 'is-active' : '' ?>" title="Fil public / Salon">
        <span class="material-symbols-outlined sidebar-nav-icon">grid_view</span>
        <span class="sidebar-nav-label">Fil public / Salon</span>
      </a>

      <!-- 2. Zones -->
      <a href="<?= htmlspecialchars($base) ?>/zones" class="sidebar-nav-item <?= $activeNav === 'zones' ? 'is-active' : '' ?>" title="Zones">
        <span class="material-symbols-outlined sidebar-nav-icon">hub</span>
        <span class="sidebar-nav-label">Zones</span>
      </a>
      <?php if (!empty($hasManageableZones)): ?>
        <a href="<?= htmlspecialchars((string)($managedZoneUrl ?? ($base . '/zones/manage')), ENT_QUOTES, 'UTF-8') ?>" class="sidebar-nav-item" title="Gérer cette zone">
          <span class="material-symbols-outlined sidebar-nav-icon">settings</span>
          <span class="sidebar-nav-label">Gérer cette zone</span>
        </a>
      <?php endif; ?>

      <!-- 3. Binômage & Mentorat -->
      <a href="<?= htmlspecialchars($base) ?>/binomes" class="sidebar-nav-item <?= $activeNav === 'binomes' ? 'is-active' : '' ?>" title="Binômage & Mentorat">
        <span class="material-symbols-outlined sidebar-nav-icon">school</span>
        <span class="sidebar-nav-label">Binômage & Mentorat</span>
      </a>

      <!-- 4. Messagerie Privée -->
      <a href="<?= htmlspecialchars($base) ?>/messages" class="sidebar-nav-item <?= $activeNav === 'messages' ? 'is-active' : '' ?>" title="Messagerie">
        <span class="material-symbols-outlined sidebar-nav-icon">chat_bubble_outline</span>
        <span class="sidebar-nav-label">Messagerie</span>
        <?php if ($unreadMessagesCount > 0): ?>
          <span class="sidebar-pill-badge primary"><?= $unreadMessagesCount > 99 ? '99+' : (int)$unreadMessagesCount ?></span>
        <?php endif; ?>
      </a>

      <!-- 5. Notifications -->
      <a href="<?= htmlspecialchars($base) ?>/notifications" class="sidebar-nav-item <?= $activeNav === 'notifications' ? 'is-active' : '' ?>" title="Notifications">
        <span class="material-symbols-outlined sidebar-nav-icon">notifications</span>
        <span class="sidebar-nav-label">Notifications</span>
        <?php if ($unreadCount > 0): ?>
          <span class="sidebar-pill-badge accent"><?= $unreadCount > 99 ? '99+' : (int)$unreadCount ?></span>
        <?php endif; ?>
      </a>

      <!-- 6. Amis & Entraide -->
      <a href="<?= htmlspecialchars($base) ?>/amis" class="sidebar-nav-item <?= $activeNav === 'amis' ? 'is-active' : '' ?>" title="Amis & Entraide">
        <span class="material-symbols-outlined sidebar-nav-icon">diversity_3</span>
        <span class="sidebar-nav-label">Amis & Entraide</span>
      </a>
    </nav>
  </div>

  <!-- 4. Espaces & Salons Populaires / Favoris (Nested Card) -->
  <div class="sidebar-nested-card">
    <div class="sidebar-nested-header">
      <div class="sidebar-nested-title-wrap">
        <span class="sidebar-nested-title">Salons & Espaces</span>
        <span class="sidebar-section-count"><?= count($zones) ?></span>
      </div>
      <button type="button" class="sidebar-add-zone-btn" data-open-create-zone-modal title="Créer un espace ou zone">
        <span class="material-symbols-outlined">add</span>
      </button>
    </div>

    <div class="sidebar-nested-list">
      <?php if (!empty($zones)): ?>
        <?php 
        $colorDots = ['#00685f', '#fea619', '#924628', '#2563eb', '#8b5cf6'];
        foreach ($zones as $i => $z): 
          $dotCol = $colorDots[$i % count($colorDots)];
        ?>
          <a href="<?= htmlspecialchars($base) ?>/salon?zone=<?= (int)$z['id'] ?>" class="sidebar-zone-pill">
            <span class="sidebar-zone-dot" style="background-color: <?= $dotCol ?>;"></span>
            <span class="sidebar-zone-name"><?= htmlspecialchars($z['nom']) ?></span>
            <?php if (($z['visibilite'] ?? '') === 'prive'): ?>
              <span class="material-symbols-outlined sidebar-zone-lock" title="Zone privée">lock</span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <a href="<?= htmlspecialchars($base) ?>/salon" class="sidebar-zone-pill">
          <span class="sidebar-zone-dot" style="background-color: #00685f;"></span>
          <span class="sidebar-zone-name">Général Campus</span>
        </a>
        <a href="<?= htmlspecialchars($base) ?>/salon?category=1" class="sidebar-zone-pill">
          <span class="sidebar-zone-dot" style="background-color: #fea619;"></span>
          <span class="sidebar-zone-name">Entraide & Exercices</span>
        </a>
      <?php endif; ?>

      <button type="button" class="sidebar-zone-action-btn" data-open-create-zone-modal>
        <span class="material-symbols-outlined">add</span>
        <span>Rejoindre ou créer une zone</span>
      </button>
    </div>
  </div>

  <!-- 5. Outils & Paramètres Rapides (Dock horizontal d'icônes) -->
  <div class="sidebar-dock-card">
    <div class="sidebar-dock-header">
      <span class="sidebar-section-title">Outils & Raccourcis</span>
    </div>
    <div class="sidebar-dock-icons">
      <!-- Sauvegardes -->
      <a href="<?= htmlspecialchars($base) ?>/salon?view=saved" class="sidebar-dock-btn" title="Mes Sauvegardes">
        <span class="material-symbols-outlined">bookmark</span>
      </a>

      <!-- Mon Profil -->
      <a href="<?= htmlspecialchars($base) ?>/profile" class="sidebar-dock-btn <?= $activeNav === 'profil' ? 'is-active' : '' ?>" title="Mon Profil">
        <span class="material-symbols-outlined">person</span>
      </a>

      <!-- Espace Modération / Admin -->
      <?php if ($sidebarUserRole === 'administrateur'): ?>
        <a href="<?= htmlspecialchars($base) ?>/admin" class="sidebar-dock-btn is-admin <?= $activeNav === 'admin' ? 'is-active' : '' ?>" title="Panneau d'administration">
          <span class="material-symbols-outlined">admin_panel_settings</span>
        </a>
      <?php elseif ($sidebarUserRole === 'delegue_general'): ?>
        <a href="<?= htmlspecialchars($base) ?>/dashboard/delegue" class="sidebar-dock-btn is-admin" title="Espace Délégué Général">
          <span class="material-symbols-outlined">badge</span>
        </a>
      <?php elseif ($sidebarUserRole === 'delegue_de_classe'): ?>
        <a href="<?= htmlspecialchars($base) ?>/dashboard/chef-classe" class="sidebar-dock-btn is-admin" title="Espace Délégué de Classe">
          <span class="material-symbols-outlined">school</span>
        </a>
      <?php else: ?>
        <a href="<?= htmlspecialchars($base) ?>/salon" class="sidebar-dock-btn" title="Fil public">
          <span class="material-symbols-outlined">rss_feed</span>
        </a>
      <?php endif; ?>

      <!-- Déconnexion -->
      <a href="<?= htmlspecialchars($base) ?>/logout" class="sidebar-dock-btn is-logout" title="Déconnexion">
        <span class="material-symbols-outlined">logout</span>
      </a>
    </div>
  </div>

  <!-- 6. Bottom Call-To-Action Card (Matching Image 2 Elevated Button) -->
  <div class="sidebar-cta-card">
    <button type="button" class="sidebar-cta-fab" data-open-create-post-modal aria-label="Créer une publication">
      <span class="material-symbols-outlined">add</span>
    </button>
    <div class="sidebar-cta-text">
      <span class="sidebar-cta-title">Créer une publication</span>
      <span class="sidebar-cta-sub">Partager une question ou fiche</span>
    </div>
  </div>

</aside>
<script>
  (() => {
    const sidebar = document.getElementById('campusUnifiedSidebar');
    const toggle = sidebar?.querySelector('[data-sidebar-toggle]');
    if (!sidebar || !toggle) return;

    const storageKey = 'epi-campus-sidebar-collapsed';
    const setCollapsed = (collapsed) => {
      sidebar.classList.toggle('is-collapsed', collapsed);
      document.body.classList.toggle('campus-sidebar-collapsed', collapsed);
      toggle.setAttribute('aria-expanded', String(!collapsed));
      toggle.setAttribute('aria-label', collapsed ? 'Développer le menu latéral' : 'Réduire le menu latéral');
      toggle.title = collapsed ? 'Développer le menu latéral' : 'Réduire le menu latéral';
      toggle.querySelector('.material-symbols-outlined').textContent = collapsed ? 'chevron_right' : 'chevron_left';
    };

    setCollapsed(localStorage.getItem(storageKey) === 'true');
    toggle.addEventListener('click', () => {
      const collapsed = !sidebar.classList.contains('is-collapsed');
      localStorage.setItem(storageKey, String(collapsed));
      setCollapsed(collapsed);
    });
  })();
</script>
