<!-- Modale de Prévisualisation Détaillée des Pièces Jointes & Documents -->
<div id="campusAttachmentPreviewModal" class="campus-attachment-modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="previewAttachmentTitle" style="display:none;">
  <div class="campus-attachment-modal-dialog">
    <!-- En-tête de la modale de prévisualisation -->
    <div class="campus-attachment-modal-header">
      <div class="campus-attachment-modal-info">
        <div class="campus-attachment-icon-pill" id="previewAttachmentIcon">
          <span class="material-symbols-outlined">image</span>
        </div>
        <div class="campus-attachment-meta-wrap">
          <h3 id="previewAttachmentTitle" class="campus-attachment-title">Nom du fichier</h3>
          <div class="campus-attachment-details">
            <span id="previewAttachmentSize">0 Mo</span>
            <span>•</span>
            <span id="previewAttachmentType">Image</span>
            <span id="previewAttachmentCounter" class="campus-attachment-counter" style="display:none;">(1 / 1)</span>
          </div>
        </div>
      </div>

      <div class="campus-attachment-modal-actions">
        <!-- Contrôles Zoom pour images -->
        <div class="campus-attachment-zoom-controls" id="previewZoomControls" style="display:none;">
          <button type="button" class="campus-preview-tool-btn" id="previewZoomOutBtn" title="Zoom arrière (-)">
            <span class="material-symbols-outlined">zoom_out</span>
          </button>
          <span class="campus-preview-zoom-level" id="previewZoomLevel">100%</span>
          <button type="button" class="campus-preview-tool-btn" id="previewZoomInBtn" title="Zoom avant (+)">
            <span class="material-symbols-outlined">zoom_in</span>
          </button>
          <button type="button" class="campus-preview-tool-btn" id="previewZoomResetBtn" title="Taille réelle">
            <span class="material-symbols-outlined">restart_alt</span>
          </button>
        </div>

        <!-- Ouvrir dans un nouvel onglet -->
        <a href="#" target="_blank" rel="noopener" class="campus-preview-tool-btn" id="previewOpenNewTabBtn" title="Ouvrir dans un nouvel onglet">
          <span class="material-symbols-outlined">open_in_new</span>
        </a>

        <!-- Télécharger directement -->
        <a href="#" class="campus-preview-tool-btn highlight" id="previewDownloadBtn" title="Télécharger le fichier" download>
          <span class="material-symbols-outlined">download</span>
          <span>Télécharger</span>
        </a>

        <!-- Fermer -->
        <button type="button" class="campus-preview-tool-btn close-btn" id="closeAttachmentPreviewBtn" aria-label="Fermer la prévisualisation">
          <span class="material-symbols-outlined">close</span>
        </button>
      </div>
    </div>

    <!-- Corps de la modale : Zone d'affichage média -->
    <div class="campus-attachment-modal-body" id="previewModalBody">
      <!-- Flèche Précédente -->
      <button type="button" class="campus-preview-nav-btn prev" id="previewNavPrev" aria-label="Image précédente" style="display:none;">
        <span class="material-symbols-outlined">chevron_left</span>
      </button>

      <!-- Conteneur Image avec Zoom / Pan -->
      <div class="campus-preview-viewport" id="previewViewport">
        <img id="previewImageElement" src="" alt="Aperçu agrandi" draggable="false" style="display:none;" />
        <iframe id="previewPdfFrame" src="" class="campus-preview-pdf-frame" style="display:none;" title="Aperçu du document PDF"></iframe>
        
        <!-- Fiche Générique pour autres formats (Word, Zip, Excel...) -->
        <div id="previewDocCard" class="campus-preview-doc-card" style="display:none;">
          <div class="campus-preview-doc-icon-box" id="previewDocIconBox">
            <span class="material-symbols-outlined" style="font-size:54px;">description</span>
          </div>
          <h4 id="previewDocCardName">document.ext</h4>
          <p id="previewDocCardDesc">Document académique prêt au téléchargement.</p>
          <div class="campus-preview-doc-pills">
            <span id="previewDocCardSize" class="campus-chip">0 Mo</span>
            <span class="campus-chip" style="background:#ecfdf5; color:#059669; border-color:#a7f3d0;">✓ Vérifié campus</span>
          </div>
          <a href="#" id="previewDocCardDownloadBtn" class="campus-publish-btn" style="margin-top:1.25rem; display:inline-flex; align-items:center; gap:6px; text-decoration:none;" download>
            <span class="material-symbols-outlined">download</span>
            <span>Télécharger maintenant</span>
          </a>
        </div>
      </div>

      <!-- Flèche Suivante -->
      <button type="button" class="campus-preview-nav-btn next" id="previewNavNext" aria-label="Image suivante" style="display:none;">
        <span class="material-symbols-outlined">chevron_right</span>
      </button>
    </div>

    <!-- Barre d'infos & raccourcis en bas -->
    <div class="campus-attachment-modal-footer">
      <div class="campus-preview-hint">
        <span>Astuce : <strong>Échap</strong> pour fermer · <strong>← / →</strong> pour faire défiler</span>
      </div>
    </div>
  </div>
</div>
