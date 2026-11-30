<?php
$pageTitle = "Réinitialiser le mot de passe — EPI Tchach";
$base = isset($baseUrl) ? $baseUrl : '';
$asset = isset($assetBase) ? $assetBase : (isset($baseUrl) ? $baseUrl . '/public/assets' : '/public/assets');
$logoPath = $asset . '/images/logo.jpeg';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />

  <link rel="stylesheet" href="<?= $asset ?>/css/smartphone/auth-base.css" />
  <link rel="stylesheet" href="<?= $asset ?>/css/smartphone/auth.css" />
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body class="mobile-reset-password-page">
  <?php include ROOT_PATH . '/resources/views/partials/theme-toggle.php'; ?>
  <!-- En-tête -->
  <header class="auth-header">
    <a href="<?= $base ?>/landing" class="brand-link">
      <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo EPI" class="brand-logo-img" onerror="this.src='<?= $asset ?>/images/logo.jpeg'" />
      <span class="brand-title">EPI <span class="brand-accent">Tchach</span></span>
    </a>
    <a href="<?= $base ?>/login" class="back-link">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
      Retour à la connexion
    </a>
  </header>

  <!-- Contenu Principal -->
  <main class="auth-main">
    <div class="blob blob-left"></div>
    <div class="blob blob-right"></div>

    <div class="auth-layout">
    <aside class="auth-visual">
      <div class="auth-visual-brand">
        <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo EPI" />
        <span>La communauté EPI</span>
      </div>
      <div class="auth-visual-art" aria-hidden="true">
        <span class="auth-orbit auth-orbit-one"></span>
        <span class="auth-orbit auth-orbit-two"></span>
        <span class="auth-orb"></span>
        <span class="auth-orb-glow"></span>
      </div>
      <div class="auth-visual-copy">
        <span class="auth-visual-kicker">Votre espace, en toute sécurité</span>
        <h2>Choisissez un nouveau mot de passe.</h2>
        <p>Protégez votre compte et retrouvez votre communauté EPI en toute sérénité.</p>
      </div>
      <div class="auth-visual-footer"><span>Ensemble, faisons grandir nos idées.</span><span class="auth-visual-dots" aria-hidden="true">● ● ●</span></div>
    </aside>
    <section class="auth-card">
      <div class="auth-card-header">
        <div class="mobile-reset-password-hero">
          <span class="mobile-reset-password-step"><span aria-hidden="true"></span>Étape 2/2 : Nouveau mot de passe</span>
          <span class="mobile-reset-password-emblem" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
            <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg></span>
          </span>
          <h1>Créer un nouveau mot de passe</h1>
          <p>Choisissez un mot de passe d’au moins 8 caractères, différent de votre mot de passe actuel.</p>
        </div>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-error">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($success)): ?>
        <div class="alert alert-success">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          <span><?= htmlspecialchars($success) ?></span>
        </div>
      <?php endif; ?>

      <form action="<?= $base ?>/reset-password" method="POST" class="auth-form mobile-reset-password-form" data-reset-password-form>
        <div class="form-group mobile-reset-password-field">
          <label for="nouveau_mot_de_passe" class="form-label">
            <span>Nouveau mot de passe</span>
            <span class="mobile-password-strength" data-password-strength>Très faible</span>
          </label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" class="form-input" placeholder="Entrez au moins 8 caractères" autocomplete="new-password" required minlength="8" aria-describedby="mobile-password-meter mobile-password-rules" data-new-password />
            <button type="button" class="toggle-password" data-target="nouveau_mot_de_passe" aria-label="Afficher ou masquer le nouveau mot de passe">
              <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
            </button>
          </div>
          <div class="mobile-password-meter" id="mobile-password-meter" aria-hidden="true">
            <span data-strength-bar></span><span data-strength-bar></span><span data-strength-bar></span><span data-strength-bar></span>
          </div>
        </div>

        <div class="form-group mobile-reset-password-field">
          <label for="confirmer_mot_de_passe" class="form-label">
            <span>Confirmer le nouveau mot de passe</span>
            <span class="mobile-password-match" data-password-match hidden>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 4 4L19 6"/></svg>
              Identique
            </span>
          </label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe" class="form-input" placeholder="Ressaisissez le mot de passe" autocomplete="new-password" required minlength="8" data-confirm-password />
            <button type="button" class="toggle-password" data-target="confirmer_mot_de_passe" aria-label="Afficher ou masquer la confirmation du mot de passe">
              <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
            </button>
          </div>
        </div>

        <div class="mobile-password-rules" id="mobile-password-rules" aria-live="polite">
          <span class="mobile-password-rules-title">Exigences de robustesse</span>
          <span class="mobile-password-rule" data-password-rule="length"><span aria-hidden="true">○</span>Minimum 8 caractères</span>
          <span class="mobile-password-rule" data-password-rule="casing-digit"><span aria-hidden="true">○</span>Au moins une majuscule et un chiffre</span>
          <span class="mobile-password-rule" data-password-rule="special"><span aria-hidden="true">○</span>Un caractère spécial (!@#$%)</span>
        </div>

        <div class="mobile-reset-password-actions">
          <button type="submit" class="btn-submit mobile-reset-password-submit" data-reset-password-submit>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Mettre à jour le mot de passe
          </button>
          <a class="mobile-reset-password-cancel" href="<?= $base ?>/login">Annuler et revenir à la connexion</a>
        </div>
      </form>

      <div class="mobile-reset-password-security">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        Cette étape est accessible après validation de votre code.
      </div>
      <div class="auth-card-footer">
        <a href="<?= $base ?>/login" class="auth-link">← Retour à la page de connexion</a>
      </div>
    </section>
    </div>
  </main>

  <footer class="auth-footer">
    © 2026 École Polytechnique Internationale de Yamoussoukro — EPI Tchach
  </footer>

  <script src="<?= $asset ?>/js/smartphone/auth.js" defer></script>
</body>
</html>
