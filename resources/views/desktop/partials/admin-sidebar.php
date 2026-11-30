<?php
/**
 * Barre latérale d'administration commune
 * Attend $activeAdminPage (ex: 'dashboard', 'users', 'moderation', 'categories', 'settings')
 */
$base = isset($baseUrl) ? $baseUrl : '';
$asset = isset($assetBase) ? $assetBase : (isset($baseUrl) ? $baseUrl . '/public/assets' : '/public/assets');
$logoFile = $asset . '/images/logo.jpeg';
$currentPage = $activeAdminPage ?? 'dashboard';
$showAdminLinks = $showAdminLinks ?? true;
$dashboardUrl = $showAdminLinks ? $base . '/admin' : $base . '/dashboard';
?>
<aside class="admin-sidebar">
  <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="sidebar-brand-block">
    <img src="<?= htmlspecialchars($logoFile) ?>" alt="Logo EPI" class="admin-logo-img" onerror="this.src='<?= $asset ?>/images/logo.jpeg'" />
    <div class="admin-brand-text">
      <div class="admin-brand-title">EPI <span>Tchach</span></div>
      <div class="admin-badge-sub"><?= $showAdminLinks ? 'Espace Administration' : 'Espace membre' ?></div>
    </div>
  </a>

  <nav class="sidebar-menu-nav">
    <div class="nav-section-title">Général</div>
    <a href="<?= htmlspecialchars($dashboardUrl) ?>" class="sidebar-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
      <span>Tableau de Bord</span>
    </a>

    <?php if ($showAdminLinks): ?>
    <div class="nav-section-title">Gestion de l'École</div>
    <a href="<?= $base ?>/admin/users" class="sidebar-link <?= $currentPage === 'users' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Utilisateurs</span>
    </a>

    <a href="<?= $base ?>/admin/moderation" class="sidebar-link <?= $currentPage === 'moderation' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      <span>Modération</span>
    </a>

    <a href="<?= $base ?>/admin/categories" class="sidebar-link <?= $currentPage === 'categories' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      <span>Filières & Salons</span>
    </a>
    <a href="<?= $base ?>/admin/zones" class="sidebar-link <?= $currentPage === 'zones' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a15 15 0 0 1 0 18"/><path d="M12 3a15 15 0 0 0 0 18"/></svg>
      <span>Toutes les zones</span>
    </a>
    <a href="<?= $base ?>/admin/message-groups" class="sidebar-link <?= $currentPage === 'message-groups' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <span>Groupes de messagerie</span>
    </a>

    <a href="<?= $base ?>/admin/school-years" class="sidebar-link <?= $currentPage === 'school-years' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      <span>Années scolaires</span>
    </a>

    <a href="<?= $base ?>/admin/binomages" class="sidebar-link <?= $currentPage === 'binomages' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Binômages</span>
    </a>

    <div class="nav-section-title">Plateforme</div>
    <a href="<?= $base ?>/admin/settings" class="sidebar-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
      <span>Paramètres</span>
    </a>

    <?php endif; ?>

    <?php if (!$showAdminLinks && !empty($showModerationLink)): ?>
    <a href="<?= $base ?>/moderation" class="sidebar-link <?= $currentPage === 'moderation' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      <span>Signalements de ma zone</span>
    </a>
    <?php endif; ?>

    <a href="<?= $base ?>/salon" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
      <span>Retour au Salon</span>
    </a>

    <a href="<?= $base ?>/profile" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      <span>Mon Profil</span>
    </a>
  </nav>

  <?php
  $nomAdmin = $_SESSION['user_nom'] ?? '';
  $prenomAdmin = $_SESSION['user_prenom'] ?? '';
  $adminFullName = trim($prenomAdmin . ' ' . $nomAdmin);
  $adminName = !empty($adminFullName) ? $adminFullName : 'Directeur Scolarité';
  $adminRole = !empty($_SESSION['user_role']) ? ucfirst($_SESSION['user_role']) : 'Super Administrateur';
  
  $initP = !empty($prenomAdmin) ? mb_substr($prenomAdmin, 0, 1) : '';
  $initN = !empty($nomAdmin) ? mb_substr($nomAdmin, 0, 1) : '';
  $adminAvatar = !empty($initP . $initN) ? strtoupper($initP . $initN) : 'AD';
  ?>
  <div class="sidebar-footer-card">
    <div class="admin-avatar"><?= htmlspecialchars($adminAvatar) ?></div>
    <div class="admin-user-info">
      <div class="admin-user-name"><?= htmlspecialchars($adminName) ?></div>
      <div class="admin-user-role"><?= htmlspecialchars($adminRole) ?></div>
    </div>
  </div>
</aside>
