<?php
/**
 * resources/views/desktop/partials/invite-zone-modal.php
 * Modal d'invitation d'un membre dans une zone privée par l'administrateur de zone.
 */
$inviteZoneBase = $base ?? ($baseUrl ?? '');
$currentZoneId = isset($selectedZone['id']) ? (int)$selectedZone['id'] : 0;
$currentZoneNom = isset($selectedZone['nom']) ? (string)$selectedZone['nom'] : 'cette zone';
$currentZonePrivate = ($selectedZone['visibilite'] ?? 'public') === 'prive';
$invitableUsersList = is_array($invitableUsers ?? null) ? $invitableUsers : [];
?>
<!-- Modale d'invitation de membre dans une zone -->
<div id="inviteZoneModal" class="campus-modal-backdrop" style="display:none; position:fixed; inset:0; z-index:99999; background:rgba(15, 23, 42, 0.65); backdrop-filter:blur(4px); align-items:center; justify-content:center; padding:1rem;" aria-hidden="true" role="dialog" aria-labelledby="inviteZoneModalTitle">
  <div class="campus-modal-dialog" style="background:var(--admin-card, #ffffff); color:var(--admin-text, #1e293b); width:100%; max-width:520px; border-radius:18px; box-shadow:0 25px 50px -12px rgba(0, 0, 0, 0.25); border:1px solid rgba(226, 232, 240, 0.8); overflow:hidden; animation:inviteZoneModalPop 0.25s cubic-bezier(0.16, 1, 0.3, 1);">
    
    <!-- En-tête -->
    <div style="padding:1.25rem 1.5rem; border-bottom:1px solid rgba(226, 232, 240, 0.8); display:flex; align-items:center; justify-content:space-between; background:linear-gradient(to right, rgba(0, 104, 95, 0.05), transparent);">
      <div style="display:flex; align-items:center; gap:0.75rem;">
        <div style="width:40px; height:40px; border-radius:12px; background:rgba(0, 104, 95, 0.1); color:#00685f; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
          <span class="material-symbols-outlined" style="font-size:24px;">person_add</span>
        </div>
        <div>
          <h3 id="inviteZoneModalTitle" style="margin:0; font-size:1.15rem; font-weight:800; color:#0f172a;">Inviter des membres</h3>
          <p style="margin:0; font-size:0.8rem; color:#64748b;">Ajoutez un camarade ou enseignant à « <strong id="inviteZoneModalZoneName"><?= htmlspecialchars($currentZoneNom) ?></strong> ».</p>
        </div>
      </div>
      <button type="button" id="closeInviteZoneModalBtn" style="background:none; border:none; color:#94a3b8; cursor:pointer; padding:6px; border-radius:8px; display:flex; align-items:center; justify-content:center; transition:background 0.2s;" aria-label="Fermer">
        <span class="material-symbols-outlined" style="font-size:20px;">close</span>
      </button>
    </div>

    <!-- Formulaire d'invitation -->
    <form id="inviteZoneForm" method="post" action="<?= $inviteZoneBase ?>/zone/invite" style="padding:1.5rem;">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($_SESSION['zone_manage_csrf'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="zone_id" id="inviteZoneModalZoneId" value="<?= $currentZoneId ?>">

      <!-- Sélection du membre -->
      <div style="margin-bottom:1.25rem;">
        <label for="invitedUserSelect" style="display:block; font-size:0.85rem; font-weight:700; color:#334155; margin-bottom:0.4rem;">
          Choisir un membre à inviter <span style="color:#ef4444;">*</span>
        </label>
        
        <?php if (!empty($invitableUsersList)): ?>
          <select name="invited_user_id" id="invitedUserSelect" style="width:100%; padding:0.75rem 0.95rem; border:1.5px solid #cbd5e1; border-radius:10px; font-size:0.9rem; font-family:inherit; background:#ffffff; color:#0f172a; outline:none; transition:border-color 0.2s;">
            <option value="">-- Sélectionnez un étudiant ou professeur --</option>
            <?php foreach ($invitableUsersList as $cand): ?>
              <option value="<?= (int)$cand['id'] ?>">
                <?= htmlspecialchars($cand['prenom'] . ' ' . $cand['nom']) ?> (<?= htmlspecialchars($cand['role']) ?> - <?= htmlspecialchars($cand['email']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <div style="margin-top:0.5rem; font-size:0.75rem; color:#64748b;">
            Ou recherchez par email/matricule ci-dessous si la personne n'apparaît pas dans la liste.
          </div>
        <?php endif; ?>

        <div style="margin-top:0.6rem;">
          <input type="text" name="user_identifier" id="invitedUserIdentifier" placeholder="Email ou matricule (ex: nom@epi-yakro.ci)" style="width:100%; padding:0.65rem 0.85rem; border:1.5px solid #cbd5e1; border-radius:10px; font-size:0.88rem; font-family:inherit; background:#ffffff; color:#0f172a; outline:none; transition:border-color 0.2s;">
        </div>
      </div>

      <!-- Encart informatif -->
      <div style="padding:0.75rem 1rem; background:rgba(0, 104, 95, 0.05); border:1px solid rgba(0, 104, 95, 0.15); border-radius:10px; margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.6rem; font-size:0.8rem; color:#00685f; line-height:1.4;">
        <span class="material-symbols-outlined" style="font-size:18px; flex-shrink:0; margin-top:2px;">outgoing_mail</span>
        <?php if ($currentZonePrivate): ?>
          <span>Un administrateur devra approuver l’accès avant que la personne puisse rejoindre cette zone privée.</span>
        <?php else: ?>
          <span>La personne sera ajoutée immédiatement à cette zone publique et recevra une notification.</span>
        <?php endif; ?>
      </div>

      <!-- Actions -->
      <div style="display:flex; align-items:center; justify-content:flex-end; gap:0.75rem;">
        <button type="button" id="cancelInviteZoneModalBtn" style="padding:0.65rem 1.15rem; border:1px solid #cbd5e1; border-radius:10px; background:#ffffff; color:#475569; font-weight:700; font-size:0.88rem; cursor:pointer; transition:all 0.2s;">
          Annuler
        </button>
        <button type="submit" id="submitInviteZoneModalBtn" style="padding:0.65rem 1.35rem; border:none; border-radius:10px; background:#00685f; color:#ffffff; font-weight:700; font-size:0.88rem; cursor:pointer; display:inline-flex; align-items:center; gap:0.5rem; box-shadow:0 4px 12px rgba(0, 104, 95, 0.25); transition:all 0.2s;">
          <span class="material-symbols-outlined" style="font-size:18px;">send</span>
          <span>Envoyer l'invitation</span>
        </button>
      </div>
    </form>
  </div>
</div>

<style>
@keyframes inviteZoneModalPop {
  0% { transform: scale(0.95); opacity: 0; }
  100% { transform: scale(1); opacity: 1; }
}
</style>

<script>
(function() {
  const modal = document.getElementById('inviteZoneModal');
  const closeBtn = document.getElementById('closeInviteZoneModalBtn');
  const cancelBtn = document.getElementById('cancelInviteZoneModalBtn');
  const form = document.getElementById('inviteZoneForm');
  const zoneIdInput = document.getElementById('inviteZoneModalZoneId');
  const zoneNameLabel = document.getElementById('inviteZoneModalZoneName');
  const userSelect = document.getElementById('invitedUserSelect');
  const userIdentifier = document.getElementById('invitedUserIdentifier');

  function openInviteModal(zoneId, zoneName) {
    if (!modal) return;
    if (zoneId && zoneIdInput) zoneIdInput.value = zoneId;
    if (zoneName && zoneNameLabel) zoneNameLabel.textContent = zoneName;
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    if (userSelect) userSelect.focus();
  }

  function closeInviteModal() {
    if (!modal) return;
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (form) form.reset();
  }

  // Open triggers
  document.querySelectorAll('[data-open-invite-zone-modal]').forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      const zId = this.dataset.zoneId || (zoneIdInput ? zoneIdInput.value : '');
      const zName = this.dataset.zoneName || (zoneNameLabel ? zoneNameLabel.textContent : '');
      openInviteModal(zId, zName);
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', closeInviteModal);
  if (cancelBtn) cancelBtn.addEventListener('click', closeInviteModal);

  modal.addEventListener('click', function(e) {
    if (e.target === modal) closeInviteModal();
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && modal.style.display === 'flex') {
      closeInviteModal();
    }
  });

  if (form) {
    form.addEventListener('submit', function(e) {
      const selected = userSelect ? userSelect.value : '';
      const text = userIdentifier ? userIdentifier.value.trim() : '';
      if (!selected && !text) {
        e.preventDefault();
        alert('Veuillez sélectionner ou saisir un utilisateur à inviter.');
      }
    });
  }
})();

document.querySelectorAll('[data-copy-zone-link]').forEach(button => {
  button.addEventListener('click', async () => {
    const link = button.getAttribute('data-copy-zone-link') || '';
    const status = button.parentElement?.querySelector('[data-zone-link-copy-status]');
    if (!link) return;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(link);
      } else {
        const temporaryInput = document.createElement('textarea');
        temporaryInput.value = link;
        temporaryInput.setAttribute('readonly', '');
        temporaryInput.style.position = 'fixed';
        temporaryInput.style.opacity = '0';
        document.body.appendChild(temporaryInput);
        temporaryInput.select();
        const copied = document.execCommand('copy');
        temporaryInput.remove();
        if (!copied) {
          window.prompt('Copiez ce lien d’invitation :', link);
          if (status) status.textContent = 'Copiez le lien affiché.';
          return;
        }
      }
      if (status) status.textContent = 'Lien copié.';
    } catch (error) {
      window.prompt('Copiez ce lien d’invitation :', link);
      if (status) status.textContent = 'Copiez le lien affiché.';
    }
  });
});
</script>
