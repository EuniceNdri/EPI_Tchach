<?php
$pageTitle = "Connexion — EPI Tchach";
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
<body class="mobile-login-page">
  <?php include ROOT_PATH . '/resources/views/partials/theme-toggle.php'; ?>
  <!-- En-tête -->
  <header class="auth-header">
    <a href="<?= $base ?>/landing" class="brand-link">
      <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo EPI" class="brand-logo-img" onerror="this.src='<?= $asset ?>/images/logo.jpeg'" />
      <span class="brand-title">EPI <span class="brand-accent">Tchach</span></span>
    </a>
    <a href="<?= $base ?>/landing" class="back-link">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
      Retour à l'accueil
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
        <span class="auth-visual-kicker">Échanger · Apprendre · Réussir</span>
        <h2>Votre communauté vous attend.</h2>
        <p>Retrouvez les étudiants et enseignants de l’EPI dans un espace de partage et d’entraide.</p>
      </div>
      <div class="auth-visual-footer"><span>Ensemble, faisons grandir nos idées.</span><span class="auth-visual-dots" aria-hidden="true">● ● ●</span></div>
    </aside>
    <section class="auth-card">
      <div class="auth-card-header">
        <div class="mobile-login-emblem" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M3 10.5 12 5l9 5.5v8a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5z" />
            <path d="M8 20v-6h8v6M7 10h.01M12 10h.01M17 10h.01" />
          </svg>
          <span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="m5 12 4 4L19 6" />
            </svg>
          </span>
        </div>
        <span class="auth-badge">Espace Membres EPI</span>
        <h1>Connexion à votre espace</h1>
        <p>Connectez-vous pour retrouver vos salons, cours et groupes d’entraide.</p>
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

      <form action="<?= $base ?>/login" method="POST" class="auth-form">
        <!-- Champ Email -->
        <div class="form-group">
          <label for="email" class="form-label">Adresse email</label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            <input type="email" id="email" name="email" class="form-input" placeholder="exemple@gmail.com" required autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
          </div>
        </div>

        <!-- Champ Mot de Passe -->
        <div class="form-group">
          <label for="mot_de_passe" class="form-label">Mot de passe</label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-input" placeholder="••••••••" required autocomplete="current-password" />
            <button type="button" class="toggle-password" data-target="mot_de_passe" aria-label="Afficher ou masquer">
              <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
            </button>
          </div>
        </div>

        <!-- Options du formulaire -->
        <div class="form-options">
          <label class="remember-me">
            <input type="checkbox" name="remember" />
            <span>Se souvenir de moi</span>
          </label>
          <a href="<?= $base ?>/forgot-password" class="forgot-link">Mot de passe oublié ?</a>
        </div>

        <button type="submit" class="btn-submit">Se connecter</button>
      </form>

      <div class="mobile-login-community">
        <span class="mobile-login-community-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="10" cy="7" r="4" />
            <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
        </span>
        <span>
          <strong>La communauté EPI vous attend</strong>
          <small>Échangez et apprenez avec les étudiants et enseignants.</small>
        </span>
      </div>

      <div class="auth-card-footer">
        <span>Vous n'avez pas encore de compte ?</span>
        <a href="<?= $base ?>/register<?= !empty($_SESSION['pending_zone_invite_token']) ? '?zone_invite_token=' . rawurlencode((string)$_SESSION['pending_zone_invite_token']) : '' ?>" class="auth-link">Créer un compte</a>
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
