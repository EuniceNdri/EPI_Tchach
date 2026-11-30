<?php
$pageTitle = "Mot de passe oublié — EPI Tchach";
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
<body class="mobile-forgot-page">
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
        <h2>Nous vous aidons à retrouver l’accès.</h2>
        <p>Quelques instants suffisent pour demander un lien de réinitialisation sécurisé.</p>
      </div>
      <div class="auth-visual-footer"><span>Ensemble, faisons grandir nos idées.</span><span class="auth-visual-dots" aria-hidden="true">● ● ●</span></div>
    </aside>
    <section class="auth-card">
      <div class="auth-card-header">
        <div class="mobile-forgot-emblem" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6z" />
            <path d="M9 12a3 3 0 1 1 5.2 2M12 15v2" />
          </svg>
        </div>
        <span class="auth-badge">Récupération sécurisée</span>
        <h1>Mot de passe oublié ?</h1>
        <p>Indiquez l’adresse e-mail associée à votre compte. Vous pourrez ensuite suivre les instructions de réinitialisation.</p>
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

      <form action="<?= $base ?>/forgot-password" method="POST" class="auth-form">
        <div class="form-group">
          <label for="email" class="form-label">Adresse email</label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            <input type="email" id="email" name="email" class="form-input" placeholder="exemple@gmail.com" required autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
          </div>
          <p class="mobile-forgot-helper">Utilisez la même adresse que celle de votre compte EPI.</p>
        </div>

        <div class="mobile-forgot-notice">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6z" />
            <path d="m9 12 2 2 4-4" />
          </svg>
          <span>Pour protéger votre compte, nous ne révélons pas si une adresse est enregistrée.</span>
        </div>

        <button type="submit" class="btn-submit">
          <span>Envoyer la demande</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M5 12h14M13 6l6 6-6 6" />
          </svg>
        </button>
      </form>

      <div class="mobile-forgot-support">
        <span class="mobile-forgot-support-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M4 13v-2a8 8 0 0 1 16 0v2" />
            <path d="M4 13h3v6H6a2 2 0 0 1-2-2zm16 0h-3v6h1a2 2 0 0 0 2-2zM17 19a5 5 0 0 1-5 2" />
          </svg>
        </span>
        <span>
          <strong>Besoin d’aide ?</strong>
          <small>Vous pouvez revenir à la connexion pour réessayer.</small>
        </span>
      </div>

      <div class="auth-card-footer">
        <span>Vous vous souvenez de votre mot de passe ?</span>
        <a href="<?= $base ?>/login" class="auth-link">Se connecter</a>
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
