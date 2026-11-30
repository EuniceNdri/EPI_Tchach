<?php
$composerZones = is_array($composerZones ?? null) ? $composerZones : [];
$postCategories = is_array($postCategories ?? null) ? $postCategories : [];
if (!$postCategories) {
  foreach ($composerZones as $composerZone) {
    foreach (($composerZone['categories'] ?? []) as $composerCategory) {
      $postCategories[] = [
        'id' => (int)$composerCategory['id'],
        'zone_id' => (int)$composerZone['id'],
        'zone_name' => (string)$composerZone['nom'],
        'name' => (string)$composerCategory['nom'],
      ];
    }
  }
}
$defaultPostCategoryId = (int)($defaultPostCategoryId ?? $categoryId ?? $postCategories[0]['id'] ?? 0);
$composerReturnView = is_string($feedView ?? null) ? $feedView : 'latest';
$composerReturnZone = (int)($selectedZone['id'] ?? 0);
$composerReturnCategory = (int)($categoryId ?? 0);
$composerName = trim((string)($_SESSION['user_prenom'] ?? '') . ' ' . (string)($_SESSION['user_nom'] ?? ''));
$composerAvatar = !empty($_SESSION['user_avatar'])
  ? url('public/' . ltrim((string)$_SESSION['user_avatar'], '/'))
  : '';
$composerInitial = mb_substr((string)($_SESSION['user_prenom'] ?? 'M'), 0, 1, 'UTF-8');
?>
<div id="epiPostModal" class="epi-modal-backdrop" hidden aria-hidden="true" style="display:none;">
  <div class="epi-modal-container epi-create-post-dialog" role="dialog" aria-modal="true" aria-labelledby="modalComposerHeading">
    <div class="epi-modal-header epi-create-post-header">
      <button type="button" class="epi-composer-cancel" id="closeCreatePostModal" aria-label="Annuler la création">Annuler</button>
      <h2 id="modalComposerHeading">Créer une publication</h2>
      <button type="submit" class="epi-btn-submit epi-composer-publish" id="submitPostBtn" form="salonPostForm" disabled>Publier</button>
    </div>

    <form id="salonPostForm" action="<?= $base ?>/publication/create" method="post" enctype="multipart/form-data" class="epi-modal-form epi-create-post-form">
      <input type="hidden" name="ajax" value="1">
      <input type="hidden" name="return_view" value="<?= htmlspecialchars($composerReturnView, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="return_zone" value="<?= $composerReturnZone ?>">
      <input type="hidden" name="return_category" value="<?= $composerReturnCategory ?>">
      <select id="publicationType" name="type_publication" aria-label="Type de publication" tabindex="-1" hidden>
        <option value="discussion" selected>Discussion</option>
        <option value="question">Question / sondage</option>
        <option value="annonce">Annonce</option>
      </select>

      <div class="epi-composer-author">
        <span class="epi-composer-avatar" aria-hidden="true">
          <span><?= htmlspecialchars($composerInitial, ENT_QUOTES, 'UTF-8') ?></span>
          <?php if ($composerAvatar !== ''): ?>
            <img src="<?= htmlspecialchars($composerAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="">
          <?php endif; ?>
        </span>
        <div class="epi-composer-author-info">
          <strong><?= htmlspecialchars($composerName !== '' ? $composerName : 'Membre', ENT_QUOTES, 'UTF-8') ?></strong>
          <label class="epi-composer-audience" for="modalCategorySelect" title="Choisir le salon de publication">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M20 8v6m3-3h-6"/></svg>
            <span id="composerScopeName"><?= htmlspecialchars((string)($postCategories[0]['zone_name'] ?? 'Choisir un salon'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="material-symbols-outlined epi-composer-scope-chevron" aria-hidden="true">expand_more</span>
            <select id="modalCategorySelect" name="categorie_id" required aria-label="Salon et catégorie de la publication">
              <?php foreach ($postCategories as $postCategory): ?>
                <option value="<?= (int)$postCategory['id'] ?>" data-zone-id="<?= (int)$postCategory['zone_id'] ?>" data-zone-name="<?= htmlspecialchars($postCategory['zone_name'], ENT_QUOTES, 'UTF-8') ?>"
                  <?= (int)$postCategory['id'] === $defaultPostCategoryId ? 'selected' : '' ?>>
                  <?= htmlspecialchars($postCategory['zone_name'] . ' · ' . $postCategory['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
      </div>

      <div class="epi-composer-fields">
        <label class="sr-only" for="salonPostTitle">Titre de la publication</label>
        <input class="epi-composer-title" id="salonPostTitle" name="titre" type="text" maxlength="255" required placeholder="Titre de votre publication">
        <label class="sr-only" id="salonContentLabel" for="salonPostContent">Votre message</label>
        <textarea class="epi-composer-content" id="salonPostContent" name="contenu" rows="5" required placeholder="Quoi de neuf<?= $composerName !== '' ? ', ' . htmlspecialchars(explode(' ', $composerName)[0], ENT_QUOTES, 'UTF-8') : '' ?> ?"></textarea>
        <button type="button" class="epi-composer-code-trigger" data-insert-code-snippet>
          <span class="material-symbols-outlined" aria-hidden="true">code</span>
          <span>Ajouter un bloc de code</span>
        </button>
      </div>

      <div class="epi-composer-metadata">
        <div class="epi-composer-picker" data-composer-picker="tags">
          <label for="publicationTagSearch">Ajouter des tags</label>
          <input id="publicationTagSearch" class="epi-form-control" type="search" maxlength="50" autocomplete="off" placeholder="Rechercher ou proposer un tag…">
          <div class="epi-composer-suggestions" role="listbox" aria-label="Tags disponibles" hidden></div>
          <div class="epi-composer-selected" data-selected-tags aria-live="polite"></div>
          <p class="epi-composer-picker-status" data-tag-status role="status" aria-live="polite"></p>
        </div>
        <div class="epi-composer-picker" data-composer-picker="mentions">
          <label for="publicationMentionSearch">Associer des personnes</label>
          <input id="publicationMentionSearch" class="epi-form-control" type="search" autocomplete="off" placeholder="Rechercher un professeur ou un étudiant…">
          <div class="epi-composer-suggestions" role="listbox" aria-label="Personnes à mentionner" hidden></div>
          <div class="epi-composer-selected" data-selected-mentions aria-live="polite"></div>
          <p class="epi-composer-picker-status" data-mention-status role="status" aria-live="polite"></p>
        </div>
      </div>

      <div class="epi-modal-type-tabs epi-composer-type-tabs" role="group" aria-label="Type de publication">
        <button type="button" class="epi-type-tab is-active" data-type-target="discussion">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <span>Discussion</span>
        </button>
        <button type="button" class="epi-type-tab" data-type-target="question">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
          <span>Sondage</span>
        </button>
        <button type="button" class="epi-type-tab" data-type-target="annonce">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span>Annonce</span>
        </button>
      </div>

      <div id="pollOptionsFields" class="poll-options-fields epi-composer-poll" hidden>
        <strong>Choix du sondage</strong>
        <div id="pollOptionsList">
          <input class="epi-form-control" name="options[]" maxlength="255" placeholder="Choix 1" aria-label="Choix 1">
          <input class="epi-form-control" name="options[]" maxlength="255" placeholder="Choix 2" aria-label="Choix 2">
        </div>
        <button class="epi-btn-cancel" type="button" id="addPollOption">+ Ajouter un choix</button>
        <small>De 2 à 10 choix. Chaque membre vote une seule fois.</small>
      </div>

      <div class="epi-composer-tools">
        <strong>Ajouter à votre publication</strong>
        <div class="epi-composer-tool-actions">
          <button type="button" class="epi-composer-tool" data-composer-attachment="document" title="Ajouter un document">
            <span class="material-symbols-outlined" aria-hidden="true">picture_as_pdf</span>
            <span>Document</span>
          </button>
          <button type="button" class="epi-composer-tool" data-composer-attachment="image" title="Ajouter une image">
            <span class="material-symbols-outlined" aria-hidden="true">add_photo_alternate</span>
            <span>Image</span>
          </button>
          <button type="button" class="epi-composer-tool" data-open-poll-composer title="Créer un sondage">
            <span class="material-symbols-outlined" aria-hidden="true">poll</span>
            <span>Sondage</span>
          </button>
        </div>
        <input id="salonPostAttachments" class="salon-attachment-input sr-only" type="file" name="pieces_jointes[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.png,.jpg,.jpeg,.gif">
      </div>
      <div class="epi-composer-metadata-inputs" data-composer-metadata-inputs></div>
      <div id="salonAttachmentPreview" class="salon-attachment-preview epi-composer-attachment-preview" aria-live="polite" hidden></div>
      <p id="salonPostFeedback" class="salon-composer-feedback epi-composer-feedback" role="status" aria-live="polite"></p>

      <div class="epi-modal-footer epi-composer-footer">
        <button type="button" class="epi-btn-cancel" id="cancelPostBtn">Continuer à modifier</button>
      </div>
    </form>
  </div>
</div>

<!-- Modale de redimensionnement d'image dans la publication -->
<div id="composerImageResizeModal" class="campus-attachment-modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" style="display:none; z-index:2200;">
  <div class="campus-attachment-modal-dialog" style="max-width:760px;">
    <div class="campus-attachment-modal-header">
      <div class="campus-attachment-modal-info">
        <div class="campus-attachment-icon-pill">
          <span class="material-symbols-outlined">crop</span>
        </div>
        <div>
          <h3 class="campus-attachment-title">Redimensionner et ajuster l'image</h3>
          <div class="campus-attachment-details">Ajustez la taille et le cadrage pour une lisibilité optimale</div>
        </div>
      </div>
      <button type="button" class="campus-preview-tool-btn close-btn" id="closeComposerResizeBtn" aria-label="Fermer">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>

    <div class="campus-attachment-modal-body" style="min-height:360px; max-height:55vh; padding:1.25rem;">
      <div id="composerResizeViewport" style="width:100%; height:100%; min-height:320px; display:flex; align-items:center; justify-content:center; overflow:hidden; border-radius:12px; background:#020617; position:relative;">
        <canvas id="composerResizeCanvas" style="max-width:100%; max-height:50vh; object-fit:contain; border-radius:8px; box-shadow:0 8px 24px rgba(0,0,0,0.5);"></canvas>
      </div>
    </div>

    <div style="background:#0f172a; padding:1rem 1.5rem; border-top:1px solid rgba(255,255,255,0.08); display:flex; flex-direction:column; gap:0.75rem;">
      <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
        <div style="display:flex; align-items:center; gap:0.5rem;">
          <span style="font-size:0.8rem; color:#94a3b8; font-weight:600;">Résolution max :</span>
          <select id="composerResizeMaxDimension" class="campus-select-filter" style="padding:4px 10px; font-size:0.8rem;">
            <option value="1920">1920px (Haute qualité)</option>
            <option value="1280" selected>1280px (Recommandé Web)</option>
            <option value="800">800px (Léger & Rapide)</option>
            <option value="600">600px (Compact)</option>
          </select>
        </div>

        <div style="display:flex; align-items:center; gap:0.5rem;">
          <span style="font-size:0.8rem; color:#94a3b8; font-weight:600;">Zoom :</span>
          <input type="range" id="composerResizeZoom" min="0.5" max="2" step="0.05" value="1" style="width:120px;" />
          <span id="composerResizeZoomLabel" style="font-size:0.78rem; color:#cbd5e1; min-width:38px;">100%</span>
        </div>
      </div>

      <div style="display:flex; justify-content:flex-end; gap:0.6rem; margin-top:0.25rem;">
        <button type="button" class="campus-preview-tool-btn" id="cancelComposerResizeBtn">Annuler</button>
        <button type="button" class="campus-preview-tool-btn highlight" id="applyComposerResizeBtn">Appliquer à la publication</button>
      </div>
    </div>
  </div>
</div>
<script src="<?= htmlspecialchars($asset, ENT_QUOTES, 'UTF-8') ?>/js/desktop/post-composer.js?v=<?= (int)filemtime(ROOT_PATH . '/public/assets/js/desktop/post-composer.js') ?>" defer></script>
