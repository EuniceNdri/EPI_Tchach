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
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= $asset ?>/css/desktop/auth.css" />
  <link rel="stylesheet" href="<?= $asset ?>/css/smartphone/auth.css" />
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body>
  <?php include ROOT_PATH . '/resources/views/partials/theme-toggle.php'; ?>
  <header class="auth-header">
    <a href="<?= $base ?>/landing" class="brand-link">
      <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo EPI" class="brand-logo-img" />
      <span class="brand-title">EPI <span class="brand-accent">Tchach</span></span>
    </a>
    <a href="<?= $base ?>/forgot-password" class="back-link">Changer d’adresse</a>
  </header>
  <main class="auth-main">
    <div class="auth-layout">
      <aside class="auth-visual">
        <div class="auth-visual-brand"><img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo EPI" /><span>La communauté EPI</span></div>
        <div class="auth-visual-copy">
          <span class="auth-visual-kicker">Votre espace, en toute sécurité</span>
          <h2>Vérifions votre identité.</h2>
          <p>Un code à usage unique protège la modification de votre mot de passe.</p>
        </div>
      </aside>
      <section class="auth-card">
        <div class="auth-card-header">
          <span class="auth-badge">Étape 1 sur 2 · Vérification</span>
          <h1>Entrez le code de sécurité</h1>
          <p>Si un compte est associé à cette adresse, un code à 6 chiffres a été envoyé à <strong><?= htmlspecialchars($maskedEmail) ?></strong>.</p>
        </div>
        <?php if (!empty($error)): ?>
          <div class="alert alert-error" role="alert"><span><?= htmlspecialchars($error) ?></span></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
          <div class="alert alert-success" role="status"><span><?= htmlspecialchars($success) ?></span></div>
        <?php endif; ?>
        <form action="<?= $base ?>/verify-reset-code" method="POST" class="auth-form">
          <div class="form-group">
            <label for="reset-code" class="form-label">Code de vérification</label>
            <input type="text" id="reset-code" name="code" class="form-input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" data-reset-code-input required />
            <p class="profile-photo-note">Le code expire après 10 minutes et ne peut être utilisé qu’une seule fois.</p>
          </div>
          <button type="submit" class="btn-submit">Valider le code</button>
          <button type="submit" name="action" value="resend" formnovalidate class="auth-link">Renvoyer le code par e-mail</button>
        </form>
        <div class="auth-card-footer"><a href="<?= $base ?>/forgot-password" class="auth-link">Changer d’adresse e-mail</a></div>
      </section>
    </div>
  </main>
  <footer class="auth-footer">© 2026 École Polytechnique Internationale de Yamoussoukro — EPI Tchach</footer>
</body>
</html>
