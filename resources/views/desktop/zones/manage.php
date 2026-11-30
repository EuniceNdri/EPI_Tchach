<?php
$base = is_string($baseUrl ?? null) ? $baseUrl : '';
$asset = is_string($assetBase ?? null) ? $assetBase : $base . '/public/assets';
$zones = is_array($zones ?? null) ? $zones : [];
$members = is_array($members ?? null) ? $members : [];
$categories = is_array($categories ?? null) ? $categories : [];
$invitations = is_array($invitations ?? null) ? $invitations : [];
$invitationHistory = is_array($invitationHistory ?? null) ? $invitationHistory : [];
$joinRequests = is_array($joinRequests ?? null) ? $joinRequests : [];
$managedPublications = is_array($managedPublications ?? null) ? $managedPublications : [];
$managedComments = is_array($managedComments ?? null) ? $managedComments : [];
$zoneInviteUrl = is_string($zoneInviteUrl ?? null) ? $zoneInviteUrl : '';
$managedZone = is_array($managedZone ?? null) ? $managedZone : null;
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : '';
$flashError = is_string($flashError ?? null) ? $flashError : '';
$canAdministerZone = (bool)($canAdministerZone ?? false);
$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : '';
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$managedZoneId = (int)($managedZone['id'] ?? 0);
$zoneUrl = $managedZoneId > 0 ? url('salon?zone=' . $managedZoneId) : url('zones');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <meta name="theme-color" content="#f5f7fb"/>
  <title><?= $managedZone ? 'Gérer ' . htmlspecialchars((string)$managedZone['nom'], ENT_QUOTES, 'UTF-8') : 'Gérer mes zones' ?> · EPI Tchach</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= htmlspecialchars($asset, ENT_QUOTES, 'UTF-8') ?>/css/desktop/community-shell.css"/>
  <style>
    :root {
      color-scheme: light;
      --page: #f5f7fb;
      --surface: #fff;
      --ink: #17233a;
      --muted: #68758a;
      --line: #e4e9f1;
      --green: #087c6e;
      --green-dark: #05675c;
      --green-soft: #e9f6f2;
      --orange: #b86121;
      --orange-soft: #fff3e8;
      --red: #b42332;
      --red-soft: #fff0f1;
      --shadow: 0 12px 32px rgba(27, 43, 69, .055);
    }
    * { box-sizing: border-box; }
    body {
      min-height: 100vh;
      margin: 0;
      background: var(--page);
      color: var(--ink);
      font: 15px/1.55 "DM Sans", system-ui, sans-serif;
    }
    a { color: var(--green-dark); }
    .manage-header {
      position: sticky;
      z-index: 20;
      top: 0;
      border-bottom: 1px solid rgba(228, 233, 241, .9);
      background: rgba(255, 255, 255, .92);
      backdrop-filter: blur(16px);
    }
    .header-inner, .page-wrap { width: min(1120px, calc(100% - 40px)); margin: 0 auto; }
    .header-inner { min-height: 68px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
    .brand { display: inline-flex; align-items: center; gap: 11px; color: var(--ink); text-decoration: none; font: 800 17px/1 "Manrope", sans-serif; letter-spacing: -.04em; }
    .brand img { width: 35px; height: 35px; object-fit: contain; }
    .brand span span { color: var(--green); }
    .header-links { display: flex; align-items: center; gap: 10px; }
    .header-link { display: inline-flex; min-height: 39px; align-items: center; justify-content: center; gap: 7px; padding: 0 13px; border: 1px solid var(--line); border-radius: 11px; color: var(--ink); background: var(--surface); font-size: 13px; font-weight: 700; text-decoration: none; transition: .18s ease; }
    .header-link:hover { border-color: #b6d9d1; background: #f6fbf9; color: var(--green-dark); }
    .page-wrap { padding: 34px 0 64px; }
    .breadcrumb { margin: 0 0 18px; color: var(--muted); font-size: 13px; }
    .breadcrumb a { color: inherit; text-decoration: none; }
    .breadcrumb a:hover { color: var(--green-dark); }
    .hero {
      position: relative;
      overflow: hidden;
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 24px;
      padding: 30px;
      border: 1px solid #dfece8;
      border-radius: 22px;
      background: linear-gradient(115deg, #fff 0%, #f8fcfa 68%, #edf8f4 100%);
      box-shadow: var(--shadow);
    }
    .hero::after { position: absolute; right: -42px; bottom: -132px; width: 280px; height: 280px; border: 1px solid rgba(8, 124, 110, .1); border-radius: 50%; content: ""; box-shadow: 0 0 0 28px rgba(8, 124, 110, .025), 0 0 0 58px rgba(8, 124, 110, .02); pointer-events: none; }
    .hero-copy, .hero-actions { position: relative; z-index: 1; }
    .eyebrow { display: inline-flex; align-items: center; gap: 7px; margin: 0 0 9px; color: var(--green-dark); font-size: 11px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
    .hero h1 { margin: 0; font: 800 clamp(27px, 4vw, 38px)/1.16 "Manrope", sans-serif; letter-spacing: -.045em; }
    .hero-description { max-width: 650px; margin: 11px 0 0; color: var(--muted); }
    .hero-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 17px; }
    .badge { display: inline-flex; align-items: center; gap: 6px; min-height: 27px; padding: 3px 10px; border: 1px solid var(--line); border-radius: 999px; background: #fff; color: #526078; font-size: 11px; font-weight: 800; }
    .badge-green { border-color: #cce8df; background: var(--green-soft); color: var(--green-dark); }
    .badge-orange { border-color: #f5d9c2; background: var(--orange-soft); color: var(--orange); }
    .hero-actions { display: flex; flex-shrink: 0; align-items: center; gap: 9px; }
    .button { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; gap: 8px; padding: 0 15px; border: 1px solid transparent; border-radius: 11px; background: var(--green); color: #fff; font: 700 13px "DM Sans", sans-serif; text-decoration: none; cursor: pointer; transition: .18s ease; }
    .button:hover { background: var(--green-dark); color: #fff; transform: translateY(-1px); }
    .button-secondary { border-color: var(--line); background: #fff; color: var(--ink); }
    .button-secondary:hover { border-color: #b6d9d1; background: #f6fbf9; color: var(--green-dark); }
    .button-danger { background: var(--red); }
    .button-danger:hover { background: #921b28; }
    .button-small { min-height: 34px; padding: 0 11px; border-radius: 9px; font-size: 12px; }
    .flash { display: flex; align-items: flex-start; gap: 10px; margin: 18px 0 0; padding: 13px 16px; border: 1px solid; border-radius: 12px; font-weight: 600; }
    .flash-success { border-color: #cce8df; background: var(--green-soft); color: #126653; }
    .flash-error { border-color: #f3c9ce; background: var(--red-soft); color: #9c2230; }
    .zone-picker { display: flex; align-items: center; justify-content: space-between; gap: 18px; margin: 22px 0 18px; padding: 15px 18px; border: 1px solid var(--line); border-radius: 15px; background: var(--surface); }
    .zone-picker-copy strong { display: block; font-size: 13px; }
    .zone-picker-copy span { display: block; margin-top: 2px; color: var(--muted); font-size: 12px; }
    .zone-picker select { width: min(420px, 55%); }
    .stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 13px; margin: 18px 0 26px; }
    .stat { display: flex; align-items: center; gap: 13px; min-height: 82px; padding: 15px 17px; border: 1px solid var(--line); border-radius: 15px; background: var(--surface); box-shadow: 0 4px 14px rgba(27, 43, 69, .025); }
    .stat-mark { display: grid; width: 42px; height: 42px; flex: 0 0 42px; place-items: center; border-radius: 13px; background: var(--green-soft); color: var(--green-dark); font: 800 16px "Manrope", sans-serif; }
    .stat:nth-child(2) .stat-mark { background: #eef2ff; color: #4a58a2; }
    .stat:nth-child(3) .stat-mark { background: var(--orange-soft); color: var(--orange); }
    .stat-value { display: block; font: 800 20px/1.1 "Manrope", sans-serif; letter-spacing: -.04em; }
    .stat-label { display: block; margin-top: 4px; color: var(--muted); font-size: 12px; }
    .manage-layout { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 16px; align-items: start; }
    .manage-sidebar { position: sticky; top: 84px; display: grid; gap: 7px; padding: 12px; border: 1px solid var(--line); border-radius: 17px; background: var(--surface); box-shadow: var(--shadow); }
    .manage-nav-group { display: grid; gap: 4px; }
    .manage-sidebar-title { margin: 9px 9px 2px; color: var(--muted); font-size: 10px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
    .manage-sidebar a { display: flex; align-items: center; gap: 10px; min-height: 42px; padding: 0 11px; border-radius: 10px; color: #58667c; font-size: 12px; font-weight: 700; text-decoration: none; }
    .manage-sidebar a:hover { background: #f3f8f6; color: var(--green-dark); }
    .manage-sidebar a[aria-current="page"] { background: var(--green-soft); color: var(--green-dark); }
    .manage-sidebar a > span:first-child { width: 18px; flex: 0 0 18px; text-align: center; }
    .content-panels { display: grid; grid-template-columns: 1fr; gap: 16px; min-width: 0; }
    .panel { min-width: 0; padding: 22px; border: 1px solid var(--line); border-radius: 17px; background: var(--surface); box-shadow: var(--shadow); scroll-margin-top: 88px; }
    .panel[hidden] { display: none; }
    .panel-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 15px; margin-bottom: 17px; }
    .panel-heading h2 { margin: 0; font: 800 17px/1.3 "Manrope", sans-serif; letter-spacing: -.025em; }
    .panel-heading p { margin: 5px 0 0; color: var(--muted); font-size: 12px; }
    .count-badge { display: inline-flex; min-width: 28px; height: 26px; align-items: center; justify-content: center; padding: 0 8px; border-radius: 999px; background: #f0f3f8; color: #536178; font-size: 11px; font-weight: 800; }
    .field { display: block; margin: 14px 0 0; color: #35435a; font-size: 12px; font-weight: 700; }
    .field input, .field textarea, .field select, .zone-picker select {
      display: block;
      width: 100%;
      min-height: 43px;
      margin-top: 6px;
      padding: 10px 12px;
      border: 1px solid #d9e0e9;
      border-radius: 10px;
      background: #fff;
      color: var(--ink);
      font: 500 13px "DM Sans", sans-serif;
      outline: none;
      transition: border-color .16s ease, box-shadow .16s ease;
    }
    .field textarea { min-height: 105px; resize: vertical; }
    .field input:focus, .field textarea:focus, .field select:focus, .zone-picker select:focus { border-color: #70b9aa; box-shadow: 0 0 0 3px rgba(8, 124, 110, .11); }
    .form-actions { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 16px; }
    .category-form { display: grid; grid-template-columns: 1fr 1.2fr auto; align-items: end; gap: 10px; padding: 13px; border: 1px solid #edf0f5; border-radius: 12px; background: #fafbfd; }
    .category-form .field { margin: 0; }
    .category-list, .member-list, .invitation-list { margin-top: 15px; border-top: 1px solid #edf0f5; }
    .list-row { display: flex; align-items: center; justify-content: space-between; gap: 15px; padding: 13px 0; border-bottom: 1px solid #edf0f5; }
    .list-row:last-child { border-bottom: 0; }
    .row-main { display: flex; min-width: 0; align-items: center; gap: 11px; }
    .avatar { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 12px; background: #e9f2ef; color: var(--green-dark); font: 800 13px "Manrope", sans-serif; }
    .row-title { display: block; overflow: hidden; color: var(--ink); font-size: 13px; font-weight: 800; text-overflow: ellipsis; }
    .row-subtitle { display: block; overflow: hidden; margin-top: 3px; color: var(--muted); font-size: 11px; text-overflow: ellipsis; }
    .row-actions { display: flex; flex: 0 0 auto; flex-wrap: wrap; justify-content: flex-end; gap: 7px; }
    .row-actions form, .list-row form { margin: 0; }
    .category-details { flex: 0 0 auto; }
    .category-details summary { color: var(--green-dark); font-size: 12px; font-weight: 800; cursor: pointer; }
    .category-edit { width: min(360px, calc(100vw - 56px)); padding: 10px 0 4px; }
    .member-actions { display: flex; align-items: center; gap: 7px; }
    .empty-state { margin: 14px 0 0; padding: 18px; border: 1px dashed #d9e0e9; border-radius: 12px; color: var(--muted); font-size: 13px; text-align: center; }
    .subheading { margin: 22px 0 0; font: 800 13px "Manrope", sans-serif; }
    .helper { margin: 7px 0 0; color: var(--muted); font-size: 12px; }
    .settings-panel { border-color: #f0d9d9; }
    .settings-note { margin: 0 0 17px; color: var(--muted); font-size: 12px; }
    .danger-zone { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 15px; border: 1px solid #f3d9dc; border-radius: 12px; background: #fffafa; }
    .danger-zone strong { display: block; color: #7d2530; font-size: 13px; }
    .danger-zone span { display: block; max-width: 560px; margin-top: 3px; color: #8e6e72; font-size: 11px; }
    .content-item { padding: 15px 0; border-top: 1px solid #edf0f5; }
    .content-item:first-of-type { border-top: 0; }
    .content-item p { margin: 7px 0 11px; color: #526078; font-size: 13px; overflow-wrap: anywhere; }
    .content-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; color: var(--muted); font-size: 11px; }
    .content-actions { display: flex; flex-wrap: wrap; gap: 7px; }
    .share-link { display: flex; gap: 8px; margin: 12px 0; }
    .share-link input { min-width: 0; flex: 1; padding: 9px 10px; border: 1px solid var(--line); border-radius: 9px; color: var(--muted); }
    .transfer-form { display: grid; grid-template-columns: 1fr auto; align-items: end; gap: 12px; max-width: 670px; }
    .empty-page { margin-top: 24px; padding: 44px 24px; border: 1px solid var(--line); border-radius: 20px; background: var(--surface); text-align: center; box-shadow: var(--shadow); }
    .empty-page-mark { display: grid; width: 56px; height: 56px; margin: 0 auto 15px; place-items: center; border-radius: 18px; background: var(--green-soft); color: var(--green-dark); font: 800 21px "Manrope", sans-serif; }
    .empty-page h2 { margin: 0; font: 800 21px "Manrope", sans-serif; }
    .empty-page p { max-width: 470px; margin: 9px auto 18px; color: var(--muted); }
    @media (max-width: 760px) {
      .header-inner, .page-wrap { width: min(100% - 28px, 600px); }
      .header-inner { min-height: 60px; }
      .brand { font-size: 15px; }
      .brand img { width: 31px; height: 31px; }
      .header-links { gap: 6px; }
      .header-link { min-height: 36px; padding: 0 10px; font-size: 11px; }
      .page-wrap { padding-top: 23px; }
      .hero { display: block; padding: 23px 20px; border-radius: 17px; }
      .hero-actions { margin-top: 19px; }
      .stats { gap: 8px; }
      .stat { min-height: 73px; gap: 8px; padding: 10px; }
      .stat-mark { width: 34px; height: 34px; flex-basis: 34px; border-radius: 10px; font-size: 13px; }
      .stat-value { font-size: 17px; }
      .stat-label { font-size: 10px; }
      .manage-layout { grid-template-columns: 1fr; }
      .manage-sidebar { position: static; display: flex; overflow-x: auto; gap: 8px; padding: 7px; }
      .manage-nav-group { display: flex; flex: 0 0 auto; gap: 4px; }
      .manage-sidebar-title { display: none; }
      .manage-sidebar a { flex: 0 0 auto; }
      .panel { padding: 18px; }
      .category-form { grid-template-columns: 1fr; }
      .category-form .button { width: 100%; }
      .zone-picker { align-items: flex-start; flex-direction: column; }
      .zone-picker select { width: 100%; }
    }
    @media (max-width: 480px) {
      .header-inner, .page-wrap { width: calc(100% - 22px); }
      .header-link-back span { display: none; }
      .header-link-back::after { content: "Zones"; }
      .hero h1 { font-size: 27px; }
      .hero-actions { display: grid; grid-template-columns: 1fr 1fr; }
      .hero-actions .button { padding: 0 9px; font-size: 11px; }
      .stats { grid-template-columns: 1fr 1fr; }
      .stat:last-child { grid-column: 1 / -1; }
      .list-row { align-items: flex-start; }
      .row-actions { align-items: flex-end; flex-direction: column; }
      .member-actions { flex-direction: column; }
      .danger-zone, .transfer-form { align-items: stretch; grid-template-columns: 1fr; flex-direction: column; }
      .danger-zone .button, .transfer-form .button { width: 100%; }
      .form-actions .button { flex: 1; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
    }
  </style>
</head>
<body>
  <header class="manage-header">
    <div class="header-inner">
      <a class="brand" href="<?= url('salon') ?>" aria-label="EPI Tchach, accueil">
        <img src="<?= htmlspecialchars($asset, ENT_QUOTES, 'UTF-8') ?>/images/logo_epi.svg" alt="">
        <span>EPI <span>Tchach</span></span>
      </a>
      <nav class="header-links" aria-label="Navigation">
        <a class="header-link header-link-back" href="<?= url('zones') ?>" aria-label="Retour aux zones">← <span>Retour aux zones</span></a>
        <?php if ($managedZone !== null): ?>
          <a class="header-link" href="<?= htmlspecialchars($zoneUrl, ENT_QUOTES, 'UTF-8') ?>">Ouvrir la zone</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="page-wrap">
    <p class="breadcrumb"><a href="<?= url('zones') ?>">Zones</a> <span aria-hidden="true">/</span> Gestion</p>

    <?php if ($flashSuccess !== ''): ?>
      <div class="flash flash-success" role="status"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
      <div class="flash flash-error" role="alert"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (!$zones): ?>
      <section class="empty-page">
        <div class="empty-page-mark" aria-hidden="true">Z</div>
        <h1>Pas encore de zone à gérer</h1>
        <p>Les zones que vous avez créées ou dont vous êtes administrateur apparaîtront ici. Vos rôles de délégué ou de chef de classe restent indépendants.</p>
        <a class="button" href="<?= url('zones') ?>">Découvrir les zones</a>
      </section>
    <?php else: ?>
      <?php if ($managedZone !== null): ?>
        <?php
          $zoneName = (string)($managedZone['nom'] ?? 'Zone');
          $zoneDescription = trim((string)($managedZone['description'] ?? ''));
          $zoneType = (string)($managedZone['type_zone'] ?? 'libre');
          $zoneVisibility = (string)($managedZone['visibilite'] ?? 'public');
          $initial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($zoneName, 0, 1)) : strtoupper(substr($zoneName, 0, 1));
        ?>
        <section class="hero" aria-labelledby="zone-title">
          <div class="hero-copy">
            <p class="eyebrow">Espace d’administration</p>
            <h1 id="zone-title"><?= htmlspecialchars($zoneName, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="hero-description"><?= $zoneDescription !== '' ? nl2br(htmlspecialchars($zoneDescription, ENT_QUOTES, 'UTF-8')) : 'Configurez votre espace, ses salons et ses membres depuis un seul endroit.' ?></p>
            <div class="hero-meta">
              <span class="badge"><?= htmlspecialchars(ucfirst($zoneType), ENT_QUOTES, 'UTF-8') ?></span>
              <span class="badge <?= $zoneVisibility === 'prive' ? 'badge-orange' : 'badge-green' ?>"><?= $zoneVisibility === 'prive' ? 'Privée' : 'Publique' ?></span>
              <span class="badge">Créée le <?= !empty($managedZone['date_creation']) ? htmlspecialchars(date('d/m/Y', strtotime((string)$managedZone['date_creation'])), ENT_QUOTES, 'UTF-8') : '—' ?></span>
              <?php if (empty($managedZone['est_active'])): ?><span class="badge badge-orange">Archivée</span><?php endif; ?>
              <?php if ($canAdministerZone): ?><span class="badge badge-green">Administrateur</span><?php endif; ?>
            </div>
          </div>
          <div class="hero-actions">
            <a class="button button-secondary" href="<?= url('zones') ?>">Changer de zone</a>
            <a class="button" href="<?= htmlspecialchars($zoneUrl, ENT_QUOTES, 'UTF-8') ?>">Ouvrir la zone <span aria-hidden="true">↗</span></a>
          </div>
        </section>

        <section class="zone-picker" aria-label="Sélectionner une zone à gérer">
          <div class="zone-picker-copy">
            <strong>Vos zones administrées</strong>
            <span>Sélectionnez une zone pour passer à sa gestion.</span>
          </div>
          <select id="zone-picker" aria-label="Zone à gérer" onchange="if (this.value) window.location.href = this.value">
            <?php foreach ($zones as $zone): ?>
              <option value="<?= htmlspecialchars(url('zones/manage?zone_id=' . (int)$zone['id']), ENT_QUOTES, 'UTF-8') ?>"
                <?= (int)$managedZone['id'] === (int)$zone['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars((string)$zone['nom'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string)$zone['type_zone'], ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </section>

        <section class="stats" aria-label="Statistiques de la zone">
          <article class="stat"><span class="stat-mark" aria-hidden="true"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></span><span><strong class="stat-value"><?= count($members) ?></strong><span class="stat-label">Membres</span></span></article>
          <article class="stat"><span class="stat-mark" aria-hidden="true">#</span><span><strong class="stat-value"><?= count($categories) ?></strong><span class="stat-label">Salons actifs</span></span></article>
          <article class="stat"><span class="stat-mark" aria-hidden="true">↗</span><span><strong class="stat-value"><?= count($invitations) + count($joinRequests) ?></strong><span class="stat-label">Invitations / demandes en attente</span></span></article>
        </section>

        <div class="manage-layout">
          <nav class="manage-sidebar" aria-label="Gestion de la zone">
            <div class="manage-nav-group">
              <span class="manage-sidebar-title">Gestion</span>
              <a href="#zone-info" data-management-tab="general" aria-current="page"><span aria-hidden="true">⌂</span>Général</a>
              <a href="#zone-members" data-management-tab="members"><span aria-hidden="true">♧</span>Membres</a>
              <a href="#zone-invitations" data-management-tab="invitations"><span aria-hidden="true">↗</span>Invitations <span class="count-badge"><?= count($invitations) + count($joinRequests) ?></span></a>
            </div>
            <div class="manage-nav-group">
              <span class="manage-sidebar-title">Contenu</span>
              <a href="#zone-categories" data-management-tab="categories"><span aria-hidden="true">▤</span>Salons</a>
              <a href="#zone-content" data-management-tab="content"><span aria-hidden="true">▣</span>Publications</a>
              <a href="#zone-reports" data-management-tab="moderation"><span aria-hidden="true">⚑</span>Signalements</a>
            </div>
            <div class="manage-nav-group">
              <span class="manage-sidebar-title">Communication</span>
              <a href="#zone-chat" data-management-tab="chat"><span aria-hidden="true">▤</span>Chat du groupe</a>
            </div>
            <?php if ($canAdministerZone): ?>
              <div class="manage-nav-group">
                <span class="manage-sidebar-title">Zone</span>
                <a href="#zone-settings" data-management-tab="settings"><span aria-hidden="true">⚙</span>Paramètres</a>
              </div>
            <?php endif; ?>
          </nav>
          <div class="content-panels" id="zone-management-panels">
          <section class="panel" id="zone-info" data-management-panel="general">
            <div class="panel-heading">
              <div><h2>Informations de la zone</h2><p>Le nom et la visibilité sont visibles par les membres.</p></div>
            </div>
            <form method="post" action="<?= url('zone/manage/update') ?>">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
              <?php if ($canAdministerZone): ?>
                <label class="field" for="zone-name">Nom de la zone<input id="zone-name" name="nom" maxlength="150" required value="<?= htmlspecialchars($zoneName, ENT_QUOTES, 'UTF-8') ?>"></label>
              <?php endif; ?>
              <label class="field" for="zone-description">Description<textarea id="zone-description" name="description" maxlength="1000" placeholder="Présentez l’objectif de cette zone…"><?= htmlspecialchars($zoneDescription, ENT_QUOTES, 'UTF-8') ?></textarea></label>
              <?php if ($canAdministerZone): ?>
                <label class="field" for="zone-visibility">Visibilité
                  <select id="zone-visibility" name="visibilite">
                    <option value="public" <?= $zoneVisibility === 'public' ? 'selected' : '' ?>>Publique — visible par tous</option>
                    <option value="prive" <?= $zoneVisibility === 'prive' ? 'selected' : '' ?>>Privée — accès sur invitation</option>
                  </select>
                </label>
              <?php else: ?>
                <input type="hidden" name="nom" value="<?= htmlspecialchars($zoneName, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="visibilite" value="<?= htmlspecialchars($zoneVisibility, ENT_QUOTES, 'UTF-8') ?>">
              <?php endif; ?>
              <div class="form-actions"><button class="button" type="submit">Enregistrer les modifications</button></div>
            </form>
          </section>

          <section class="panel" id="zone-categories" data-management-panel="categories">
            <div class="panel-heading">
              <div><h2>Salons de discussion</h2><p>Organisez les échanges par sujet.</p></div>
              <span class="count-badge"><?= count($categories) ?></span>
            </div>
            <?php if ($canAdministerZone): ?>
              <form class="category-form" method="post" action="<?= url('zone/manage/category/create') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                <label class="field" for="category-name">Nom du salon<input id="category-name" name="nom" maxlength="150" required placeholder="Ex. Révisions"></label>
                <label class="field" for="category-description">Description <span class="helper">(facultative)</span><input id="category-description" name="description" maxlength="1000" placeholder="Sujet ou consignes"></label>
                <button class="button button-small" type="submit">Créer</button>
              </form>
            <?php endif; ?>
            <?php if (!$categories): ?>
              <p class="empty-state">Aucun salon actif pour le moment.</p>
            <?php else: ?>
              <div class="category-list">
                <?php foreach ($categories as $category): ?>
                  <div class="list-row">
                    <div class="row-main">
                      <span class="avatar" aria-hidden="true">#</span>
                      <div><span class="row-title"><?= htmlspecialchars((string)$category['nom'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="row-subtitle"><?= htmlspecialchars((string)($category['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Salon de discussion' ?></span>
                      </div>
                    </div>
                    <?php if ($canAdministerZone): ?>
                      <div class="row-actions">
                        <form method="post" action="<?= url('zone/manage/category/reorder') ?>">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                          <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                          <input type="hidden" name="direction" value="up">
                          <button class="button button-secondary button-small" type="submit" aria-label="Monter ce salon">↑</button>
                        </form>
                        <form method="post" action="<?= url('zone/manage/category/reorder') ?>">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                          <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                          <input type="hidden" name="direction" value="down">
                          <button class="button button-secondary button-small" type="submit" aria-label="Descendre ce salon">↓</button>
                        </form>
                        <details class="category-details">
                          <summary>Modifier</summary>
                          <form class="category-edit" method="post" action="<?= url('zone/manage/category/update') ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                            <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                            <label class="field">Nom<input name="nom" maxlength="150" required value="<?= htmlspecialchars((string)$category['nom'], ENT_QUOTES, 'UTF-8') ?>"></label>
                            <label class="field">Description<input name="description" maxlength="1000" value="<?= htmlspecialchars((string)($category['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                            <div class="form-actions"><button class="button button-small" type="submit">Enregistrer</button></div>
                          </form>
                        </details>
                        <form method="post" action="<?= url('zone/manage/category/deactivate') ?>" onsubmit="return confirm('Désactiver ce salon ?')">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                          <input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>">
                          <button class="button button-danger button-small" type="submit">Désactiver</button>
                        </form>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>

          <section class="panel" id="zone-members" data-management-panel="members">
            <div class="panel-heading">
              <div><h2>Membres</h2><p>Consultez les membres et gérez les administrateurs de cette zone.</p></div>
              <span class="count-badge"><?= count($members) ?></span>
            </div>
            <?php if (!$members): ?>
              <p class="empty-state">Aucun membre n’est encore associé à cette zone.</p>
            <?php else: ?>
              <div class="member-list">
                <?php foreach ($members as $member): ?>
                  <?php
                    $memberId = (int)$member['id'];
                    $isOwner = (int)($managedZone['createur_id'] ?? 0) === $memberId;
                    $memberName = trim((string)($member['prenom'] ?? '') . ' ' . (string)($member['nom'] ?? ''));
                    $memberInitial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($memberName, 0, 1)) : strtoupper(substr($memberName, 0, 1));
                  ?>
                  <div class="list-row">
                    <div class="row-main">
                      <span class="avatar" aria-hidden="true"><?= htmlspecialchars($memberInitial, ENT_QUOTES, 'UTF-8') ?></span>
                      <div>
                        <span class="row-title"><?= htmlspecialchars($memberName, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="row-subtitle"><?= htmlspecialchars((string)($member['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= $isOwner ? 'Créateur' : (!empty($member['is_zone_admin']) ? 'Administrateur de zone' : 'Membre') ?></span>
                      </div>
                    </div>
                    <?php if ($canAdministerZone && !$isOwner && $memberId !== $currentUserId): ?>
                      <div class="row-actions member-actions">
                        <form method="post" action="<?= url('zone/manage/admin/set') ?>">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                          <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                          <input type="hidden" name="member_id" value="<?= $memberId ?>">
                          <input type="hidden" name="action" value="<?= !empty($member['is_zone_admin']) ? 'demote' : 'promote' ?>">
                          <button class="button button-secondary button-small" type="submit"><?= !empty($member['is_zone_admin']) ? 'Retirer admin' : 'Nommer admin' ?></button>
                        </form>
                        <form method="post" action="<?= url('zone/manage/member/remove') ?>" onsubmit="return confirm('Retirer ce membre et, le cas échéant, ses droits d’administration locale ?')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                            <input type="hidden" name="member_id" value="<?= $memberId ?>">
                            <button class="button button-danger button-small" type="submit">Retirer</button>
                        </form>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>

          <section class="panel" id="zone-invitations" data-management-panel="invitations">
            <div class="panel-heading">
              <div><h2>Invitations et demandes d’accès</h2><p>Les demandes privées sont ajoutées à la zone après validation d’un administrateur.</p></div>
              <span class="count-badge"><?= count($invitations) + count($joinRequests) ?></span>
            </div>
            <?php if ($canAdministerZone): ?>
              <form method="post" action="<?= url('zone/invite') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                <input type="hidden" name="return_to" value="manage">
                <label class="field" for="zone-invite-user">Adresse courriel, matricule ou nom complet
                  <input id="zone-invite-user" name="user_identifier" maxlength="150" required placeholder="exemple@epi.ci">
                </label>
                <div class="form-actions"><button class="button" type="submit">Envoyer une invitation</button></div>
              </form>
            <?php endif; ?>
            <?php if ($zoneInviteUrl !== ''): ?>
              <h3 class="subheading">Lien de partage</h3>
              <p class="helper"><?= $zoneVisibility === 'prive' ? 'Le lien permet de demander l’accès ; un administrateur doit approuver la demande.' : 'Le lien permet de rejoindre directement cette zone publique.' ?></p>
              <div class="share-link">
                <input type="text" readonly value="<?= htmlspecialchars($zoneInviteUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="Lien d’invitation">
                <button class="button button-secondary button-small" type="button" data-copy-link="<?= htmlspecialchars($zoneInviteUrl, ENT_QUOTES, 'UTF-8') ?>">Copier le lien</button>
              </div>
              <span class="helper" data-copy-status role="status"></span>
            <?php endif; ?>
            <?php if ($canAdministerZone): ?>
              <div id="zone-join-requests">
                <h3 class="subheading">Demandes à valider · <?= count($joinRequests) ?></h3>
                <?php if (!$joinRequests): ?>
                  <p class="empty-state">Aucune demande d’accès en attente.</p>
                <?php else: ?>
                  <div class="invitation-list">
                    <?php foreach ($joinRequests as $request): ?>
                      <?php $requestName = trim((string)$request['prenom'] . ' ' . (string)$request['nom']); ?>
                      <div class="list-row">
                        <div class="row-main"><span class="avatar" aria-hidden="true">?</span><div>
                          <span class="row-title"><?= htmlspecialchars($requestName, ENT_QUOTES, 'UTF-8') ?></span>
                          <span class="row-subtitle">
                            <?= htmlspecialchars((string)$request['email'], ENT_QUOTES, 'UTF-8') ?>
                            · proposé par <?= htmlspecialchars(trim((string)$request['inviter_prenom'] . ' ' . (string)$request['inviter_nom']), ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        </div></div>
                        <div class="row-actions">
                          <form method="post" action="<?= url('zone/manage/join-request/review') ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                            <input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                            <input type="hidden" name="decision" value="acceptee">
                            <button class="button button-small" type="submit">Approuver</button>
                          </form>
                          <form method="post" action="<?= url('zone/manage/join-request/review') ?>" onsubmit="return confirm('Refuser cette demande d’accès ?')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                            <input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                            <input type="hidden" name="decision" value="refusee">
                            <button class="button button-danger button-small" type="submit">Refuser</button>
                          </form>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <h3 class="subheading">En attente</h3>
            <?php if (!$invitations): ?>
              <p class="empty-state">Aucune invitation en attente.</p>
            <?php else: ?>
              <div class="invitation-list">
                <?php foreach ($invitations as $invitation): ?>
                  <?php $invitationName = trim((string)($invitation['prenom'] ?? '') . ' ' . (string)($invitation['nom'] ?? '')); ?>
                  <div class="list-row">
                    <div class="row-main"><span class="avatar" aria-hidden="true">↗</span><div>
                      <span class="row-title"><?= htmlspecialchars($invitationName, ENT_QUOTES, 'UTF-8') ?></span>
                      <span class="row-subtitle"><?= htmlspecialchars((string)($invitation['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    </div></div>
                    <?php if ($canAdministerZone): ?>
                      <form method="post" action="<?= url('zone/manage/invitation/cancel') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                        <input type="hidden" name="invitation_id" value="<?= (int)$invitation['id'] ?>">
                        <button class="button button-secondary button-small" type="submit">Annuler</button>
                      </form>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <?php if ($canAdministerZone): ?>
              <h3 class="subheading">Historique récent</h3>
              <?php if (!$invitationHistory): ?>
                <p class="empty-state">Aucune invitation terminée pour le moment.</p>
              <?php else: ?>
                <div class="invitation-list">
                  <?php foreach ($invitationHistory as $historyItem): ?>
                    <?php $historyName = trim((string)$historyItem['prenom'] . ' ' . (string)$historyItem['nom']); ?>
                    <div class="list-row">
                      <div class="row-main"><span class="avatar" aria-hidden="true"><?= ($historyItem['statut'] ?? '') === 'acceptee' ? '✓' : '×' ?></span><div>
                        <span class="row-title"><?= htmlspecialchars($historyName, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="row-subtitle"><?= htmlspecialchars((string)$historyItem['email'], ENT_QUOTES, 'UTF-8') ?> · <?= ($historyItem['statut'] ?? '') === 'acceptee' ? 'Acceptée' : 'Refusée / annulée' ?></span>
                      </div></div>
                      <span class="row-subtitle"><?= !empty($historyItem['date_reponse']) ? htmlspecialchars(date('d/m/Y', strtotime((string)$historyItem['date_reponse'])), ENT_QUOTES, 'UTF-8') : '' ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </section>

          <section class="panel" id="zone-content" data-management-panel="content">
            <div class="panel-heading">
              <div><h2>Publications et commentaires</h2><p>Modérez uniquement le contenu publié dans cette zone. Suspendre un compte reste réservé à l’administration de la plateforme.</p></div>
              <span class="count-badge"><?= count($managedPublications) ?></span>
            </div>
            <?php if (!$managedPublications): ?>
              <p class="empty-state">Aucune publication à modérer.</p>
            <?php else: ?>
              <?php foreach ($managedPublications as $publication): ?>
                <article class="content-item">
                  <div class="content-meta">
                    <strong><?= htmlspecialchars(trim((string)$publication['prenom'] . ' ' . (string)$publication['nom']), ENT_QUOTES, 'UTF-8') ?></strong>
                    <span>· <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$publication['date_creation'])), ENT_QUOTES, 'UTF-8') ?></span>
                    <span>· <?= (int)$publication['comments_count'] ?> commentaire(s)</span>
                    <?php if (!empty($publication['est_epingle'])): ?><span class="badge badge-green">Épinglée</span><?php endif; ?>
                    <?php if (!empty($publication['commentaires_fermes'])): ?><span class="badge badge-orange">Commentaires fermés</span><?php endif; ?>
                  </div>
                  <h3 class="subheading"><?= htmlspecialchars((string)$publication['titre'], ENT_QUOTES, 'UTF-8') ?></h3>
                  <p><?= nl2br(htmlspecialchars((string)$publication['contenu'], ENT_QUOTES, 'UTF-8')) ?></p>
                  <div class="content-actions">
                    <?php foreach ([
                      'pin' => !empty($publication['est_epingle']) ? 'Désépingler' : 'Épingler',
                      'comments' => !empty($publication['commentaires_fermes']) ? 'Rouvrir les commentaires' : 'Fermer les commentaires',
                    ] as $contentAction => $contentLabel): ?>
                      <form method="post" action="<?= url('zone/manage/content/moderate') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                        <input type="hidden" name="target" value="publication">
                        <input type="hidden" name="target_id" value="<?= (int)$publication['id'] ?>">
                        <input type="hidden" name="action" value="<?= $contentAction ?>">
                        <button class="button button-secondary button-small" type="submit"><?= $contentLabel ?></button>
                      </form>
                    <?php endforeach; ?>
                    <form method="post" action="<?= url('zone/manage/content/moderate') ?>" onsubmit="return confirm('Supprimer définitivement cette publication et ses commentaires ?')">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                      <input type="hidden" name="target" value="publication">
                      <input type="hidden" name="target_id" value="<?= (int)$publication['id'] ?>">
                      <input type="hidden" name="action" value="delete">
                      <button class="button button-danger button-small" type="submit">Supprimer</button>
                    </form>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
            <h3 class="subheading">Commentaires récents</h3>
            <?php if (!$managedComments): ?>
              <p class="empty-state">Aucun commentaire à modérer.</p>
            <?php else: ?>
              <?php foreach ($managedComments as $comment): ?>
                <article class="content-item">
                  <div class="content-meta">
                    <strong><?= htmlspecialchars(trim((string)$comment['prenom'] . ' ' . (string)$comment['nom']), ENT_QUOTES, 'UTF-8') ?></strong>
                    <span>· Sur « <?= htmlspecialchars((string)$comment['titre'], ENT_QUOTES, 'UTF-8') ?> »</span>
                    <?php if (!empty($comment['est_epingle'])): ?><span class="badge badge-green">Épinglé</span><?php endif; ?>
                  </div>
                  <p><?= nl2br(htmlspecialchars((string)$comment['contenu'], ENT_QUOTES, 'UTF-8')) ?></p>
                  <div class="content-actions">
                    <form method="post" action="<?= url('zone/manage/content/moderate') ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                      <input type="hidden" name="target" value="comment">
                      <input type="hidden" name="target_id" value="<?= (int)$comment['id'] ?>">
                      <input type="hidden" name="action" value="pin">
                      <button class="button button-secondary button-small" type="submit"><?= !empty($comment['est_epingle']) ? 'Désépingler' : 'Épingler' ?></button>
                    </form>
                    <form method="post" action="<?= url('zone/manage/content/moderate') ?>" onsubmit="return confirm('Supprimer ce commentaire ?')">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                      <input type="hidden" name="target" value="comment">
                      <input type="hidden" name="target_id" value="<?= (int)$comment['id'] ?>">
                      <input type="hidden" name="action" value="delete">
                      <button class="button button-danger button-small" type="submit">Supprimer</button>
                    </form>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </section>

          <section class="panel" id="zone-reports" data-management-panel="moderation">
            <div class="panel-heading"><div><h2>Modération</h2><p>Consultez les signalements concernant cette zone.</p></div></div>
            <a class="button button-secondary" href="<?= url('moderation?zone_id=' . $managedZoneId) ?>">Voir les signalements <span aria-hidden="true">↗</span></a>
          </section>

          <section class="panel" id="zone-chat" data-management-panel="chat">
            <div class="panel-heading"><div><h2>Chat du groupe</h2><p>Accédez à la conversation de la zone et à sa liste de membres.</p></div></div>
            <a class="button" href="<?= url('messages?group=' . $managedZoneId) ?>">Ouvrir le chat <span aria-hidden="true">↗</span></a>
          </section>

          <?php if ($canAdministerZone && $zoneType === 'libre' && count($members) > 1): ?>
            <section class="panel" id="zone-transfer" data-management-panel="settings">
              <div class="panel-heading"><div><h2>Transférer l’administration</h2><p>Le membre choisi deviendra le créateur et l’administrateur principal de cette zone.</p></div></div>
              <form class="transfer-form" method="post" action="<?= url('zone/manage/admin/transfer') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                <label class="field" for="new-admin">Nouvel administrateur
                  <select id="new-admin" name="new_admin_id" required>
                    <option value="">Choisir un membre</option>
                    <?php foreach ($members as $member): if ((int)$member['id'] === $currentUserId) continue; ?>
                      <option value="<?= (int)$member['id'] ?>"><?= htmlspecialchars(trim((string)$member['prenom'] . ' ' . (string)$member['nom']), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <button class="button button-secondary" type="submit" onclick="return confirm('Transférer l’administration de cette zone ?')">Transférer l’administration</button>
              </form>
            </section>
          <?php endif; ?>

          <?php if ($canAdministerZone): ?>
            <section class="panel settings-panel" id="zone-settings" data-management-panel="settings">
              <div class="panel-heading"><div><h2>Paramètres sensibles</h2><p>Les actions ci-dessous peuvent affecter l’accès à la zone et à son contenu.</p></div></div>
              <p class="settings-note">L’archivage désactive temporairement la zone. La suppression définitive efface aussi les salons, publications, invitations et messages associés.</p>
              <div class="danger-zone">
                <div><strong>Archiver la zone</strong><span>La zone ne sera plus accessible aux membres. Cette action est réversible par l’administration de la plateforme.</span></div>
                <form method="post" action="<?= url('zone/manage/archive') ?>" onsubmit="return confirm('Archiver cette zone ? Les membres ne pourront plus y accéder.')">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                  <button class="button button-secondary" type="submit">Archiver</button>
                </form>
              </div>
              <?php if ($zoneType === 'libre'): ?>
                <div class="danger-zone" style="margin-top:10px;">
                  <div><strong>Supprimer définitivement</strong><span>Cette action est irréversible et supprimera tout le contenu associé à la zone.</span></div>
                  <form method="post" action="<?= url('zone/manage/delete') ?>" onsubmit="return confirm('Supprimer définitivement cette zone et tous ses contenus associés ? Cette action est irréversible.')">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="zone_id" value="<?= $managedZoneId ?>">
                    <button class="button button-danger" type="submit">Supprimer la zone</button>
                  </form>
                </div>
              <?php endif; ?>
            </section>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <section class="empty-page">
          <div class="empty-page-mark" aria-hidden="true">Z</div>
          <h1>Choisir une zone</h1>
          <p>Sélectionnez la zone à administrer pour accéder à ses membres, salons et paramètres.</p>
          <label class="field" for="zone-picker">Zone
            <select id="zone-picker" onchange="if (this.value) window.location.href = this.value">
              <option value="">Sélectionner une zone</option>
              <?php foreach ($zones as $zone): ?>
                <option value="<?= htmlspecialchars(url('zones/manage?zone_id=' . (int)$zone['id']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$zone['nom'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string)$zone['type_zone'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>
  <script>
    (() => {
      const navItems = Array.from(document.querySelectorAll('[data-management-tab]'));
      const panels = Array.from(document.querySelectorAll('[data-management-panel]'));
      if (!navItems.length || !panels.length) return;

      const activateTab = (tabName, updateHash) => {
        const selected = navItems.find((item) => item.dataset.managementTab === tabName);
        if (!selected) return;
        navItems.forEach((item) => {
          if (item.dataset.managementTab === tabName) item.setAttribute('aria-current', 'page');
          else item.removeAttribute('aria-current');
        });
        panels.forEach((panel) => {
          panel.hidden = panel.dataset.managementPanel !== tabName;
        });
        if (updateHash) history.replaceState(null, '', selected.getAttribute('href'));
      };

      const requestedId = window.location.hash.slice(1);
      const initialPanel = panels.find((panel) => panel.id === requestedId
        || (requestedId !== '' && panel.contains(document.getElementById(requestedId))));
      const initialNav = initialPanel
        ? navItems.find((item) => item.dataset.managementTab === initialPanel.dataset.managementPanel)
        : null;
      activateTab(initialNav ? initialNav.dataset.managementTab : 'general', false);

      navItems.forEach((item, index) => {
        item.addEventListener('click', (event) => {
          event.preventDefault();
          activateTab(item.dataset.managementTab, true);
        });
        item.addEventListener('keydown', (event) => {
          if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
          event.preventDefault();
          const nextIndex = event.key === 'Home' ? 0
            : event.key === 'End' ? navItems.length - 1
            : (index + (event.key === 'ArrowDown' ? 1 : navItems.length - 1)) % navItems.length;
          navItems[nextIndex].focus();
          navItems[nextIndex].click();
        });
      });

      document.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.addEventListener('click', async () => {
          const status = button.closest('.share-link')?.nextElementSibling;
          try {
            await navigator.clipboard.writeText(button.dataset.copyLink || '');
            if (status) status.textContent = 'Lien copié.';
          } catch (error) {
            if (status) status.textContent = 'Copie impossible. Sélectionnez le lien affiché pour le copier.';
          }
        });
      });
    })();
  </script>
</body>
</html>
