<?php
$pageTitle = "Vérification du code — EPI Tchach";
$base = isset($baseUrl) ? $baseUrl : '';
$asset = isset($assetBase) ? $assetBase : (isset($baseUrl) ? $baseUrl . '/public/assets' : '/public/assets');
$logoPath = $asset . '/images/logo.jpeg';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= $asset ?>/css/smartphone/auth-base.css" />
  <link rel="stylesheet" href="<?= $asset ?>/css/smartphone/auth.css" />
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body class="mobile-verify-reset-page">
  <?php include ROOT_PATH . '/resources/views/partials/theme-toggle.php'; ?>
  <header class="auth-header">
    <a href="<?= $base ?>/landing" class="brand-link">
      <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo EPI" class="brand-logo-img" onerror="this.src='<?= $asset ?>/images/logo.jpeg'" />
      <span class="brand-title">EPI <span class="brand-accent">Tchach</span></span>
    </a>
    <a href="<?= $base ?>/forgot-password" class="back-link">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
      Changer d’adresse
    </a>
  </header>

  <main class="auth-main">
    <div class="blob blob-left"></div>
    <div class="blob blob-right"></div>
    <div class="auth-layout">
      <aside class="auth-visual">
        <div class="auth-visual-brand">
          <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo EPI" />
          <span>La communauté EPI</span>
        </div>
        <div class="auth-visual-copy">
          <span class="auth-visual-kicker">Votre espace, en toute sécurité</span>
          <h2>Vérifions votre identité.</h2>
          <p>Un code à usage unique protège la modification de votre mot de passe.</p>
        </div>
      </aside>

      <section class="auth-card">
        <div class="auth-card-header">
          <div class="mobile-reset-code-emblem" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6z" />
              <path d="M9 12a3 3 0 1 1 5.2 2M12 15v2" />
            </svg>
          </div>
          <span class="auth-badge">ÉTAPE 1 SUR 2 · VÉRIFICATION</span>
          <h1>Entrez le code de sécurité</h1>
          <p>Si un compte est associé à cette adresse, un code à 6 chiffres a été envoyé à :</p>
          <strong class="mobile-reset-code-email"><?= htmlspecialchars($maskedEmail) ?></strong>
        </div>

        <?php if (!empty($error)): ?>
          <div class="alert alert-error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?= htmlspecialchars($error) ?></span>
          </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
          <div class="alert alert-success" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span><?= htmlspecialchars($success) ?></span>
          </div>
        <?php endif; ?>

        <form action="<?= $base ?>/verify-reset-code" method="POST" class="auth-form mobile-reset-code-form">
          <div class="mobile-reset-code-field">
            <label for="reset-code">Code de vérification</label>
            <div class="mobile-reset-code-cells" data-reset-code-display>
              <?php for ($digit = 0; $digit < 6; $digit++): ?>
                <span data-reset-code-cell="<?= $digit ?>"></span>
              <?php endfor; ?>
              <input
                type="text"
                id="reset-code"
                name="code"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                autocomplete="one-time-code"
                aria-label="Code de vérification à 6 chiffres"
                data-reset-code-input
                required
              />
            </div>
            <p class="mobile-reset-code-hint">Le code expire après 10 minutes. Ne le partagez avec personne.</p>
          </div>

          <button type="submit" class="btn-submit mobile-reset-code-submit">
            <span>Valider le code</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
          </button>

          <button type="submit" name="action" value="resend" formnovalidate class="mobile-reset-code-resend">
            Renvoyer le code par e-mail
          </button>
        </form>

        <div class="mobile-reset-code-help">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M9.6 9a2.5 2.5 0 1 1 4.3 1.7c-1.2 1-1.9 1.3-1.9 2.8M12 17h.01" />
          </svg>
          <span>Vous ne recevez pas le message ? Vérifiez vos courriers indésirables ou demandez un nouvel envoi.</span>
        </div>

        <div class="auth-card-footer">
          <a href="<?= $base ?>/forgot-password" class="auth-link">← Changer d’adresse e-mail</a>
        </div>
      </section>
    </div>
  </main>

  <footer class="auth-footer">© 2026 École Polytechnique Internationale de Yamoussoukro — EPI Tchach</footer>
  <script src="<?= $asset ?>/js/smartphone/auth.js" defer></script>
</body>
</html>
