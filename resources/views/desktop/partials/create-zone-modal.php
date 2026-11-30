<?php
/**
 * resources/views/desktop/partials/create-zone-modal.php
 * Modal interactif de création de zone (Publique ou Privée).
 * Accessible à tout utilisateur connecté (Étudiant, Enseignant, Administrateur, Délégué).
 */
$createZoneBase = $base ?? ($baseUrl ?? '');
?>
<!-- Modale de Création de Zone -->
<div id="createZoneModal" class="campus-modal-backdrop" style="display:none; position:fixed; inset:0; z-index:99999; background:rgba(15, 23, 42, 0.65); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:1rem;" aria-hidden="true" role="dialog" aria-labelledby="createZoneModalTitle">
  <div class="campus-modal-dialog" style="background:var(--admin-card, #ffffff); color:var(--admin-text, #1e293b); width:100%; max-width:540px; border-radius:18px; box-shadow:0 25px 50px -12px rgba(0, 0, 0, 0.25); border:1px solid rgba(226, 232, 240, 0.8); overflow:hidden; animation:createZoneModalPop 0.25s cubic-bezier(0.16, 1, 0.3, 1);">
    
    <!-- En-tête -->
    <div style="padding:1.25rem 1.5rem; border-bottom:1px solid rgba(226, 232, 240, 0.8); display:flex; align-items:center; justify-content:space-between; background:linear-gradient(to right, rgba(0, 104, 95, 0.05), transparent);">
      <div style="display:flex; align-items:center; gap:0.75rem;">
        <div style="width:40px; height:40px; border-radius:12px; background:rgba(0, 104, 95, 0.1); color:#00685f; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
          <span class="material-symbols-outlined" style="font-size:24px;">diversity_3</span>
        </div>
        <div>
          <h3 id="createZoneModalTitle" style="margin:0; font-size:1.15rem; font-weight:800; color:#0f172a;">Créer une nouvelle zone</h3>
          <p style="margin:0; font-size:0.8rem; color:#64748b;">Espace d'échange thématique ou communautaire pour le campus.</p>
        </div>
      </div>
      <button type="button" id="closeCreateZoneModalBtn" style="background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px; border-radius:8px; display:flex; align-items:center; justify-content:center; transition:background 0.2s;" aria-label="Fermer">
        <span class="material-symbols-outlined" style="font-size:20px;">close</span>
      </button>
    </div>

    <!-- Formulaire -->
    <form id="createZoneForm" method="post" action="<?= $createZoneBase ?>/zones/creer" style="padding:1.5rem;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($_SESSION['zone_manage_csrf'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="type_zone" value="libre">

      <!-- Nom de la zone -->
      <div style="margin-bottom:1.25rem;">
        <label for="zoneNomInput" style="display:block; font-size:0.85rem; font-weight:700; color:#334155; margin-bottom:0.4rem;">
          Nom de la zone <span style="color:#ef4444;">*</span>
        </label>
        <input type="text" name="nom" id="zoneNomInput" required maxlength="150" placeholder="Ex: Club Robotique & IA, Promo 2026, Éco-Campus..." style="width:100%; padding:0.75rem 0.95rem; border:1.5px solid #cbd5e1; border-radius:10px; font-size:0.9rem; font-family:inherit; background:#ffffff; color:#0f172a; outline:none; transition:border-color 0.2s;">
      </div>

      <!-- Type de visibilité (Publique vs Privée) -->
      <div style="margin-bottom:1.25rem;">
        <label style="display:block; font-size:0.85rem; font-weight:700; color:#334155; margin-bottom:0.5rem;">
          Type d'accès & visibilité <span style="color:#ef4444;">*</span>
        </label>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
          <!-- Option Publique -->
          <label class="zone-vis-option" style="display:flex; flex-direction:column; gap:0.35rem; padding:0.85rem 1rem; border:2px solid #00685f; border-radius:12px; background:rgba(0,104,95,0.03); cursor:pointer; transition:all 0.2s;">
            <div style="display:flex; align-items:center; gap:0.5rem;">
              <input type="radio" name="visibilite" value="public" checked style="accent-color:#00685f;">
              <span style="font-weight:700; font-size:0.9rem; color:#0f172a;">🌍 Publique</span>
            </div>
            <span style="font-size:0.75rem; color:#64748b; line-height:1.35;">Tout le monde peut voir et rejoindre librement.</span>
          </label>

          <!-- Option Privée -->
          <label class="zone-vis-option" style="display:flex; flex-direction:column; gap:0.35rem; padding:0.85rem 1rem; border:2px solid #e2e8f0; border-radius:12px; background:#f8fafc; cursor:pointer; transition:all 0.2s;">
            <div style="display:flex; align-items:center; gap:0.5rem;">
              <input type="radio" name="visibilite" value="prive" style="accent-color:#00685f;">
              <span style="font-weight:700; font-size:0.9rem; color:#0f172a;">🔒 Privée</span>
            </div>
            <span style="font-size:0.75rem; color:#64748b; line-height:1.35;">Uniquement sur invitation acceptée par l'admin.</span>
          </label>
        </div>
      </div>

      <!-- Description -->
      <div style="margin-bottom:1.25rem;">
        <label for="zoneDescInput" style="display:block; font-size:0.85rem; font-weight:700; color:#334155; margin-bottom:0.4rem;">
          Description <span style="font-size:0.75rem; font-weight:500; color:#94a3b8;">(optionnelle)</span>
        </label>
        <textarea name="description" id="zoneDescInput" rows="2" maxlength="1000" placeholder="Présentation, objectifs et règles de cette zone..." style="width:100%; padding:0.75rem 0.95rem; border:1.5px solid #cbd5e1; border-radius:10px; font-size:0.88rem; font-family:inherit; background:#ffffff; color:#0f172a; outline:none; resize:none; transition:border-color 0.2s;"></textarea>
      </div>

      <!-- Salons thématiques initiaux -->
      <div style="margin-bottom:1.25rem;">
        <label for="zoneCategoriesInput" style="display:block; font-size:0.85rem; font-weight:700; color:#334155; margin-bottom:0.4rem;">
          Salons initiaux <span style="font-size:0.75rem; font-weight:500; color:#94a3b8;">(séparés par des virgules, optionnel)</span>
        </label>
        <input type="text" name="categories" id="zoneCategoriesInput" placeholder="Ex: Général, Annonces, Projets" value="Général" style="width:100%; padding:0.65rem 0.85rem; border:1.5px solid #cbd5e1; border-radius:10px; font-size:0.88rem; font-family:inherit; background:#ffffff; color:#0f172a; outline:none; transition:border-color 0.2s;">
      </div>

      <!-- Encart informatif des règles -->
      <div style="padding:0.75rem 1rem; background:rgba(0, 104, 95, 0.05); border:1px solid rgba(0, 104, 95, 0.15); border-radius:10px; margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.6rem; font-size:0.8rem; color:#00685f; line-height:1.4;">
        <span class="material-symbols-outlined" style="font-size:18px; flex-shrink:0; margin-top:2px;">info</span>
        <span>Vous deviendrez automatiquement l'<strong>administrateur</strong> de cette zone. Un canal de discussion de groupe y sera automatiquement relié.</span>
      </div>

      <!-- Actions -->
      <div style="display:flex; align-items:center; justify-content:flex-end; gap:0.75rem;">
        <button type="button" id="cancelCreateZoneModalBtn" style="padding:0.65rem 1.15rem; border:1px solid #cbd5e1; border-radius:10px; background:#ffffff; color:#475569; font-weight:700; font-size:0.88rem; cursor:pointer; transition:all 0.2s;">
          Annuler
        </button>
        <button type="submit" id="submitCreateZoneModalBtn" style="padding:0.65rem 1.35rem; border:none; border-radius:10px; background:#00685f; color:#ffffff; font-weight:700; font-size:0.88rem; cursor:pointer; display:inline-flex; align-items:center; gap:0.5rem; box-shadow:0 4px 12px rgba(0, 104, 95, 0.25); transition:all 0.2s;">
          <span class="material-symbols-outlined" style="font-size:18px;">add_circle</span>
          <span>Créer la zone</span>
        </button>
      </div>
    </form>
  </div>
</div>

<style>
@keyframes createZoneModalPop {
  0% { opacity: 0; transform: scale(0.95) translateY(10px); }
  100% { opacity: 1; transform: scale(1) translateY(0); }
}
.zone-vis-option:has(input:checked) {
  border-color: #00685f !important;
  background: rgba(0, 104, 95, 0.05) !important;
}
</style>

<script>
(() => {
  const modal = document.getElementById('createZoneModal');
  const closeBtn = document.getElementById('closeCreateZoneModalBtn');
  const cancelBtn = document.getElementById('cancelCreateZoneModalBtn');
  const form = document.getElementById('createZoneForm');

  const openModal = () => {
    if (!modal) return;
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('zoneNomInput')?.focus(), 50);
  };

  const closeModal = () => {
    if (!modal) return;
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  };

  closeBtn?.addEventListener('click', closeModal);
  cancelBtn?.addEventListener('click', closeModal);
  modal?.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && modal.style.display === 'flex') {
      closeModal();
    }
  });

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('#openCreateZoneModal, [data-open-create-zone-modal]');
    if (trigger) {
      e.preventDefault();
      openModal();
    }
  });

  // Mise à jour visuelle des bordures radio
  const visRadios = document.querySelectorAll('input[name="visibilite"]');
  visRadios.forEach(radio => {
    radio.addEventListener('change', () => {
      document.querySelectorAll('.zone-vis-option').forEach(el => {
        el.style.borderColor = '#e2e8f0';
        el.style.background = '#f8fafc';
      });
      const parent = radio.closest('.zone-vis-option');
      if (parent) {
        parent.style.borderColor = '#00685f';
        parent.style.background = 'rgba(0, 104, 95, 0.05)';
      }
    });
  });
})();
</script>
