<?php
/**
 * ==============================================================
 * resources/views/desktop/zones/index.php
 * Espaces & Salons Campus · Architecture EPI Tchach
 * ==============================================================
 */

$base = is_string($baseUrl ?? null) ? $baseUrl : '';
$asset = is_string($assetBase ?? null)
  ? $assetBase
  : ($base !== '' ? $base . '/public/assets' : '/public/assets');
$logoFile = $asset . '/images/logo_epi.svg';

$zonesList = is_array($zonesList ?? null) ? $zonesList : [];
$userId = (int)($_SESSION['user_id'] ?? 0);
$userPrenom = (string)($_SESSION['user_prenom'] ?? 'Étudiant');
$userNom = (string)($_SESSION['user_nom'] ?? '');
$userRole = strtolower((string)($_SESSION['user_role'] ?? 'etudiant'));
$userFiliere = (string)($_SESSION['filiere'] ?? 'Informatique');
$currentUserAvatar = !empty($_SESSION['user_avatar'])
  ? url('public/' . ltrim((string)$_SESSION['user_avatar'], '/'))
  : '';
$csrfToken = (string)($_SESSION['social_csrf'] ?? ($_SESSION['csrf_token'] ?? ''));

$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : '';
$flashError = is_string($flashError ?? null) ? $flashError : '';

// Compteurs pour les onglets
$totalZones = count($zonesList);
$myZonesCount = 0;
$createdByMeCount = 0;
$promoOfficialCount = 0;
$archivedCount = 0;

foreach ($zonesList as $z) {
  if (!empty($z['is_member'])) $myZonesCount++;
  if ((int)($z['createur_id'] ?? 0) === $userId) $createdByMeCount++;
  if (($z['type_zone'] ?? '') === 'filiere' || !empty($z['est_generale'])) $promoOfficialCount++;
  if (empty($z['est_active'])) $archivedCount++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <meta content="web_dashboard" name="shell-type"/>
  <title>Zones & Espaces d'Étude · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($asset) ?>/images/logo_epi.svg"/>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/community-shell.css?v=<?= (int)filemtime(ROOT_PATH . '/public/assets/css/desktop/community-shell.css') ?>"/>
  <style>
    @layer base {
      html, body { margin:0; padding:0; }
      body { overscroll-behavior:none; }
      main > :first-child { margin-top:0 !important; }
      main > :last-child { margin-bottom:0 !important; }
    }
    ::-webkit-scrollbar { display:none; }
    .zone-card { transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1); }
    .zone-card:hover { transform: translateY(-2px); }
  </style>
  <script src="https://cdn.tailwindcss.com"></script>
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            "background": "#f9f9ff",
            "on-tertiary-container": "#fffbff",
            "surface-container-lowest": "#ffffff",
            "surface-tint": "#006a61",
            "secondary-container": "#fea619",
            "secondary-fixed-dim": "#ffb95f",
            "surface-dim": "#cfdaf2",
            "surface-container-highest": "#d8e3fb",
            "on-tertiary-fixed": "#370e00",
            "tertiary-container": "#b05e3d",
            "surface-bright": "#f9f9ff",
            "surface": "#f9f9ff",
            "on-secondary": "#ffffff",
            "secondary": "#855300",
            "inverse-surface": "#263143",
            "tertiary-fixed": "#ffdbce",
            "primary-container": "#008378",
            "surface-variant": "#d8e3fb",
            "tertiary": "#924628",
            "surface-container-low": "#f0f3ff",
            "tertiary-fixed-dim": "#ffb59a",
            "on-tertiary": "#ffffff",
            "on-secondary-fixed-variant": "#653e00",
            "on-background": "#111c2d",
            "surface-container": "#e7eeff",
            "error-container": "#ffdad6",
            "primary-fixed-dim": "#6bd8cb",
            "on-primary-fixed": "#00201d",
            "on-error-container": "#93000a",
            "on-secondary-fixed": "#2a1700",
            "inverse-primary": "#6bd8cb",
            "primary-fixed": "#89f5e7",
            "on-surface": "#111c2d",
            "inverse-on-surface": "#ecf1ff",
            "outline-variant": "#bcc9c6",
            "error": "#ba1a1a",
            "on-tertiary-fixed-variant": "#773215",
            "on-primary-container": "#f4fffc",
            "on-primary": "#ffffff",
            "secondary-fixed": "#ffddb8",
            "on-surface-variant": "#3d4947",
            "outline": "#6d7a77",
            "on-primary-fixed-variant": "#005049",
            "primary": "#00685f",
            "on-error": "#ffffff",
            "on-secondary-container": "#684000",
            "surface-container-high": "#dee8ff"
          },
          borderRadius: {
            "DEFAULT": "0.25rem",
            "lg": "0.5rem",
            "xl": "0.75rem",
            "2xl": "1rem",
            "3xl": "1.5rem",
            "full": "9999px"
          },
          spacing: {
            "gutter": "1.5rem",
            "space-xs": "0.25rem",
            "space-sm": "0.5rem",
            "space-md": "1rem",
            "space-lg": "1.5rem",
            "space-xl": "2rem",
            "margin": "2rem"
          },
          fontFamily: {
            "body-md": ["Inter", "sans-serif"],
            "headline-md": ["Plus Jakarta Sans", "sans-serif"],
            "label-sm": ["Inter", "sans-serif"],
            "display": ["Plus Jakarta Sans", "sans-serif"],
            "headline-sm": ["Plus Jakarta Sans", "sans-serif"],
            "body-lg": ["Inter", "sans-serif"],
            "body-sm": ["Inter", "sans-serif"],
            "headline-lg": ["Plus Jakarta Sans", "sans-serif"],
            "label-lg": ["Inter", "sans-serif"],
            "label-md": ["Inter", "sans-serif"]
          }
        }
      }
    };
  </script>
</head>
<body class="bg-surface font-body-md text-on-surface antialiased min-h-screen">

  <!-- ==============================================================
   * BARRE SUPÉRIEURE DESKTOP (STICKY TOPBAR H-16)
   * ============================================================== -->
  <header class="fixed top-0 left-0 right-0 h-16 bg-surface-container-lowest/95 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 px-gutter border-b border-surface-container/60">
    <div class="h-16 w-full flex items-center justify-between gap-space-lg">
      <div class="flex items-center gap-space-md w-64 shrink-0">
        <a href="<?= url('salon') ?>" class="flex items-center gap-2 group">
          <img alt="EPI Logo" class="h-8 w-auto object-contain" src="<?= htmlspecialchars($logoFile) ?>" onerror="this.onerror=null; this.src='<?= htmlspecialchars($asset) ?>/images/logo.jpeg';"/>
          <span class="font-headline-sm text-headline-sm text-primary group-hover:text-primary-container font-extrabold tracking-tight">EPI <span class="text-secondary-container">Tchach</span></span>
        </a>
        <span class="px-space-xs py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-semibold">Zones</span>
      </div>

      <div class="flex-1 max-w-2xl mx-auto flex items-center gap-space-sm">
        <div class="relative w-full flex items-center bg-surface-container-low rounded-xl px-space-md py-1.5 focus-within:bg-surface-container-lowest focus-within:shadow-[0_2px_8px_-2px_rgba(15,23,42,0.08)] transition-all">
          <span class="material-symbols-outlined text-outline text-xl mr-space-sm">search</span>
          <input class="w-full bg-transparent text-on-surface placeholder:text-outline font-body-sm text-body-sm focus:outline-none" id="zone-search-input" placeholder="Rechercher des zones d'étude, filières, groupes de TD..." type="text"/>
          <div class="flex items-center gap-space-xs ml-space-sm shrink-0">
            <span class="px-space-xs py-0.5 rounded bg-surface-container-highest text-on-surface-variant font-label-sm text-label-sm font-medium">Zones Campus</span>
            <kbd class="hidden lg:inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-outline bg-surface-container rounded border border-outline-variant/30">Ctrl+K</kbd>
          </div>
        </div>
        <button type="button" class="flex items-center gap-space-xs px-space-md py-2 bg-primary text-on-primary rounded-xl font-label-md text-label-md hover:bg-primary-container shadow-sm transition-all shrink-0" data-open-create-zone-modal>
          <span class="material-symbols-outlined text-lg text-secondary-container">add_circle</span>
          <span>Créer une Zone</span>
        </button>
      </div>

      <div class="flex items-center gap-space-md justify-end shrink-0">
        <a href="<?= url('notifications') ?>" class="relative p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" title="Notifications">
          <span class="material-symbols-outlined text-xl">notifications</span>
        </a>
        <a href="<?= url('messages') ?>" class="relative p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" title="Messagerie">
          <span class="material-symbols-outlined text-xl">forum</span>
        </a>
        <div class="h-6 w-px bg-surface-container-highest mx-space-xs"></div>
        <a href="<?= url('profile') ?>" class="relative flex items-center gap-space-sm cursor-pointer group">
          <div class="relative">
            <?php if (!empty($currentUserAvatar)): ?>
              <img alt="Profile" class="w-8 h-8 rounded-full object-cover ring-1 ring-primary/20" src="<?= htmlspecialchars($currentUserAvatar) ?>"/>
            <?php else: ?>
              <div class="w-8 h-8 rounded-full bg-primary text-on-primary font-bold flex items-center justify-center text-xs">
                <?= htmlspecialchars(strtoupper(mb_substr($userPrenom, 0, 1))) ?>
              </div>
            <?php endif; ?>
            <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-primary rounded-full ring-2 ring-surface-container-lowest"></span>
          </div>
          <div class="hidden xl:flex flex-col text-left">
            <span class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors font-semibold">
              <?= htmlspecialchars($userPrenom . ' ' . mb_substr($userNom, 0, 1) . '.') ?>
            </span>
            <span class="font-label-sm text-[10px] text-primary flex items-center gap-1">
              <span class="w-1.5 h-1.5 rounded-full bg-primary inline-block"></span> En ligne
            </span>
          </div>
        </a>
      </div>
    </div>
  </header>

  <!-- ==============================================================
   * BARRE LATÉRALE GAUCHE UNIFIÉE (Composant Partagé)
   * ============================================================== -->
  <div class="zones-sidebar-fixed-wrapper" style="position:fixed; left:16px; top:76px; bottom:16px; z-index:30; width:275px;">
    <?php 
      $activeNav = 'zones';
      include ROOT_PATH . '/resources/views/desktop/partials/desktop-sidebar.php'; 
    ?>
  </div>

  <!-- ==============================================================
   * CONTENU PRINCIPAL ZONES (pl-[304px])
   * ============================================================== -->
  <div class="pl-[304px]">
    <main class="relative pt-20 bg-surface min-h-screen px-gutter pb-space-xl">
      <div class="flex flex-col w-full">

        <!-- Messages Flash -->
        <?php if (!empty($flashSuccess)): ?>
          <div class="mb-4 p-3.5 rounded-2xl bg-primary/10 border border-primary/20 text-primary font-semibold text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-lg">check_circle</span>
            <span><?= htmlspecialchars($flashSuccess) ?></span>
          </div>
        <?php endif; ?>
        <?php if (!empty($flashError)): ?>
          <div class="mb-4 p-3.5 rounded-2xl bg-error/10 border border-error/20 text-error font-semibold text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-lg">error</span>
            <span><?= htmlspecialchars($flashError) ?></span>
          </div>
        <?php endif; ?>

        <!-- En-tête Command & Action Bar -->
        <section class="mb-space-lg">
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md pb-space-md">
            <div class="flex flex-col gap-1">
              <div class="flex items-center gap-space-sm flex-wrap">
                <span class="px-space-sm py-1 rounded-full bg-primary/10 text-primary font-label-md text-label-md flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-primary"></span>
                  Espaces d'entraide universitaires
                </span>
                <span class="px-space-sm py-1 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm">
                  <?= $totalZones ?> zones accessibles
                </span>
                <span class="px-space-sm py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm flex items-center gap-1 font-semibold">
                  <span class="material-symbols-outlined text-sm">bolt</span> Campus Connecté
                </span>
              </div>
              <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight mt-1 font-bold text-3xl">
                Zones & Espaces d'Étude
              </h1>
              <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
                Accédez à vos groupes de travail, promotions facultaires, salons d'annales et cercles de révision collaborative vérifiés par le campus.
              </p>
            </div>

            <!-- Boutons d'action -->
            <div class="flex items-center gap-space-sm shrink-0">
              <button type="button" class="flex items-center gap-space-xs px-space-lg py-2.5 bg-primary text-on-primary rounded-xl font-label-md text-label-md shadow-sm hover:bg-primary-container transition-all" data-open-create-zone-modal>
                <span class="material-symbols-outlined text-lg">add_circle</span>
                <span>Créer une Zone</span>
              </button>
            </div>
          </div>

          <!-- Onglets de Filtrage Rapide -->
          <div class="flex items-center justify-between gap-space-sm overflow-x-auto pb-1">
            <div class="flex items-center gap-2" id="zone-filter-tabs">
              <button type="button" class="zone-tab-btn px-space-md py-2 rounded-xl bg-primary text-on-primary font-label-md text-label-md shadow-sm transition-all flex items-center gap-2 is-active" data-filter="all">
                <span>Toutes les zones</span>
                <span class="px-1.5 py-0.5 rounded-full bg-surface-container-lowest/20 text-on-primary font-label-sm text-[11px]"><?= $totalZones ?></span>
              </button>
              <button type="button" class="zone-tab-btn px-space-md py-2 rounded-xl bg-surface-container-lowest text-on-surface-variant hover:text-on-surface hover:bg-surface-container font-label-md text-label-md transition-all flex items-center gap-2 shadow-sm" data-filter="member">
                <span class="material-symbols-outlined text-sm text-secondary-container" style="font-variation-settings: 'FILL' 1;">star</span>
                <span>Mes zones</span>
                <span class="px-1.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-[11px]"><?= $myZonesCount ?></span>
              </button>
              <button type="button" class="zone-tab-btn px-space-md py-2 rounded-xl bg-surface-container-lowest text-on-surface-variant hover:text-on-surface hover:bg-surface-container font-label-md text-label-md transition-all flex items-center gap-2 shadow-sm" data-filter="mine">
                <span>Créées par moi</span>
                <span class="px-1.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-[11px]"><?= $createdByMeCount ?></span>
              </button>
              <button type="button" class="zone-tab-btn px-space-md py-2 rounded-xl bg-surface-container-lowest text-on-surface-variant hover:text-on-surface hover:bg-surface-container font-label-md text-label-md transition-all flex items-center gap-2 shadow-sm" data-filter="official">
                <span class="material-symbols-outlined text-sm text-primary">verified</span>
                <span>Officielles Promo</span>
                <span class="px-1.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-[11px]"><?= $promoOfficialCount ?></span>
              </button>
            </div>

            <!-- Tri & Vue -->
            <div class="flex items-center gap-space-sm shrink-0">
              <div class="flex items-center bg-surface-container-lowest rounded-xl p-1 shadow-sm border border-surface-container">
                <button class="p-1.5 rounded-lg bg-surface-container-high text-primary flex items-center justify-center" id="view-grid-btn" title="Vue Grille">
                  <span class="material-symbols-outlined text-lg">grid_view</span>
                </button>
                <button class="p-1.5 rounded-lg text-outline hover:text-on-surface flex items-center justify-center" id="view-list-btn" title="Vue Synthétique">
                  <span class="material-symbols-outlined text-lg">table_rows</span>
                </button>
              </div>
            </div>
          </div>
        </section>

        <!-- Grille 12 Colonnes Workspace -->
        <div class="grid grid-cols-12 gap-space-lg items-start">
          
          <!-- 8 Colonnes Gauche : Flux des Cartes de Zones -->
          <div class="col-span-12 xl:col-span-8 flex flex-col gap-space-md" id="zones-container">
            <?php if (empty($zonesList)): ?>
              <div class="bg-surface-container-lowest rounded-2xl p-12 text-center border border-surface-container">
                <span class="material-symbols-outlined text-5xl text-outline mb-2">hub</span>
                <h3 class="font-headline-sm font-bold text-lg text-on-surface">Aucune zone disponible</h3>
                <p class="text-sm text-outline mt-1 mb-4">Créez le premier espace de travail pour votre classe ou promo !</p>
                <button type="button" class="px-space-md py-2 bg-primary text-on-primary rounded-xl text-xs font-semibold shadow-xs" data-open-create-zone-modal>
                  + Créer un espace
                </button>
              </div>
            <?php else: ?>
              <?php foreach ($zonesList as $zone): 
                $zId = (int)$zone['id'];
                $zNom = (string)$zone['nom'];
                $zDesc = !empty($zone['description']) ? (string)$zone['description'] : 'Espace d’échange, cours magistraux, fiches de TD et entraide.';
                $zType = (string)$zone['type_zone'];
                $zVis = (string)$zone['visibilite'];
                $isMember = !empty($zone['is_member']);
                $isCreator = (int)($zone['createur_id'] ?? 0) === $userId;
                $isOfficial = !empty($zone['est_generale']) || $zType === 'filiere';
                $memCount = (int)($zone['membres_count'] ?? 1);
                $categories = $zone['categories'] ?? [];
              ?>
                <?php 
                  $cardBorderClass = $isOfficial 
                    ? 'border-2 border-primary/40 bg-gradient-to-br from-primary/[0.03] to-transparent' 
                    : ($zVis === 'prive' 
                      ? 'border-2 border-amber-500/35 bg-gradient-to-br from-amber-500/[0.04] to-transparent' 
                      : 'border-2 border-emerald-500/30 bg-gradient-to-br from-emerald-500/[0.03] to-transparent');
                ?>
                <article class="zone-card bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm <?= $cardBorderClass ?> hover:shadow-lg transition-all relative overflow-hidden group"
                         data-type="<?= $isOfficial ? 'official' : ($zVis === 'prive' ? 'private' : 'public') ?>"
                         data-is-member="<?= $isMember ? '1' : '0' ?>"
                         data-is-creator="<?= $isCreator ? '1' : '0' ?>"
                         data-name="<?= htmlspecialchars(strtolower($zNom)) ?>">
                  
                  <div class="flex items-start justify-between gap-space-md mb-space-sm">
                    <div class="flex items-start gap-space-md">
                      <div class="w-14 h-14 rounded-2xl <?= $isOfficial ? 'bg-gradient-to-br from-primary to-primary-container' : ($zVis === 'prive' ? 'bg-gradient-to-br from-amber-500 to-amber-600' : 'bg-gradient-to-br from-emerald-500 to-teal-600') ?> text-white flex items-center justify-center font-headline-md text-headline-md shadow-sm shrink-0">
                        <span class="material-symbols-outlined text-2xl"><?= $isOfficial ? 'terminal' : ($zVis === 'prive' ? 'lock' : 'public') ?></span>
                      </div>
                      <div class="flex flex-col">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                          <?php if ($isOfficial): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-[11px] font-semibold flex items-center gap-1 border border-primary/20">
                              <span class="material-symbols-outlined text-xs">verified</span>
                              Zone Officielle 🎓 • <?= ucfirst($zVis) ?>
                            </span>
                          <?php elseif ($zVis === 'prive'): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-500/10 text-amber-700 dark:text-amber-400 font-label-sm text-[11px] font-semibold flex items-center gap-1 border border-amber-500/30">
                              <span class="material-symbols-outlined text-xs">lock</span>
                              Zone Privée 🔒 • Sur invitation
                            </span>
                          <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-label-sm text-[11px] font-semibold flex items-center gap-1 border border-emerald-500/30">
                              <span class="material-symbols-outlined text-xs">public</span>
                              Zone Publique 🌍 • Accès libre
                            </span>
                          <?php endif; ?>

                          <?php if ($isCreator): ?>
                            <span class="px-2 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-[10px] font-bold">
                              Créée par vous
                            </span>
                          <?php endif; ?>
                        </div>

                        <h2 class="font-headline-sm text-headline-sm text-on-surface group-hover:text-primary transition-colors flex items-center gap-2 font-bold text-lg">
                          <a href="<?= url('salon?zone=' . $zId) ?>"><?= htmlspecialchars($zNom) ?></a>
                        </h2>
                        <p class="font-body-md text-body-md text-on-surface-variant mt-1 text-sm leading-relaxed">
                          <?= htmlspecialchars($zDesc) ?>
                        </p>
                      </div>
                    </div>
                  </div>

                  <!-- Salons internes & Catégories -->
                  <div class="bg-surface-container-low rounded-xl p-space-md my-space-md flex flex-col md:flex-row md:items-center justify-between gap-space-md">
                    <div class="flex items-center gap-2 flex-wrap">
                      <span class="font-label-sm text-label-sm text-outline font-semibold">Salons actifs :</span>
                      <?php if (!empty($categories)): ?>
                        <?php foreach (array_slice($categories, 0, 4) as $cat): ?>
                          <span class="px-2.5 py-1 rounded-lg bg-surface-container-lowest text-on-surface font-label-sm text-label-sm shadow-xs border border-outline-variant/10">
                            #<?= htmlspecialchars($cat['nom']) ?>
                          </span>
                        <?php endforeach; ?>
                        <?php if (count($categories) > 4): ?>
                          <span class="px-2 py-0.5 rounded-lg bg-primary/10 text-primary font-label-sm text-xs font-semibold">
                            +<?= count($categories) - 4 ?> autres
                          </span>
                        <?php endif; ?>
                      <?php else: ?>
                        <span class="px-2.5 py-1 rounded-lg bg-surface-container-lowest text-on-surface font-label-sm text-label-sm shadow-xs border border-outline-variant/10">
                          #général
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Métriques & Boutons d'Action -->
                  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-md pt-space-xs">
                    <div class="flex items-center gap-space-lg flex-wrap text-on-surface-variant font-label-md text-sm">
                      <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-primary">groups</span>
                        <span class="font-semibold text-on-surface"><?= $memCount ?></span> membres
                      </div>
                      <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-secondary">forum</span>
                        <span class="font-semibold text-on-surface"><?= count($categories) ?: 1 ?></span> salons
                      </div>
                    </div>

                    <div class="flex items-center gap-2 self-end sm:self-center flex-wrap">
                      <!-- Bouton Détails -->
                      <button type="button" class="btn-zone-details px-3.5 py-2 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-xs font-semibold transition-all flex items-center gap-1.5 border border-outline-variant/30 shadow-xs"
                              data-zone-id="<?= $zId ?>"
                              data-zone-name="<?= htmlspecialchars($zNom, ENT_QUOTES, 'UTF-8') ?>"
                              data-zone-desc="<?= htmlspecialchars($zDesc, ENT_QUOTES, 'UTF-8') ?>"
                              data-zone-type="<?= htmlspecialchars($zType, ENT_QUOTES, 'UTF-8') ?>"
                              data-zone-vis="<?= htmlspecialchars($zVis, ENT_QUOTES, 'UTF-8') ?>"
                              data-zone-official="<?= $isOfficial ? '1' : '0' ?>"
                              data-zone-members="<?= $memCount ?>"
                              data-zone-posts="<?= (int)($zone['publications_count'] ?? 0) ?>"
                              data-zone-created="<?= !empty($zone['date_creation']) ? date('d/m/Y à H:i', strtotime($zone['date_creation'])) : 'Inconnue' ?>"
                              data-zone-creator="<?= htmlspecialchars(trim(($zone['createur_prenom'] ?? '') . ' ' . ($zone['createur_nom'] ?? ''))) ?: 'Administration' ?>"
                              data-zone-categories='<?= htmlspecialchars(json_encode($categories), ENT_QUOTES, 'UTF-8') ?>'
                              data-zone-url="<?= url('salon?zone=' . $zId) ?>"
                              data-zone-is-member="<?= $isMember ? '1' : '0' ?>">
                        <span class="material-symbols-outlined text-base text-primary">info</span>
                        <span>Détails</span>
                      </button>

                      <?php if ($isMember): ?>
                        <a href="<?= url('salon?zone=' . $zId) ?>" class="px-space-md py-2 rounded-xl bg-primary text-on-primary font-label-md text-label-md hover:bg-primary-container transition-all flex items-center gap-1.5 shadow-sm font-semibold">
                          <span>Accéder à la zone</span>
                          <span class="material-symbols-outlined text-base">arrow_forward</span>
                        </a>
                      <?php elseif ($zVis === 'public'): ?>
                        <form method="post" action="<?= url('zone/join') ?>" style="display:inline;">
                          <input type="hidden" name="zone_id" value="<?= $zId ?>"/>
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>"/>
                          <button type="submit" class="px-space-md py-2 rounded-xl bg-primary text-on-primary font-label-md text-label-md hover:bg-primary-container transition-all flex items-center gap-1.5 shadow-sm font-semibold">
                            <span>Rejoindre la zone</span>
                            <span class="material-symbols-outlined text-base">login</span>
                          </button>
                        </form>
                      <?php else: ?>
                        <form method="post" action="<?= url('zone/join') ?>" style="display:inline;">
                          <input type="hidden" name="zone_id" value="<?= $zId ?>"/>
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$zoneCsrfToken, ENT_QUOTES, 'UTF-8') ?>"/>
                          <button type="submit" class="px-space-md py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-label-md transition-all flex items-center gap-1.5 shadow-xs font-semibold">
                            <span class="material-symbols-outlined text-base">lock_open</span>
                            <span>Demander l’accès</span>
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <!-- 4 Colonnes Droite : Widgets & Raccourcis -->
          <div class="col-span-12 xl:col-span-4 flex flex-col gap-space-lg">
            
            <!-- Widget : Accès Rapide (1-clic) -->
            <section class="bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm border border-surface-container/60">
              <div class="flex items-center justify-between mb-space-md">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-primary text-xl">bolt</span>
                  <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold text-base">Accès Rapide</h3>
                </div>
                <span class="font-label-sm text-[11px] text-outline font-semibold">1-clic</span>
              </div>
              <div class="flex flex-col gap-2.5">
                <?php foreach (array_slice($zonesList, 0, 4) as $qz): ?>
                  <a class="flex items-center justify-between p-2.5 rounded-xl bg-surface-container-low hover:bg-surface-container-high transition-colors group" href="<?= url('salon?zone=' . (int)$qz['id']) ?>">
                    <div class="flex items-center gap-3">
                      <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                        <?= htmlspecialchars(strtoupper(mb_substr($qz['nom'], 0, 2))) ?>
                      </div>
                      <div class="flex flex-col">
                        <span class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors font-semibold text-xs truncate max-w-[170px]"><?= htmlspecialchars($qz['nom']) ?></span>
                        <span class="font-body-sm text-[11px] text-on-surface-variant"><?= (int)($qz['membres_count'] ?? 1) ?> membre<?= (int)($qz['membres_count'] ?? 1) > 1 ? 's' : '' ?></span>
                      </div>
                    </div>
                    <span class="material-symbols-outlined text-outline group-hover:text-primary transition-colors text-lg">chevron_right</span>
                  </a>
                <?php endforeach; ?>
              </div>
            </section>

            <!-- Bannière : Créer un espace pour son binôme -->
            <section class="bg-gradient-to-br from-primary to-primary-container rounded-2xl p-space-lg text-on-primary shadow-sm relative overflow-hidden">
              <div class="absolute -right-8 -bottom-8 w-36 h-36 rounded-full bg-white/10 blur-xl pointer-events-none"></div>
              <div class="flex items-center gap-2 mb-2">
                <span class="px-2 py-0.5 rounded-full bg-white/20 text-on-primary font-label-sm text-[10px] font-bold uppercase tracking-wider">
                  Collaboration TD & TP
                </span>
              </div>
              <h4 class="font-headline-sm text-headline-sm text-on-primary mb-2 font-bold text-base">
                Besoin d'un espace dédié pour votre binôme ?
              </h4>
              <p class="font-body-md text-sm text-on-primary/90 mb-space-md leading-relaxed">
                Créez une zone fermée en quelques clics avec salon de discussion, vocal et partage de fiches réservé à votre groupe.
              </p>
              <button type="button" class="w-full py-2.5 px-space-md bg-surface-container-lowest text-primary hover:bg-surface-container font-label-md text-label-md rounded-xl font-bold transition-all shadow-sm flex items-center justify-center gap-2" data-open-create-zone-modal>
                <span class="material-symbols-outlined text-lg">group_add</span>
                <span>Démarrer un espace</span>
              </button>
            </section>

            <!-- Activité Globale Campus (Sparkline) -->
            <section class="bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm border border-surface-container/60">
              <div class="flex items-center justify-between mb-space-sm">
                <h4 class="font-headline-sm font-bold text-sm text-on-surface">Activité globale Campus</h4>
                <span class="font-label-sm text-xs text-primary font-bold">+24% ce mois</span>
              </div>
              <p class="font-body-sm text-xs text-on-surface-variant mb-space-md">
                Volume de messages et partages par jour de cours.
              </p>
              <div class="h-16 w-full flex items-end justify-between gap-1.5 pt-2">
                <div class="w-full bg-surface-container rounded-t h-[40%]" title="Lun"></div>
                <div class="w-full bg-surface-container rounded-t h-[65%]" title="Mar"></div>
                <div class="w-full bg-surface-container rounded-t h-[85%]" title="Mer"></div>
                <div class="w-full bg-primary/40 rounded-t h-[70%]" title="Jeu"></div>
                <div class="w-full bg-primary rounded-t h-[95%]" title="Ven"></div>
                <div class="w-full bg-surface-container rounded-t h-[30%]" title="Sam"></div>
                <div class="w-full bg-surface-container rounded-t h-[50%]" title="Dim"></div>
              </div>
              <div class="flex justify-between text-outline font-label-sm text-[10px] mt-2">
                <span>L</span><span>M</span><span>M</span><span>J</span><span class="text-primary font-bold">V</span><span>S</span><span>D</span>
              </div>
            </section>
          </div>

        </div>
      </div>
    </main>
  </div>

  <!-- Modal Création de Zone -->
  <?php include ROOT_PATH . '/resources/views/desktop/partials/create-zone-modal.php'; ?>

  <!-- Modal Détails d'une Zone -->
  <dialog id="zoneDetailsModal" class="p-0 rounded-2xl backdrop:bg-slate-900/60 bg-surface-container-lowest border border-outline-variant/20 shadow-2xl max-w-lg w-full m-auto overflow-hidden">
    <div class="p-space-lg flex items-start justify-between border-b border-surface-container">
      <div class="flex items-center gap-3">
        <div id="modalZoneIconBox" class="w-12 h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0">
          <span class="material-symbols-outlined text-2xl" id="modalZoneIcon">hub</span>
        </div>
        <div>
          <div class="flex items-center gap-2 mb-0.5">
            <span id="modalZoneBadge" class="px-2 py-0.5 rounded-full text-[11px] font-semibold flex items-center gap-1 bg-surface-container text-on-surface-variant">Publique</span>
            <span id="modalZoneOfficialBadge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary/10 text-primary hidden">Zone Officielle</span>
          </div>
          <h3 id="modalZoneTitle" class="font-headline-sm font-bold text-lg text-on-surface">Nom de la Zone</h3>
        </div>
      </div>
      <button type="button" class="p-1.5 rounded-xl hover:bg-surface-container text-outline hover:text-on-surface transition-all" onclick="document.getElementById('zoneDetailsModal').close()">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>

    <div class="p-space-lg flex flex-col gap-space-md max-h-[70vh] overflow-y-auto">
      <div>
        <h4 class="text-xs font-bold text-outline uppercase tracking-wider mb-1">Description</h4>
        <p id="modalZoneDesc" class="text-sm text-on-surface leading-relaxed bg-surface-container-low p-3 rounded-xl border border-outline-variant/15">
          Description de la zone...
        </p>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div class="bg-surface-container-low p-3 rounded-xl border border-outline-variant/15 flex flex-col">
          <span class="text-[11px] text-outline font-medium flex items-center gap-1">
            <span class="material-symbols-outlined text-sm text-primary">person</span> Créateur
          </span>
          <strong id="modalZoneCreator" class="text-xs text-on-surface font-semibold mt-1">Administration</strong>
        </div>
        <div class="bg-surface-container-low p-3 rounded-xl border border-outline-variant/15 flex flex-col">
          <span class="text-[11px] text-outline font-medium flex items-center gap-1">
            <span class="material-symbols-outlined text-sm text-primary">calendar_month</span> Date de création
          </span>
          <strong id="modalZoneCreated" class="text-xs text-on-surface font-semibold mt-1">01/01/2026</strong>
        </div>
        <div class="bg-surface-container-low p-3 rounded-xl border border-outline-variant/15 flex flex-col">
          <span class="text-[11px] text-outline font-medium flex items-center gap-1">
            <span class="material-symbols-outlined text-sm text-primary">group</span> Membres actifs
          </span>
          <strong id="modalZoneMembers" class="text-xs text-on-surface font-semibold mt-1">1 membre</strong>
        </div>
        <div class="bg-surface-container-low p-3 rounded-xl border border-outline-variant/15 flex flex-col">
          <span class="text-[11px] text-outline font-medium flex items-center gap-1">
            <span class="material-symbols-outlined text-sm text-secondary">forum</span> Publications
          </span>
          <strong id="modalZonePosts" class="text-xs text-on-surface font-semibold mt-1">0 publication</strong>
        </div>
      </div>

      <div>
        <h4 class="text-xs font-bold text-outline uppercase tracking-wider mb-2 flex items-center justify-between">
          <span>Salons & Espaces de discussion</span>
          <span id="modalZoneSalonsCount" class="text-[10px] text-primary font-bold">1 salon</span>
        </h4>
        <div id="modalZoneCategoriesList" class="flex flex-col gap-2">
          <!-- Salons injectés dynamiquement -->
        </div>
      </div>
    </div>

    <div class="p-space-md bg-surface-container-low border-t border-surface-container flex items-center justify-between gap-3">
      <button type="button" class="px-4 py-2 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface text-xs font-semibold transition-all" onclick="document.getElementById('zoneDetailsModal').close()">
        Fermer
      </button>
      <div id="modalZoneActionContainer">
        <!-- Bouton Accéder / Rejoindre -->
      </div>
    </div>
  </dialog>

  <!-- Scripts Filtres & Recherche -->
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const searchInput = document.getElementById('zone-search-input');
      const tabs = document.querySelectorAll('#zone-filter-tabs button');
      const cards = document.querySelectorAll('.zone-card');

      let currentFilter = 'all';

      function filterCards() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';

        cards.forEach(card => {
          const name = card.dataset.name || '';
          const isMember = card.dataset.isMember === '1';
          const isCreator = card.dataset.isCreator === '1';
          const isOfficial = card.dataset.type === 'official';

          let matchesTab = true;
          if (currentFilter === 'member') matchesTab = isMember;
          else if (currentFilter === 'mine') matchesTab = isCreator;
          else if (currentFilter === 'official') matchesTab = isOfficial;

          const matchesSearch = !query || name.includes(query);

          if (matchesTab && matchesSearch) {
            card.classList.remove('hidden');
          } else {
            card.classList.add('hidden');
          }
        });
      }

      tabs.forEach(tab => {
        tab.addEventListener('click', () => {
          tabs.forEach(t => {
            t.className = 'zone-tab-btn px-space-md py-2 rounded-xl bg-surface-container-lowest text-on-surface-variant hover:text-on-surface hover:bg-surface-container font-label-md text-label-md transition-all flex items-center gap-2 shadow-sm';
          });
          tab.className = 'zone-tab-btn px-space-md py-2 rounded-xl bg-primary text-on-primary font-label-md text-label-md shadow-sm transition-all flex items-center gap-2 is-active';
          currentFilter = tab.dataset.filter || 'all';
          filterCards();
        });
      });

      if (searchInput) {
        searchInput.addEventListener('input', filterCards);
      }

      // Gestion de la modale Détails Zone
      const detailsModal = document.getElementById('zoneDetailsModal');
      document.querySelectorAll('.btn-zone-details').forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const d = btn.dataset;
          const zoneId = d.zoneId;
          const zoneName = d.zoneName || 'Zone';
          const zoneDesc = d.zoneDesc || 'Aucune description fournie.';
          const zoneVis = d.zoneVis || 'public';
          const isOfficial = d.zoneOfficial === '1';
          const members = d.zoneMembers || '1';
          const posts = d.zonePosts || '0';
          const created = d.zoneCreated || 'Inconnue';
          const creator = d.zoneCreator || 'Administration';
          const isMember = d.zoneIsMember === '1';
          const zoneUrl = d.zoneUrl || '#';

          let categories = [];
          try {
            categories = JSON.parse(d.zoneCategories || '[]');
          } catch(err) {
            categories = [];
          }

          // Populate modal elements
          document.getElementById('modalZoneTitle').textContent = zoneName;
          document.getElementById('modalZoneDesc').textContent = zoneDesc;
          document.getElementById('modalZoneCreator').textContent = creator;
          document.getElementById('modalZoneCreated').textContent = created;
          document.getElementById('modalZoneMembers').textContent = `${members} membre${parseInt(members, 10) > 1 ? 's' : ''}`;
          document.getElementById('modalZonePosts').textContent = `${posts} publication${parseInt(posts, 10) > 1 ? 's' : ''}`;

          const iconEl = document.getElementById('modalZoneIcon');
          const badgeEl = document.getElementById('modalZoneBadge');
          const officialBadge = document.getElementById('modalZoneOfficialBadge');

          if (isOfficial) {
            iconEl.textContent = 'terminal';
            badgeEl.textContent = `Officielle • ${zoneVis === 'prive' ? 'Privée' : 'Publique'}`;
            badgeEl.className = 'px-2 py-0.5 rounded-full text-[11px] font-semibold flex items-center gap-1 bg-primary/10 text-primary border border-primary/20';
            officialBadge.classList.remove('hidden');
          } else if (zoneVis === 'prive') {
            iconEl.textContent = 'lock';
            badgeEl.textContent = 'Zone Privée 🔒 • Sur invitation';
            badgeEl.className = 'px-2 py-0.5 rounded-full text-[11px] font-semibold flex items-center gap-1 bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-500/30';
            officialBadge.classList.add('hidden');
          } else {
            iconEl.textContent = 'public';
            badgeEl.textContent = 'Zone Publique 🌍 • Accès libre';
            badgeEl.className = 'px-2 py-0.5 rounded-full text-[11px] font-semibold flex items-center gap-1 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30';
            officialBadge.classList.add('hidden');
          }

          // Salons
          const salonsList = document.getElementById('modalZoneCategoriesList');
          const salonsCount = document.getElementById('modalZoneSalonsCount');
          salonsCount.textContent = `${categories.length} salon${categories.length > 1 ? 's' : ''}`;
          salonsList.innerHTML = '';
          if (categories.length === 0) {
            salonsList.innerHTML = `
              <div class="p-2.5 rounded-xl bg-surface-container text-xs text-on-surface-variant flex items-center gap-2">
                <span class="material-symbols-outlined text-base">tag</span>
                <span>#général (Salon par défaut)</span>
              </div>
            `;
          } else {
            categories.forEach(cat => {
              const catDiv = document.createElement('div');
              catDiv.className = 'p-2.5 rounded-xl bg-surface-container-low hover:bg-surface-container text-xs text-on-surface flex items-center justify-between border border-outline-variant/15';
              catDiv.innerHTML = `
                <div class="flex items-center gap-2">
                  <span class="text-primary font-bold">#${cat.nom || 'salon'}</span>
                  ${cat.description ? `<span class="text-outline text-[11px] truncate max-w-xs">${cat.description}</span>` : ''}
                </div>
                <span class="text-[10px] bg-surface-container px-2 py-0.5 rounded-full text-outline font-semibold">
                  ${cat.publications_count || 0} post${(cat.publications_count || 0) > 1 ? 's' : ''}
                </span>
              `;
              salonsList.appendChild(catDiv);
            });
          }

          // Action button
          const actionContainer = document.getElementById('modalZoneActionContainer');
          actionContainer.innerHTML = '';
          if (isMember) {
            actionContainer.innerHTML = `
              <a href="${zoneUrl}" class="px-space-md py-2 rounded-xl bg-primary text-on-primary font-label-md text-xs hover:bg-primary-container transition-all flex items-center gap-1.5 shadow-sm font-semibold">
                <span>Accéder au salon</span>
                <span class="material-symbols-outlined text-base">arrow_forward</span>
              </a>
            `;
          } else if (zoneVis === 'public') {
            actionContainer.innerHTML = `
              <form method="post" action="${<?= json_encode(url('zone/join')) ?>}" style="display:inline;">
                <input type="hidden" name="zone_id" value="${zoneId}"/>
                <input type="hidden" name="csrf_token" value="${<?= json_encode((string)$zoneCsrfToken) ?>}"/>
                <button type="submit" class="px-space-md py-2 rounded-xl bg-primary text-on-primary font-label-md text-xs hover:bg-primary-container transition-all flex items-center gap-1.5 shadow-sm font-semibold">
                  <span>Rejoindre la zone</span>
                  <span class="material-symbols-outlined text-base">login</span>
                </button>
              </form>
            `;
          } else {
            actionContainer.innerHTML = `
              <form method="post" action="${<?= json_encode(url('zone/join')) ?>}" style="display:inline;">
                <input type="hidden" name="zone_id" value="${zoneId}"/>
                <input type="hidden" name="csrf_token" value="${<?= json_encode((string)$zoneCsrfToken) ?>}"/>
                <button type="submit" class="px-space-md py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-xs transition-all flex items-center gap-1.5 font-semibold">
                  <span class="material-symbols-outlined text-base">lock_open</span>
                  <span>Demander l’accès</span>
                </button>
              </form>
            `;
          }

          detailsModal.showModal();
        });
      });

      // Fermer modal en cliquant sur le backdrop
      if (detailsModal) {
        detailsModal.addEventListener('click', (e) => {
          const rect = detailsModal.getBoundingClientRect();
          const isInDialog = (rect.top <= e.clientY && e.clientY <= rect.top + rect.height &&
            rect.left <= e.clientX && e.clientX <= rect.left + rect.width);
          if (!isInDialog) {
            detailsModal.close();
          }
        });
      }

      // Vue Grille vs Liste
      const gridBtn = document.getElementById('view-grid-btn');
      const listBtn = document.getElementById('view-list-btn');
      const container = document.getElementById('zones-container');

      if (gridBtn && listBtn && container) {
        gridBtn.addEventListener('click', () => {
          gridBtn.className = 'p-1.5 rounded-lg bg-surface-container-high text-primary flex items-center justify-center';
          listBtn.className = 'p-1.5 rounded-lg text-outline hover:text-on-surface flex items-center justify-center';
        });
        listBtn.addEventListener('click', () => {
          listBtn.className = 'p-1.5 rounded-lg bg-surface-container-high text-primary flex items-center justify-center';
          gridBtn.className = 'p-1.5 rounded-lg text-outline hover:text-on-surface flex items-center justify-center';
        });
      }
    });
  </script>
</body>
</html>
