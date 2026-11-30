<?php
$base = isset($baseUrl) ? $baseUrl : '';
$asset = isset($assetBase) ? $assetBase : (isset($baseUrl) ? $baseUrl . '/public/assets' : '/public/assets');
$zones = is_array($zones ?? null) ? $zones : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Administration — Zones · EPI Tchach</title>
  <link rel="stylesheet" href="<?= htmlspecialchars($asset, ENT_QUOTES, 'UTF-8') ?>/css/desktop/admin.css"/>
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body data-base-url="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>">
  <?php include ROOT_PATH . '/resources/views/partials/theme-toggle.php'; ?>
  <div class="admin-wrapper">
    <?php include ROOT_PATH . '/resources/views/desktop/partials/admin-sidebar.php'; ?>
    <main class="admin-main-area">
      <header class="admin-topbar">
        <div class="topbar-left"><h1 class="page-title">Toutes les zones</h1></div>
        <div class="topbar-right"><a href="<?= url('admin') ?>" class="btn-table-action">Tableau de bord</a></div>
      </header>
      <div class="admin-content">
        <?php if (!empty($_SESSION['flash_success'])): ?>
          <div class="admin-card" role="status"><?= htmlspecialchars((string)$_SESSION['flash_success']) ?><?php unset($_SESSION['flash_success']); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
          <div class="admin-card" role="alert"><?= htmlspecialchars((string)$_SESSION['flash_error']) ?><?php unset($_SESSION['flash_error']); ?></div>
        <?php endif; ?>

        <section class="admin-card" style="margin-bottom:1.5rem;">
          <h2 class="card-title">Créer une zone officielle</h2>
          <p>Cette zone sera également administrée par le compte plateforme qui la crée.</p>
          <form method="post" action="<?= url('admin/zones/action') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"/>
            <input type="hidden" name="action" value="create"/>
            <div class="admin-section-grid" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:1rem;">
              <label>Nom
                <input name="nom" maxlength="150" required/>
              </label>
              <label>Type
                <select name="type_zone">
                  <option value="generale">Générale</option>
                  <option value="filiere">Filière</option>
                  <option value="professeurs">Professeurs</option>
                  <option value="delegation">Délégation</option>
                </select>
              </label>
              <label>Visibilité
                <select name="visibilite">
                  <option value="public">Publique</option>
                  <option value="prive">Privée</option>
                </select>
              </label>
            </div>
            <label>Description
              <textarea name="description" maxlength="1000" rows="3"></textarea>
            </label>
            <button type="submit" class="btn-table-action">Créer la zone</button>
          </form>
        </section>

        <section class="admin-card">
          <h2 class="card-title"><?= count($zones) ?> zone(s)</h2>
          <?php if (!$zones): ?>
            <p>Aucune zone n’a été créée.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr><th>Zone</th><th>Créateur</th><th>Visibilité</th><th>Membres</th><th>Salons</th><th>Signalements</th><th>État</th><th>Actions</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($zones as $zone): ?>
                    <tr>
                      <td>
                        <strong><?= htmlspecialchars((string)$zone['nom']) ?></strong>
                        <div><?= htmlspecialchars((string)$zone['type_zone']) ?><?= !empty($zone['est_generale']) ? ' · générale' : '' ?></div>
                        <?php if (!empty($zone['description'])): ?><small><?= htmlspecialchars((string)$zone['description']) ?></small><?php endif; ?>
                      </td>
                      <td><?= htmlspecialchars(trim((string)($zone['creator_prenom'] ?? '') . ' ' . (string)($zone['creator_nom'] ?? '')) ?: 'Compte supprimé') ?></td>
                      <td><?= ($zone['visibilite'] ?? '') === 'prive' ? 'Privée' : 'Publique' ?></td>
                      <td><?= (int)$zone['members_count'] ?></td>
                      <td><?= (int)$zone['categories_count'] ?></td>
                      <td>
                        <?php if ((int)$zone['pending_reports'] > 0): ?>
                          <a href="<?= url('admin/moderation?zone_id=' . (int)$zone['id']) ?>"><?= (int)$zone['pending_reports'] ?> en attente</a>
                        <?php else: ?>0<?php endif; ?>
                      </td>
                      <td><?= !empty($zone['est_active']) ? 'Active' : 'Archivée' ?></td>
                      <td>
                        <div style="display:flex;flex-wrap:wrap;gap:.45rem;">
                          <a class="btn-table-action" href="<?= url('salon?zone=' . (int)$zone['id']) ?>">Ouvrir</a>
                          <form method="post" action="<?= url('admin/zones/action') ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"/>
                            <input type="hidden" name="zone_id" value="<?= (int)$zone['id'] ?>"/>
                            <input type="hidden" name="action" value="<?= !empty($zone['est_active']) ? 'archive' : 'activate' ?>"/>
                            <button type="submit" class="btn-table-action"><?= !empty($zone['est_active']) ? 'Archiver' : 'Réactiver' ?></button>
                          </form>
                          <form method="post" action="<?= url('admin/zones/action') ?>" onsubmit="return confirm('Supprimer définitivement cette zone, ses salons, ses publications et ses messages associés ? Cette action est irréversible.')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"/>
                            <input type="hidden" name="zone_id" value="<?= (int)$zone['id'] ?>"/>
                            <input type="hidden" name="action" value="delete"/>
                            <button type="submit" class="btn-table-action" style="background:#a52828;color:#fff;">Supprimer</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
