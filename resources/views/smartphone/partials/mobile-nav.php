<?php
/**
 * resources/views/smartphone/partials/mobile-nav.php
 * Barre de navigation mobile inférieure (Bottom Navigation Bar) style App native.
 */
$mobileNavBase = $base ?? ($baseUrl ?? '');
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$activeTab = 'salon';
if (str_contains($currentUri, '/messages')) {
    $activeTab = 'messages';
} elseif (str_contains($currentUri, '/profile')) {
    $activeTab = 'profile';
} elseif (str_contains($currentUri, '/notifications')) {
    $activeTab = 'notifications';
} elseif (str_contains($currentUri, '/friends')) {
    $activeTab = 'friends';
} elseif (str_contains($currentUri, '/binomage')) {
    $activeTab = 'binomage';
}
?>
<!-- Barre de Navigation Inférieure Mobile (Capsule Flottante Style Image 1) -->
<nav class="mobile-bottom-nav" aria-label="Navigation mobile principale">
  <div class="mobile-bottom-nav-inner">
    
    <!-- 1. Accueil / Salon -->
    <a href="<?= $mobileNavBase ?>/salon" class="mobile-nav-item <?= $activeTab === 'salon' ? 'is-active' : '' ?>" title="Salon">
      <span class="material-symbols-outlined nav-icon" style="<?= $activeTab === 'salon' ? "font-variation-settings: 'FILL' 1;" : '' ?>">home</span>
      <span class="nav-indicator-dot"></span>
    </a>

    <!-- 2. Messagerie -->
    <a href="<?= $mobileNavBase ?>/messages" class="mobile-nav-item <?= $activeTab === 'messages' ? 'is-active' : '' ?>" title="Messages">
      <div class="nav-icon-wrap">
        <span class="material-symbols-outlined nav-icon" style="<?= $activeTab === 'messages' ? "font-variation-settings: 'FILL' 1;" : '' ?>">chat_bubble_outline</span>
        <?php if (!empty($unreadMessagesCount) && $unreadMessagesCount > 0): ?>
          <span class="mobile-badge-dot"><?= $unreadMessagesCount > 9 ? '9+' : (int)$unreadMessagesCount ?></span>
        <?php endif; ?>
      </div>
      <span class="nav-indicator-dot"></span>
    </a>

    <!-- 3. Bouton Central Publier Flottant Élevé (+) -->
    <div class="mobile-nav-fab-wrap">
      <div class="mobile-nav-fab-halo" aria-hidden="true"></div>
      <button type="button" class="mobile-nav-fab" id="mobileFabPublish" data-open-create-post-modal aria-label="Créer une publication">
        <span class="material-symbols-outlined" style="font-size:28px;">add</span>
      </button>
    </div>

    <!-- 4. Notifications -->
    <a href="<?= $mobileNavBase ?>/notifications" class="mobile-nav-item <?= $activeTab === 'notifications' ? 'is-active' : '' ?>" title="Notifications">
      <div class="nav-icon-wrap">
        <span class="material-symbols-outlined nav-icon" style="<?= $activeTab === 'notifications' ? "font-variation-settings: 'FILL' 1;" : '' ?>">notifications_none</span>
        <?php if (!empty($unreadCount) && $unreadCount > 0): ?>
          <span class="mobile-badge-dot"><?= $unreadCount > 9 ? '9+' : (int)$unreadCount ?></span>
        <?php endif; ?>
      </div>
      <span class="nav-indicator-dot"></span>
    </a>

    <!-- 5. Profil -->
    <a href="<?= $mobileNavBase ?>/profil" class="mobile-nav-item <?= $activeTab === 'profile' ? 'is-active' : '' ?>" title="Mon Profil">
      <span class="material-symbols-outlined nav-icon" style="<?= $activeTab === 'profile' ? "font-variation-settings: 'FILL' 1;" : '' ?>">person_outline</span>
      <span class="nav-indicator-dot"></span>
    </a>

  </div>
</nav>

<!-- Tiroir Latéral Mobile des Zones & Salons -->
<div id="mobileZonesDrawer" class="mobile-drawer-backdrop" hidden>
  <div class="mobile-drawer-panel">
    <div class="mobile-drawer-header">
      <div style="display:flex; align-items:center; gap:0.5rem;">
        <span class="material-symbols-outlined" style="color:var(--campus-primary, #00685f); font-size:24px;">diversity_3</span>
        <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:var(--community-text, #0f172a);">Zones & Salons</h3>
      </div>
      <div style="display:flex; align-items:center; gap:0.5rem;">
        <button type="button" class="mobile-create-zone-btn" data-open-create-zone-modal style="background:rgba(0,104,95,0.1); border:none; color:var(--campus-primary, #00685f); font-size:0.8rem; font-weight:700; padding:5px 10px; border-radius:8px; display:inline-flex; align-items:center; gap:3px;">
          <span class="material-symbols-outlined" style="font-size:16px;">add</span>
          <span>Créer</span>
        </button>
        <button type="button" id="mobileCloseZonesDrawer" style="background:none; border:none; color:#94a3b8; padding:6px; cursor:pointer;" aria-label="Fermer">
          <span class="material-symbols-outlined" style="font-size:22px;">close</span>
        </button>
      </div>
    </div>

    <div class="mobile-drawer-body">
      <!-- Raccourcis rapides -->
      <div style="padding:0.75rem 1rem 0.5rem; font-size:0.72rem; font-weight:800; text-transform:uppercase; color:#94a3b8; letter-spacing:0.05em;">
        Navigation Rapide
      </div>
      <div style="padding:0 0.5rem;">
        <a href="<?= $mobileNavBase ?>/salon" class="mobile-drawer-link <?= empty($selectedZone) ? 'is-active' : '' ?>">
          <span class="material-symbols-outlined">rss_feed</span>
          <span>Salon Général Campus</span>
        </a>
        <a href="<?= $mobileNavBase ?>/salon?view=saved" class="mobile-drawer-link">
          <span class="material-symbols-outlined">bookmark</span>
          <span>Mes Sauvegardes</span>
        </a>
        <a href="<?= $mobileNavBase ?>/amis" class="mobile-drawer-link">
          <span class="material-symbols-outlined">volunteer_activism</span>
          <span>Amis & Entraide</span>
        </a>
        <a href="<?= $mobileNavBase ?>/binomes" class="mobile-drawer-link">
          <span class="material-symbols-outlined">school</span>
          <span>Binômage & Mentorat</span>
        </a>
      </div>

      <!-- Liste des zones -->
      <div style="padding:1rem 1rem 0.5rem; font-size:0.72rem; font-weight:800; text-transform:uppercase; color:#94a3b8; letter-spacing:0.05em;">
        Espaces & Promotions
      </div>
      <div style="padding:0 0.5rem 2rem;">
        <?php if (!empty($zones)): ?>
          <?php foreach ($zones as $zItem): 
            $isZActive = (!empty($selectedZone) && (int)$selectedZone['id'] === (int)$zItem['id']);
            $isZPrive = ($zItem['visibilite'] ?? 'public') === 'prive';
          ?>
            <a href="<?= $mobileNavBase ?>/salon?zone=<?= (int)$zItem['id'] ?>" class="mobile-drawer-link <?= $isZActive ? 'is-active' : '' ?>">
              <span class="mobile-zone-dot"></span>
              <span style="flex:1;"><?= htmlspecialchars($zItem['nom']) ?></span>
              <?php if ($isZPrive): ?>
                <span class="material-symbols-outlined" style="font-size:14px; color:#94a3b8;">lock</span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="padding:0.5rem 1rem; font-size:0.85rem; color:#94a3b8;">Aucune zone disponible.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  const drawer = document.getElementById('mobileZonesDrawer');
  const openBtn = document.getElementById('mobileOpenZonesDrawer');
  const closeBtn = document.getElementById('mobileCloseZonesDrawer');

  function openDrawer() {
    if (drawer) {
      drawer.hidden = false;
      document.body.style.overflow = 'hidden';
    }
  }

  function closeDrawer() {
    if (drawer) {
      drawer.hidden = true;
      document.body.style.overflow = '';
    }
  }

  if (openBtn) openBtn.addEventListener('click', openDrawer);
  if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
  if (drawer) {
    drawer.addEventListener('click', function(e) {
      if (e.target === drawer) closeDrawer();
    });
  }
})();
</script>
