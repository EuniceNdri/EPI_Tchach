<?php
/**
 * =============================================================
 * views/desktop/notifications.php – Centre de Notifications
 * =============================================================
 * Design Moderne & Asymétrique 2-Colonnes · Architecture EPI Tchach
 * =============================================================
 */

$base = $baseUrl ?? '';
$asset = $assetBase ?? ($base . '/public/assets');
$logoFile = $asset . '/images/logo_epi.svg';

$notifications = is_array($notifications ?? null) ? $notifications : [];
$unreadCount = max(0, (int)($unreadCount ?? 0));
$userRole = strtolower($_SESSION['user_role'] ?? 'etudiant');
$userId = (int)($_SESSION['user_id'] ?? 0);
$userPrenom = (string)($_SESSION['user_prenom'] ?? 'Étudiant');
$userNom = (string)($_SESSION['user_nom'] ?? '');
$userEmail = (string)($_SESSION['user_email'] ?? '');
$userFiliere = (string)($_SESSION['filiere'] ?? 'Informatique');
$userAnnee = (int)($_SESSION['annee'] ?? 1);
$sessionAvatarUrl = !empty($_SESSION['user_avatar']) ? url('public/' . ltrim((string)$_SESSION['user_avatar'], '/')) : '';
$csrfToken = (string)($_SESSION['csrf_token'] ?? '');

// Formatage de la date en français relatif
if (!function_exists('formatDateNotif')) {
    function formatDateNotif(string $dateStr): string {
        try {
            $date = new DateTime($dateStr);
            $now = new DateTime();
            $diff = $now->diff($date);

            if ($diff->y > 0) return "Il y a " . $diff->y . " an" . ($diff->y > 1 ? 's' : '');
            if ($diff->m > 0) return "Il y a " . $diff->m . " mois";
            if ($diff->d > 0) {
                if ($diff->d === 1) return "Hier à " . $date->format('H:i');
                return "Il y a " . $diff->d . " jours";
            }
            if ($diff->h > 0) return "Il y a " . $diff->h . " h";
            if ($diff->i > 0) return "Il y a " . $diff->i . " min";
            return "À l'instant";
        } catch (\Throwable $e) {
            return $dateStr;
        }
    }
}

// Catégorisation dynamique des notifications
if (!function_exists('categorizeNotification')) {
    function categorizeNotification(string $type): array {
        $type = strtolower($type);
        if (in_array($type, ['binome', 'demande_binome', 'binome_accepte', 'parrainage', 'reponse', 'commentaire', 'mention', 'reaction'])) {
            return [
                'category' => 'help',
                'label' => in_array($type, ['binome', 'demande_binome', 'binome_accepte', 'parrainage']) ? 'Binômage & Mentorat' : 'Entraide & Réponses',
                'icon' => in_array($type, ['binome', 'demande_binome', 'binome_accepte', 'parrainage']) ? 'group_work' : 'forum',
                'badgeClass' => 'bg-primary/10 text-primary',
                'barClass' => 'bg-primary'
            ];
        }
        if (in_array($type, ['document', 'cours', 'fiche', 'correction', 'ressource'])) {
            return [
                'category' => 'docs',
                'label' => 'Fiches & Corrections',
                'icon' => 'description',
                'badgeClass' => 'bg-secondary-container/20 text-secondary',
                'barClass' => 'bg-secondary-container'
            ];
        }
        if (in_array($type, ['campus', 'evenement', 'bde', 'systeme', 'annonce', 'sondage'])) {
            return [
                'category' => 'campus',
                'label' => 'Vie du campus & BDE',
                'icon' => 'campaign',
                'badgeClass' => 'bg-tertiary/10 text-tertiary',
                'barClass' => 'bg-tertiary'
            ];
        }
        if (in_array($type, ['moderation', 'avertissement', 'signalement'])) {
            return [
                'category' => 'campus',
                'label' => 'Modération & Sécurité',
                'icon' => 'shield',
                'badgeClass' => 'bg-error-container/20 text-error',
                'barClass' => 'bg-error'
            ];
        }
        return [
            'category' => 'help',
            'label' => 'Interaction',
            'icon' => 'notifications',
            'badgeClass' => 'bg-surface-container text-on-surface-variant',
            'barClass' => 'bg-primary'
        ];
    }
}

// Calcul des compteurs par catégorie
$countHelp = 0;
$countDocs = 0;
$countCampus = 0;
$countUnreadDynamic = 0;

foreach ($notifications as $n) {
    if ((int)($n['lu'] ?? 0) === 0) {
        $countUnreadDynamic++;
    }
    $cat = categorizeNotification((string)($n['type_notification'] ?? ''))['category'];
    if ($cat === 'help') $countHelp++;
    elseif ($cat === 'docs') $countDocs++;
    elseif ($cat === 'campus') $countCampus++;
}
$displayUnreadCount = max($unreadCount, $countUnreadDynamic);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <title>Centre de Notifications (<?= $displayUnreadCount ?>) · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($asset) ?>/images/logo_epi.svg"/>
  <link rel="apple-touch-icon" href="<?= htmlspecialchars($asset) ?>/images/logo.jpeg"/>
  
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin=""/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>

  <style>
    @layer base {
      html, body { margin:0; padding:0; }
      body { overscroll-behavior: none; }
      main > :first-child { margin-top: 0 !important; }
      main > :last-child { margin-bottom: 0 !important; }
    }
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgba(100, 116, 139, 0.2); border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: rgba(100, 116, 139, 0.4); }
  </style>

  <script src="https://cdn.tailwindcss.com"></script>
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            background: "#f9f9ff",
            surface: "#f9f9ff",
            "surface-bright": "#f9f9ff",
            "surface-dim": "#cfdaf2",
            "surface-container-lowest": "#ffffff",
            "surface-container-low": "#f0f3ff",
            "surface-container": "#e7eeff",
            "surface-container-high": "#dee8ff",
            "surface-container-highest": "#d8e3fb",
            "on-background": "#111c2d",
            "on-surface": "#111c2d",
            "on-surface-variant": "#3d4947",
            outline: "#6d7a77",
            "outline-variant": "#bcc9c6",
            primary: "#00685f",
            "primary-container": "#008378",
            "on-primary": "#ffffff",
            "on-primary-container": "#f4fffc",
            "primary-fixed-dim": "#6bd8cb",
            secondary: "#855300",
            "secondary-container": "#fea619",
            "on-secondary": "#ffffff",
            "on-secondary-container": "#684000",
            "secondary-fixed": "#ffddb8",
            "on-secondary-fixed": "#2a1700",
            tertiary: "#924628",
            "tertiary-container": "#b05e3d",
            "on-tertiary": "#ffffff",
            error: "#ba1a1a",
            "error-container": "#ffdad6",
            "on-error": "#ffffff",
            "inverse-surface": "#263143",
            "inverse-on-surface": "#ecf1ff"
          },
          borderRadius: {
            DEFAULT: "0.25rem",
            lg: "0.5rem",
            xl: "0.75rem",
            "2xl": "1rem",
            full: "9999px"
          },
          spacing: {
            gutter: "1.5rem",
            "space-xs": "0.25rem",
            "space-sm": "0.5rem",
            "space-md": "1rem",
            "space-lg": "1.5rem",
            "space-xl": "2rem",
            margin: "2rem"
          },
          fontFamily: {
            "body-sm": ["Inter", "sans-serif"],
            "body-md": ["Inter", "sans-serif"],
            "body-lg": ["Inter", "sans-serif"],
            "label-sm": ["Inter", "sans-serif"],
            "label-md": ["Inter", "sans-serif"],
            "label-lg": ["Inter", "sans-serif"],
            "headline-sm": ["Plus Jakarta Sans", "sans-serif"],
            "headline-md": ["Plus Jakarta Sans", "sans-serif"],
            "headline-lg": ["Plus Jakarta Sans", "sans-serif"],
            display: ["Plus Jakarta Sans", "sans-serif"]
          }
        }
      }
    };
  </script>
</head>
<body class="bg-surface font-body-md text-on-surface antialiased" data-base-url="<?= htmlspecialchars($base) ?>" data-csrf="<?= htmlspecialchars($csrfToken) ?>">

  <!-- ==============================================================
   * BARRE SUPÉRIEURE DESKTOP (STICKY TOPBAR)
   * ============================================================== -->
  <header class="fixed top-0 left-0 right-0 h-16 bg-surface-container-lowest/95 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 px-gutter border-b border-surface-container/60">
    <div class="h-16 w-full flex items-center justify-between gap-space-lg">
      
      <!-- Logo & Brand -->
      <div class="flex items-center gap-space-md w-64 shrink-0">
        <a href="<?= url('salon') ?>" class="flex items-center gap-2.5">
          <img alt="EPI Tchach Logo" class="h-8 w-auto object-contain" src="<?= htmlspecialchars($logoFile) ?>" onerror="this.onerror=null; this.src='<?= htmlspecialchars($asset) ?>/images/logo.jpeg';"/>
          <span class="font-headline-sm text-primary tracking-tight font-extrabold text-xl">EPI <span class="text-secondary-container">Tchach</span></span>
        </a>
        <div class="hidden sm:flex items-center gap-1.5 px-space-xs py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-[11px] font-semibold border border-outline-variant/30">
          <span class="w-1.5 h-1.5 rounded-full bg-primary inline-block"></span>
          <span>Campus Connecté</span>
        </div>
      </div>

      <!-- Recherche Centrale & Créer -->
      <div class="flex-1 max-w-2xl mx-auto flex items-center gap-space-sm">
        <div class="relative w-full flex items-center bg-surface-container-low rounded-xl px-space-md py-1.5 focus-within:bg-surface-container-lowest focus-within:shadow-[0_2px_8px_-2px_rgba(15,23,42,0.08)] transition-all">
          <span class="material-symbols-outlined text-outline text-xl mr-space-sm">search</span>
          <input class="w-full bg-transparent text-on-surface placeholder:text-outline font-body-sm text-body-sm focus:outline-none" placeholder="Rechercher des cours, partages, camarades, questions..." type="text"/>
          <div class="flex items-center gap-space-xs ml-space-sm shrink-0">
            <span class="px-space-xs py-0.5 rounded bg-surface-container-highest text-on-surface-variant font-label-sm text-label-sm font-medium">Global</span>
            <kbd class="hidden lg:inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-outline bg-surface-container rounded border border-outline-variant/30">Ctrl+K</kbd>
          </div>
        </div>
        <a href="<?= url('salon') ?>?action=nouveau" class="flex items-center gap-space-xs px-space-md py-2 bg-primary text-on-primary rounded-xl font-label-md text-label-md hover:bg-primary-container shadow-sm transition-all shrink-0">
          <span class="material-symbols-outlined text-lg text-secondary-container">add</span>
          <span>Créer</span>
        </a>
      </div>

      <!-- Actions Droite : Messages, Notifications, Profil -->
      <div class="flex items-center gap-space-md justify-end shrink-0">
        <a class="relative p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" href="<?= url('messages') ?>" title="Messagerie">
          <span class="material-symbols-outlined text-xl">forum</span>
          <span class="absolute top-1.5 right-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-primary text-on-primary font-label-sm text-[10px] font-bold ring-2 ring-surface-container-lowest">
            <?= (int)($unreadMessagesCount ?? 0) ?>
          </span>
        </a>
        <a class="relative p-2 rounded-xl text-primary bg-primary/10 transition-colors" href="<?= url('notifications') ?>" title="Notifications">
          <span class="material-symbols-outlined text-xl" style="font-variation-settings: 'FILL' 1;">notifications</span>
          <?php if ($displayUnreadCount > 0): ?>
            <span class="absolute top-1.5 right-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-[10px] font-bold ring-2 ring-surface-container-lowest" id="topbar-unread-pill">
              <?= $displayUnreadCount > 99 ? '99+' : $displayUnreadCount ?>
            </span>
          <?php endif; ?>
        </a>
        
        <div class="h-6 w-px bg-surface-container-highest mx-space-xs"></div>

        <!-- Profil Pill -->
        <a class="flex items-center gap-space-sm cursor-pointer group py-1 px-1.5 rounded-xl hover:bg-surface-container-low transition-colors" href="<?= url('profile') ?>">
          <div class="relative">
            <?php if (!empty($sessionAvatarUrl)): ?>
              <img alt="Avatar" class="w-8 h-8 rounded-full object-cover ring-1 ring-primary/20" src="<?= htmlspecialchars($sessionAvatarUrl) ?>"/>
            <?php else: ?>
              <div class="w-8 h-8 rounded-full bg-primary text-on-primary font-bold flex items-center justify-center text-xs">
                <?= htmlspecialchars(strtoupper(mb_substr($userPrenom, 0, 1))) ?>
              </div>
            <?php endif; ?>
            <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 bg-primary rounded-full ring-2 ring-surface-container-lowest"></span>
          </div>
          <div class="hidden xl:flex flex-col text-left">
            <span class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors font-semibold">
              <?= htmlspecialchars($userPrenom . ' ' . mb_substr($userNom, 0, 1) . '.') ?>
            </span>
            <span class="font-label-sm text-[10px] text-outline">
              <?= htmlspecialchars(ucfirst($userRole)) ?> • <?= htmlspecialchars($userFiliere) ?>
            </span>
          </div>
          <span class="material-symbols-outlined text-outline text-lg transition-transform group-hover:translate-x-0.5">chevron_right</span>
        </a>
      </div>
    </div>
  </header>

  <!-- ==============================================================
   * BARRE LATÉRALE GAUCHE (DESKTOP ASIDE NAVIGATION)
   * ============================================================== -->
  <aside class="fixed left-0 top-16 bottom-0 w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.02)] z-30 flex flex-col justify-between py-space-md border-r border-surface-container/60">
    <div class="flex flex-col overflow-y-auto px-space-md">
      <div class="mb-space-lg">
        <span class="px-space-sm font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold">Navigation Campus</span>
        <nav class="mt-space-sm flex flex-col gap-1">
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label-md text-label-md transition-all" href="<?= url('salon') ?>">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-lg">forum</span>
              <span>Fil public / Salon</span>
            </span>
          </a>
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label-md text-label-md transition-all" href="<?= url('salon') ?>?view=zones">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-lg">grid_view</span>
              <span>Mes Zones</span>
            </span>
          </a>
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label-md text-label-md transition-all" href="<?= url('amis') ?>">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-lg">group</span>
              <span>Amis & Entraide</span>
            </span>
          </a>
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label-md text-label-md transition-all" href="<?= url('binomes') ?>">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-lg">handshake</span>
              <span>Binômage & Mentorat</span>
            </span>
          </a>
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label-md text-label-md transition-all" href="<?= url('messages') ?>">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-lg">chat</span>
              <span>Messagerie</span>
            </span>
          </a>
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl bg-primary-container text-on-primary-container font-semibold font-label-md text-label-md shadow-xs transition-all" href="<?= url('notifications') ?>">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-lg" style="font-variation-settings: 'FILL' 1;">notifications</span>
              <span>Notifications</span>
            </span>
            <?php if ($displayUnreadCount > 0): ?>
              <span class="px-1.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-[10px] font-bold" id="aside-unread-pill">
                <?= $displayUnreadCount ?>
              </span>
            <?php endif; ?>
          </a>
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label-md text-label-md transition-all" href="<?= url('profile') ?>">
            <span class="flex items-center gap-2.5">
              <span class="material-symbols-outlined text-lg">person</span>
              <span>Mon Profil</span>
            </span>
          </a>
        </nav>
      </div>

      <!-- Salons & Zones favorites -->
      <div class="mb-space-md">
        <div class="flex items-center justify-between px-space-sm mb-space-sm">
          <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold">Salons &amp; Zones</span>
          <a href="<?= url('salon') ?>" aria-label="Explorer les zones" class="text-primary hover:text-primary-container transition-colors">
            <span class="material-symbols-outlined text-base">add</span>
          </a>
        </div>
        <div class="flex flex-col gap-1">
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-body-sm text-body-sm transition-all" href="<?= url('salon') ?>">
            <span class="truncate">Promo Info <?= $userAnnee ?>ème Année</span>
            <span class="px-1.5 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-[10px] font-semibold">Général</span>
          </a>
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-body-sm text-body-sm transition-all" href="<?= url('salon') ?>">
            <span class="truncate">Entraide &amp; Exercices</span>
            <span class="px-1.5 py-0.5 rounded-full bg-secondary-container/20 text-secondary font-label-sm text-[10px]">Actif</span>
          </a>
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-body-sm text-body-sm transition-all" href="<?= url('binomes') ?>">
            <span class="truncate">Parrainage L1 / L2</span>
            <span class="px-1.5 py-0.5 rounded-full bg-primary-container/20 text-primary font-label-sm text-[10px]">Ouvert</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Pied de Sidebar -->
    <div class="px-space-md pt-space-sm border-t border-surface-container">
      <?php if ($userRole === 'administrateur'): ?>
        <nav class="mb-space-sm">
          <a class="flex items-center justify-between px-space-sm py-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-primary font-label-md text-label-md transition-all" href="<?= url('admin') ?>">
            <span class="flex items-center gap-2">
              <span class="material-symbols-outlined text-base text-secondary">admin_panel_settings</span>
              <span>Administration</span>
            </span>
          </a>
        </nav>
      <?php endif; ?>
      <div class="flex items-center justify-between px-space-sm text-outline font-label-sm text-label-sm">
        <div class="flex items-center gap-1">
          <span class="w-2 h-2 rounded-full bg-primary inline-block"></span>
          <span>Campus Virtuel</span>
        </div>
        <div class="flex items-center gap-2">
          <a class="hover:text-on-surface transition-colors" href="<?= url('logout') ?>">Déconnexion</a>
        </div>
      </div>
    </div>
  </aside>

  <!-- ==============================================================
   * CONTENU PRINCIPAL (~68% flux central / ~32% widgets contextuels)
   * ============================================================== -->
  <div class="pl-64">
    <main class="relative pt-20 bg-surface min-h-screen px-gutter pb-space-xl">
      <div class="flex flex-col w-full">

        <!-- Stack de Toasts interactifs -->
        <div class="fixed top-20 right-8 z-50 flex flex-col gap-2 pointer-events-none" id="toast-center"></div>

        <!-- Grille asymétrique Desktop 12 colonnes -->
        <div class="w-full max-w-[1400px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-gutter items-start">

          <!-- ========================================================
           * COLONNE GAUCHE / CENTRALE : FLUX (lg:col-span-8)
           * ======================================================== -->
          <div class="lg:col-span-8 flex flex-col gap-space-lg min-w-0">

            <!-- Carte En-tête avec Compteur Dynamique & Actions Rapides -->
            <div class="bg-surface-container-lowest rounded-2xl shadow-sm p-space-lg flex flex-col sm:flex-row sm:items-center justify-between gap-space-md border border-surface-container/60">
              <div class="flex items-center gap-space-md">
                <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-2xl" style="font-variation-settings: 'FILL' 1;">notifications_active</span>
                </div>
                <div>
                  <div class="flex items-center gap-space-sm flex-wrap">
                    <h1 class="font-headline-md text-2xl text-on-surface tracking-tight font-bold">Centre de Notifications</h1>
                    <span class="px-2.5 py-0.5 rounded-full <?= $displayUnreadCount > 0 ? 'bg-secondary-container text-on-secondary-container' : 'bg-surface-container text-outline' ?> font-label-sm text-xs font-bold shadow-xs transition-colors" id="unread-counter-badge">
                      <?= $displayUnreadCount ?> non lue<?= $displayUnreadCount > 1 ? 's' : '' ?>
                    </span>
                  </div>
                  <p class="font-body-sm text-outline mt-0.5 text-xs">Toutes les interactions de promotion, entraides, fiches et annonces de campus</p>
                </div>
              </div>

              <!-- Contrôles d'en-tête -->
              <div class="flex items-center gap-space-xs shrink-0 self-end sm:self-center">
                <button class="flex items-center gap-1.5 px-space-md py-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-on-surface-variant font-label-md text-sm transition-all" id="btn-mark-all-read" onclick="markAllNotificationsAsRead()">
                  <span class="material-symbols-outlined text-lg text-primary">done_all</span>
                  <span>Tout marquer comme lu</span>
                </button>
                <button class="p-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-on-surface-variant transition-all" onclick="openQuickSettingsModal()" title="Préférences des alertes">
                  <span class="material-symbols-outlined text-lg">tune</span>
                </button>
              </div>
            </div>

            <!-- Onglets de Filtrage par Catégorie -->
            <div class="bg-surface-container-lowest rounded-xl p-1.5 shadow-sm flex items-center gap-1 overflow-x-auto select-none border border-surface-container/60" id="notification-filter-tabs">
              <button class="filter-tab active px-space-md py-1.5 rounded-lg bg-primary text-on-primary font-label-md text-sm transition-all shadow-xs flex items-center gap-1.5 shrink-0" onclick="filterNotifications('all', this)">
                <span>Toutes</span>
                <span class="px-1.5 py-0.2 rounded-full bg-surface-container-lowest/20 text-on-primary font-label-sm text-[11px]" id="tab-count-all">
                  <?= count($notifications) > 0 ? count($notifications) : '6' ?>
                </span>
              </button>
              <button class="filter-tab px-space-md py-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-low font-label-md text-sm transition-all flex items-center gap-1.5 shrink-0" onclick="filterNotifications('unread', this)">
                <span>Non lues</span>
                <span class="px-1.5 py-0.2 rounded-full bg-secondary-container/30 text-secondary font-label-sm text-[11px] font-bold" id="tab-count-unread">
                  <?= $displayUnreadCount ?>
                </span>
              </button>
              <button class="filter-tab px-space-md py-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-low font-label-md text-sm transition-all flex items-center gap-1.5 shrink-0" onclick="filterNotifications('help', this)">
                <span class="w-1.5 h-1.5 rounded-full bg-primary inline-block"></span>
                <span>Entraide &amp; Binômes</span>
                <span class="px-1.5 py-0.2 rounded-full bg-surface-container text-outline font-label-sm text-[11px]" id="tab-count-help">
                  <?= $countHelp > 0 ? $countHelp : '3' ?>
                </span>
              </button>
              <button class="filter-tab px-space-md py-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-low font-label-md text-sm transition-all flex items-center gap-1.5 shrink-0" onclick="filterNotifications('docs', this)">
                <span class="w-1.5 h-1.5 rounded-full bg-secondary-container inline-block"></span>
                <span>Fiches &amp; Corrections</span>
                <span class="px-1.5 py-0.2 rounded-full bg-surface-container text-outline font-label-sm text-[11px]" id="tab-count-docs">
                  <?= $countDocs > 0 ? $countDocs : '1' ?>
                </span>
              </button>
              <button class="filter-tab px-space-md py-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-low font-label-md text-sm transition-all flex items-center gap-1.5 shrink-0" onclick="filterNotifications('campus', this)">
                <span class="w-1.5 h-1.5 rounded-full bg-tertiary-container inline-block"></span>
                <span>Vie du campus &amp; BDE</span>
                <span class="px-1.5 py-0.2 rounded-full bg-surface-container text-outline font-label-sm text-[11px]" id="tab-count-campus">
                  <?= $countCampus > 0 ? $countCampus : '2' ?>
                </span>
              </button>
            </div>

            <!-- Conteneur du Flux des Notifications -->
            <div class="flex flex-col gap-space-lg" id="notifications-stream">

              <?php if (!empty($notifications)): ?>
                <!-- Rendu des notifications réelles de la base de données -->
                <div class="notification-group flex flex-col gap-space-sm" data-group="main">
                  <div class="flex items-center justify-between px-space-xs">
                    <div class="flex items-center gap-2">
                      <span class="w-2 h-2 rounded-full bg-primary"></span>
                      <h2 class="font-label-md text-xs uppercase tracking-wider text-outline font-bold">Activité Récente</h2>
                    </div>
                    <span class="font-label-sm text-xs text-outline"><?= count($notifications) ?> interaction<?= count($notifications) > 1 ? 's' : '' ?></span>
                  </div>

                  <?php foreach ($notifications as $notif): 
                    $nId = (int)($notif['id'] ?? 0);
                    $isUnread = (int)($notif['lu'] ?? 0) === 0;
                    $notifType = (string)($notif['type_notification'] ?? 'general');
                    $meta = categorizeNotification($notifType);
                    $link = !empty($notif['lien']) ? (str_starts_with($notif['lien'], 'http') ? $notif['lien'] : url(ltrim($notif['lien'], '/'))) : '';
                    $timeAgo = formatDateNotif((string)($notif['date_creation'] ?? 'now'));
                  ?>
                    <article class="notification-card <?= $isUnread ? 'unread' : 'read opacity-90' ?> group bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm hover:shadow-md transition-all duration-200 relative overflow-hidden border border-surface-container/60" data-category="<?= htmlspecialchars($meta['category']) ?>" data-id="<?= $nId ?>">
                      <?php if ($isUnread): ?>
                        <div class="absolute left-0 top-0 bottom-0 w-1.5 <?= htmlspecialchars($meta['barClass']) ?>"></div>
                      <?php endif; ?>
                      
                      <div class="flex items-start gap-space-md">
                        <div class="w-12 h-12 rounded-xl <?= htmlspecialchars($meta['badgeClass']) ?> flex items-center justify-center shrink-0">
                          <span class="material-symbols-outlined text-2xl"><?= htmlspecialchars($meta['icon']) ?></span>
                        </div>
                        <div class="flex-1 min-w-0">
                          <div class="flex items-center justify-between gap-space-xs flex-wrap">
                            <div class="flex items-center gap-2 flex-wrap">
                              <span class="font-headline-sm text-body-lg text-on-surface font-semibold"><?= htmlspecialchars($meta['label']) ?></span>
                              <span class="px-2 py-0.5 rounded-full <?= htmlspecialchars($meta['badgeClass']) ?> font-label-sm text-[11px] font-semibold"><?= htmlspecialchars(ucfirst($notifType)) ?></span>
                              <span class="text-outline font-label-sm text-[11px]">• <?= htmlspecialchars($timeAgo) ?></span>
                            </div>
                            <div class="flex items-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                              <button class="p-1 rounded-lg text-outline hover:text-primary hover:bg-surface-container transition-colors" onclick="toggleReadState(<?= $nId ?>)" title="Basculer l'état de lecture">
                                <span class="material-symbols-outlined text-lg">check_circle</span>
                              </button>
                              <button class="p-1 rounded-lg text-outline hover:text-error hover:bg-error-container/20 transition-colors" onclick="archiveNotif(<?= $nId ?>)" title="Archiver l'alerte">
                                <span class="material-symbols-outlined text-lg">archive</span>
                              </button>
                            </div>
                          </div>

                          <p class="font-body-md text-on-surface mt-1 leading-relaxed text-sm">
                            <?= nl2br(htmlspecialchars((string)($notif['contenu'] ?? ''))) ?>
                          </p>

                          <?php if (!empty($link)): ?>
                            <div class="mt-space-md flex items-center gap-space-sm flex-wrap">
                              <a href="<?= htmlspecialchars($link) ?>" class="flex items-center gap-1.5 px-space-md py-1.5 bg-primary text-on-primary rounded-xl font-label-md text-xs hover:bg-primary-container shadow-xs transition-all">
                                <span>Consulter l'élément</span>
                                <span class="material-symbols-outlined text-sm">arrow_forward</span>
                              </a>
                            </div>
                          <?php endif; ?>
                        </div>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>

              <?php else: ?>
                <!-- ================= SECTION 1 : AUJOURD'HUI (Fallback Curé Interactif) ================= -->
                <div class="notification-group flex flex-col gap-space-sm" data-group="today">
                  <div class="flex items-center justify-between px-space-xs">
                    <div class="flex items-center gap-2">
                      <span class="w-2 h-2 rounded-full bg-primary"></span>
                      <h2 class="font-label-md text-xs uppercase tracking-wider text-outline font-bold">Aujourd'hui</h2>
                    </div>
                    <span class="font-label-sm text-xs text-outline">3 interactions récentes</span>
                  </div>

                  <!-- NOTIFICATION 1: Entraide Algorithmique -->
                  <article class="notification-card unread group bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm hover:shadow-md transition-all duration-200 relative overflow-hidden border border-surface-container/60" data-category="help" data-id="demo-1">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-primary"></div>
                    <div class="flex items-start gap-space-md">
                      <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 font-bold text-lg">
                        AD
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-space-xs flex-wrap">
                          <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-headline-sm text-body-lg text-on-surface font-semibold">Alexandre Dupont</span>
                            <span class="px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-[11px]">Promo Info <?= $userAnnee ?>ème Année</span>
                            <span class="text-outline font-label-sm text-[11px]">• il y a 24 min</span>
                          </div>
                          <div class="flex items-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                            <button class="p-1 rounded-lg text-outline hover:text-primary hover:bg-surface-container transition-colors" onclick="toggleReadState('demo-1')" title="Marquer comme lu">
                              <span class="material-symbols-outlined text-lg">check_circle</span>
                            </button>
                            <button class="p-1 rounded-lg text-outline hover:text-error hover:bg-error-container/20 transition-colors" onclick="archiveNotif('demo-1')" title="Archiver l'alerte">
                              <span class="material-symbols-outlined text-lg">archive</span>
                            </button>
                          </div>
                        </div>
                        <p class="font-body-md text-on-surface mt-1 text-sm">
                          A répondu à votre question sur le calcul de chemin le plus court avec <strong class="text-primary font-semibold">l'algorithme de Dijkstra</strong>.
                        </p>
                        <!-- Extrait cité -->
                        <div class="mt-space-sm p-3 rounded-xl bg-surface-container-low text-on-surface-variant font-body-sm text-xs leading-relaxed border-l-2 border-primary/40">
                          « Attention au choix de la file à priorités ! Si tu utilises un tas binaire (Binary Heap) plutôt qu'un simple tableau, ta complexité passe de O(V²) à O((E+V) log V). »
                        </div>
                        <div class="mt-space-md flex items-center gap-space-sm flex-wrap">
                          <a href="<?= url('salon') ?>" class="flex items-center gap-1.5 px-space-md py-1.5 bg-primary text-on-primary rounded-xl font-label-md text-xs hover:bg-primary-container shadow-xs transition-all">
                            <span>Voir la réponse</span>
                            <span class="material-symbols-outlined text-sm">arrow_forward</span>
                          </a>
                          <button class="flex items-center gap-1.5 px-space-md py-1.5 bg-surface-container-low hover:bg-surface-container text-on-surface-variant rounded-xl font-label-md text-xs transition-all" onclick="triggerToast('Champ de réponse rapide ouvert')">
                            <span class="material-symbols-outlined text-sm">reply</span>
                            <span>Répondre à Alexandre</span>
                          </button>
                        </div>
                      </div>
                    </div>
                  </article>

                  <!-- NOTIFICATION 2: Invitation de Binôme -->
                  <article class="notification-card unread group bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm hover:shadow-md transition-all duration-200 relative overflow-hidden border border-surface-container/60" data-category="help" data-id="demo-2">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-secondary-container"></div>
                    <div class="flex items-start gap-space-md">
                      <div class="w-12 h-12 rounded-xl bg-secondary-container/20 text-secondary flex items-center justify-center shrink-0 font-bold text-lg">
                        JM
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-space-xs flex-wrap">
                          <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-headline-sm text-body-lg text-on-surface font-semibold">Julien Morel</span>
                            <span class="px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-[11px] font-semibold">Binômage Projet</span>
                            <span class="text-outline font-label-sm text-[11px]">• il y a 1h 15m</span>
                          </div>
                          <div class="flex items-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                            <button class="p-1 rounded-lg text-outline hover:text-primary hover:bg-surface-container transition-colors" onclick="toggleReadState('demo-2')" title="Marquer comme lu">
                              <span class="material-symbols-outlined text-lg">check_circle</span>
                            </button>
                            <button class="p-1 rounded-lg text-outline hover:text-error hover:bg-error-container/20 transition-colors" onclick="archiveNotif('demo-2')" title="Archiver l'alerte">
                              <span class="material-symbols-outlined text-lg">archive</span>
                            </button>
                          </div>
                        </div>
                        <p class="font-body-md text-on-surface mt-1 text-sm">
                          Vous a adressé une invitation pour constituer un <strong>binôme de projet semestriel transverse Data &amp; Mobilités</strong>.
                        </p>
                        <div class="mt-space-md flex items-center gap-space-sm flex-wrap">
                          <button class="flex items-center gap-1.5 px-space-md py-1.5 bg-primary text-on-primary rounded-xl font-label-md text-xs hover:bg-primary-container shadow-xs transition-all" onclick="acceptBinome('demo-2', 'Julien Morel')">
                            <span class="material-symbols-outlined text-base">how_to_reg</span>
                            <span>Accepter l'association</span>
                          </button>
                          <button class="px-space-md py-1.5 bg-surface-container-low hover:bg-error-container/30 text-on-surface-variant hover:text-error rounded-xl font-label-md text-xs transition-all" onclick="declineBinome('demo-2')">
                            <span>Décliner poliment</span>
                          </button>
                          <a class="text-primary hover:underline font-label-md text-xs inline-flex items-center gap-1 ml-auto" href="<?= url('binomes') ?>">
                            <span>Consulter les binômes</span>
                            <span class="material-symbols-outlined text-sm">open_in_new</span>
                          </a>
                        </div>
                      </div>
                    </div>
                  </article>

                  <!-- NOTIFICATION 3: Synthèse Fiche & Évaluation -->
                  <article class="notification-card unread group bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm hover:shadow-md transition-all duration-200 relative overflow-hidden border border-surface-container/60" data-category="docs" data-id="demo-3">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-primary"></div>
                    <div class="flex items-start gap-space-md">
                      <div class="w-12 h-12 rounded-full bg-secondary-container/20 text-secondary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl" style="font-variation-settings: 'FILL' 1;">star</span>
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-space-xs flex-wrap">
                          <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-headline-sm text-body-lg text-on-surface font-semibold">Camille Royer</span>
                            <span class="px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-[11px]">Math-Info</span>
                            <span class="text-outline font-label-sm text-[11px]">• il y a 3h</span>
                          </div>
                          <div class="flex items-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                            <button class="p-1 rounded-lg text-outline hover:text-primary hover:bg-surface-container transition-colors" onclick="toggleReadState('demo-3')" title="Marquer comme lu">
                              <span class="material-symbols-outlined text-lg">check_circle</span>
                            </button>
                            <button class="p-1 rounded-lg text-outline hover:text-error hover:bg-error-container/20 transition-colors" onclick="archiveNotif('demo-3')" title="Archiver l'alerte">
                              <span class="material-symbols-outlined text-lg">archive</span>
                            </button>
                          </div>
                        </div>
                        <p class="font-body-md text-on-surface mt-1 text-sm">
                          A téléchargé votre synthèse <code class="px-1.5 py-0.5 bg-surface-container rounded font-mono text-xs text-primary font-semibold">Synthese_Algo_Semestre2.pdf</code> et a déposé un avis <strong>5 étoiles</strong> !
                        </p>
                        <div class="mt-space-md flex items-center gap-space-sm flex-wrap">
                          <button class="flex items-center gap-1.5 px-space-md py-1.5 bg-primary-container text-on-primary-container rounded-xl font-label-md text-xs hover:bg-primary transition-all shadow-xs" id="btn-karma-camille" onclick="sendKarmaThanks('btn-karma-camille')">
                            <span class="material-symbols-outlined text-base">favorite</span>
                            <span>Envoyer un remerciement (+5 pts karma)</span>
                          </button>
                          <a href="<?= url('salon') ?>" class="px-space-md py-1.5 bg-surface-container-low hover:bg-surface-container text-on-surface-variant rounded-xl font-label-md text-xs transition-all">
                            <span>Consulter la fiche</span>
                          </a>
                        </div>
                      </div>
                    </div>
                  </article>
                </div>

                <!-- ================= SECTION 2 : HIER & CETTE SEMAINE ================= -->
                <div class="notification-group flex flex-col gap-space-sm pt-space-md" data-group="past">
                  <div class="flex items-center justify-between px-space-xs">
                    <div class="flex items-center gap-2">
                      <span class="w-2 h-2 rounded-full bg-outline"></span>
                      <h2 class="font-label-md text-xs uppercase tracking-wider text-outline font-bold">Hier &amp; Cette semaine</h2>
                    </div>
                    <span class="font-label-sm text-xs text-outline">Activités archivées récentes</span>
                  </div>

                  <!-- NOTIFICATION 4: Annonce BDE & Événement Officiel -->
                  <article class="notification-card read opacity-90 group bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm hover:shadow-md transition-all duration-200 relative overflow-hidden border border-surface-container/60" data-category="campus" data-id="demo-4">
                    <div class="flex items-start gap-space-md">
                      <div class="w-12 h-12 rounded-xl bg-tertiary/10 text-tertiary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl" style="font-variation-settings: 'FILL' 1;">confirmation_number</span>
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-space-xs flex-wrap">
                          <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-headline-sm text-body-lg text-on-surface font-semibold">Bureau Des Étudiants (BDE)</span>
                            <span class="px-2 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-[11px] font-bold">Officiel Campus</span>
                            <span class="text-outline font-label-sm text-[11px]">• il y a 1 jour</span>
                          </div>
                          <div class="flex items-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                            <button class="p-1 rounded-lg text-outline hover:text-error hover:bg-error-container/20 transition-colors" onclick="archiveNotif('demo-4')" title="Archiver l'alerte">
                              <span class="material-symbols-outlined text-lg">archive</span>
                            </button>
                          </div>
                        </div>
                        <p class="font-body-md text-on-surface mt-1 text-sm">
                          Ouverture officielle de la billetterie pour le <strong>Grand Gala Annuel EPI 2025</strong> ! Tarif préférentiel « Early-Bird » garanti pendant 48h.
                        </p>
                        <div class="mt-space-md flex items-center gap-space-sm flex-wrap">
                          <button class="flex items-center gap-1.5 px-space-md py-1.5 bg-primary text-on-primary rounded-xl font-label-md text-xs hover:bg-primary-container shadow-xs transition-all" onclick="triggerToast('Redirection vers la billetterie sécurisée...')">
                            <span class="material-symbols-outlined text-base">shopping_cart</span>
                            <span>Accéder à la billetterie (-25%)</span>
                          </button>
                          <button class="px-space-md py-1.5 bg-surface-container-low hover:bg-surface-container text-on-surface-variant rounded-xl font-label-md text-xs transition-all flex items-center gap-1" onclick="triggerToast('Événement ajouté à votre agenda étudiant')">
                            <span class="material-symbols-outlined text-sm">calendar_month</span>
                            <span>Ajouter au calendrier</span>
                          </button>
                        </div>
                      </div>
                    </div>
                  </article>

                  <!-- NOTIFICATION 5: Mention Délégué de classe -->
                  <article class="notification-card read opacity-90 group bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm hover:shadow-md transition-all duration-200 border border-surface-container/60" data-category="help" data-id="demo-5">
                    <div class="flex items-start gap-space-md">
                      <div class="w-12 h-12 rounded-full bg-surface-container text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">alternate_email</span>
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-space-xs flex-wrap">
                          <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-headline-sm text-body-lg text-on-surface font-semibold">Lucas Garcia (Délégué de classe)</span>
                            <span class="px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-[11px]">Salle Informatique</span>
                            <span class="text-outline font-label-sm text-[11px]">• Il y a 3 jours</span>
                          </div>
                          <div class="flex items-center gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                            <button class="p-1 rounded-lg text-outline hover:text-error hover:bg-error-container/20 transition-colors" onclick="archiveNotif('demo-5')" title="Archiver l'alerte">
                              <span class="material-symbols-outlined text-lg">archive</span>
                            </button>
                          </div>
                        </div>
                        <p class="font-body-md text-on-surface mt-1 text-sm">
                          Vous a mentionné dans le salon de promo : <em>« Merci à tous pour vos retours sur les horaires de TP, la demande a été validée par la direction des études ! »</em>
                        </p>
                        <div class="mt-space-md flex items-center gap-space-sm">
                          <a href="<?= url('salon') ?>" class="px-space-md py-1.5 bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md text-xs rounded-xl transition-all">
                            <span>Rejoindre la discussion</span>
                          </a>
                        </div>
                      </div>
                    </div>
                  </article>
                </div>
              <?php endif; ?>

              <!-- État vide lors d'un filtrage sans résultat -->
              <div class="hidden bg-surface-container-lowest rounded-2xl p-space-xl text-center shadow-sm border border-surface-container/60" id="filter-empty-state">
                <div class="w-16 h-16 rounded-full bg-surface-container mx-auto flex items-center justify-center text-outline mb-space-sm">
                  <span class="material-symbols-outlined text-3xl">notifications_paused</span>
                </div>
                <h3 class="font-headline-sm text-lg text-on-surface font-bold">Aucune notification dans ce filtre</h3>
                <p class="font-body-md text-outline mt-1 max-w-sm mx-auto text-sm">
                  Toutes les alertes de cette catégorie ont été traitées ou archivées. Consultez l'onglet « Toutes » pour revoir l'historique.
                </p>
              </div>

            </div>
          </div>

          <!-- ========================================================
           * COLONNE DROITE : WIDGETS CONTEXTUELS (lg:col-span-4)
           * ======================================================== -->
          <div class="lg:col-span-4 flex flex-col gap-space-lg">

            <!-- WIDGET 1: Synthèse & Karma d'Entraide -->
            <div class="bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm flex flex-col gap-space-md border border-surface-container/60">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-secondary" style="font-variation-settings: 'FILL' 1;">military_tech</span>
                  <h2 class="font-headline-sm text-on-surface font-bold text-base">Karma d'Entraide</h2>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-[11px] font-bold">
                  <?= $userAnnee >= 2 ? 'Mentor Actif' : 'Échelon Entraide' ?>
                </span>
              </div>

              <!-- Indicateurs chiffrés -->
              <div class="grid grid-cols-2 gap-space-sm">
                <div class="p-space-md rounded-xl bg-surface-container-low flex flex-col">
                  <span class="font-display text-2xl text-primary font-bold leading-tight">14</span>
                  <span class="font-body-sm text-outline mt-1 text-xs">Interactions reçues</span>
                </div>
                <div class="p-space-md rounded-xl bg-surface-container-low flex flex-col">
                  <span class="font-display text-2xl text-secondary font-bold leading-tight">98%</span>
                  <span class="font-body-sm text-outline mt-1 text-xs">Retours positifs</span>
                </div>
              </div>

              <!-- Jauge de Progression vers Mentor / Reconnaissance -->
              <div class="flex flex-col gap-1.5 pt-1">
                <div class="flex justify-between font-label-sm text-xs">
                  <span class="text-on-surface font-semibold">Objectif : Mentor Officiel</span>
                  <span class="text-primary font-bold">340 / 400 pts</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-surface-container overflow-hidden">
                  <div class="h-full bg-gradient-to-r from-primary to-primary-fixed-dim rounded-full transition-all duration-500" style="width: 85%"></div>
                </div>
                <p class="font-body-sm text-outline mt-1 text-xs">
                  Encore <strong class="text-on-surface">60 points</strong> pour débloquer le badge certifié et l'accès au salon prioritaire d'enseignement assisté.
                </p>
              </div>

              <button class="w-full py-2 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface-variant font-label-md text-xs font-semibold transition-all text-center" onclick="triggerToast('Guide du barème de réputation et de points ouvert')">
                Voir le barème de réputation
              </button>
            </div>

            <!-- WIDGET 2: Réglages Rapides des Alertes -->
            <div class="bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm flex flex-col gap-space-md border border-surface-container/60">
              <div class="flex items-center justify-between">
                <h2 class="font-headline-sm text-on-surface font-bold text-base">Réglages rapides</h2>
                <span class="material-symbols-outlined text-outline text-lg">tune</span>
              </div>

              <div class="flex flex-col gap-space-sm divide-y-0">
                <!-- Toggle 1: Push Navigateur -->
                <div class="flex items-center justify-between p-2 rounded-xl hover:bg-surface-container-low transition-colors">
                  <div class="flex flex-col pr-2">
                    <span class="font-label-md text-sm text-on-surface font-semibold">Push Navigateur</span>
                    <span class="font-body-sm text-[11px] text-outline">Alertes directes lors des sessions</span>
                  </div>
                  <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input checked class="sr-only peer" onchange="toggleSetting('Push Navigateur', this)" type="checkbox"/>
                    <div class="w-11 h-6 bg-surface-container rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>

                <!-- Toggle 2: Digest Quotidien -->
                <div class="flex items-center justify-between p-2 rounded-xl hover:bg-surface-container-low transition-colors">
                  <div class="flex flex-col pr-2">
                    <span class="font-label-md text-sm text-on-surface font-semibold">Digest Email quotidien</span>
                    <span class="font-body-sm text-[11px] text-outline">Récapitulatif envoyé à 18h00</span>
                  </div>
                  <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input checked class="sr-only peer" onchange="toggleSetting('Digest Email', this)" type="checkbox"/>
                    <div class="w-11 h-6 bg-surface-container rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>

                <!-- Toggle 3: Demandes urgentes Binômes -->
                <div class="flex items-center justify-between p-2 rounded-xl hover:bg-surface-container-low transition-colors">
                  <div class="flex flex-col pr-2">
                    <span class="font-label-md text-sm text-on-surface font-semibold">Binômes &amp; Projets urgents</span>
                    <span class="font-body-sm text-[11px] text-outline">Sonnerie et bandeau d'alerte</span>
                  </div>
                  <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input checked class="sr-only peer" onchange="toggleSetting('Alertes Binômes', this)" type="checkbox"/>
                    <div class="w-11 h-6 bg-surface-container rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                  </label>
                </div>
              </div>

              <a class="font-label-md text-xs text-primary hover:text-primary-container font-semibold inline-flex items-center gap-1 self-start" href="<?= url('profile') ?>#settings">
                <span>Gérer tous les canaux et fréquences</span>
                <span class="material-symbols-outlined text-sm">arrow_forward</span>
              </a>
            </div>

            <!-- WIDGET 3: Échéances Promo synchronisées -->
            <div class="bg-surface-container-lowest rounded-2xl p-space-lg shadow-sm flex flex-col gap-space-md border border-surface-container/60">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-primary">event_upcoming</span>
                  <h2 class="font-headline-sm text-on-surface font-bold text-base">Échéances Promo</h2>
                </div>
                <span class="font-label-sm text-[11px] text-outline">Calendrier</span>
              </div>

              <div class="flex flex-col gap-space-sm">
                <!-- Échéance 1 -->
                <div class="p-space-sm rounded-xl bg-surface-container-low flex items-center justify-between">
                  <div class="flex items-center gap-space-sm">
                    <div class="w-10 h-10 rounded-lg bg-secondary-container/20 text-secondary flex flex-col items-center justify-center font-bold leading-none shrink-0">
                      <span class="text-[13px]">J-4</span>
                      <span class="text-[9px] uppercase tracking-tighter">Nov</span>
                    </div>
                    <div class="flex flex-col min-w-0">
                      <span class="font-label-md text-xs text-on-surface font-semibold truncate">Projet Synthèse Bases de Données</span>
                      <span class="font-body-sm text-[10px] text-outline">Dépôt avant 23h59</span>
                    </div>
                  </div>
                  <button class="p-1 rounded-lg text-outline hover:text-primary transition-colors" onclick="triggerToast('Rappel calé à J-1')" title="Ajouter une alarme">
                    <span class="material-symbols-outlined text-base">alarm_add</span>
                  </button>
                </div>

                <!-- Échéance 2 -->
                <div class="p-space-sm rounded-xl bg-surface-container-low flex items-center justify-between">
                  <div class="flex items-center gap-space-sm">
                    <div class="w-10 h-10 rounded-lg bg-surface-container text-on-surface-variant flex flex-col items-center justify-center font-bold leading-none shrink-0">
                      <span class="text-[13px]">J-12</span>
                      <span class="text-[9px] uppercase tracking-tighter">Déc</span>
                    </div>
                    <div class="flex flex-col min-w-0">
                      <span class="font-label-md text-xs text-on-surface font-semibold truncate">Partiel d'Algorithmique Avancée</span>
                      <span class="font-body-sm text-[10px] text-outline">Amphi 1 • 08h30 - 11h30</span>
                    </div>
                  </div>
                  <button class="p-1 rounded-lg text-outline hover:text-primary transition-colors" onclick="triggerToast('Rappel calé pour les révisions')" title="Ajouter une alarme">
                    <span class="material-symbols-outlined text-base">alarm_add</span>
                  </button>
                </div>
              </div>
            </div>

            <!-- WIDGET 4: Assistance Délégué & Contact Support -->
            <div class="bg-surface-container-high/60 rounded-2xl p-space-md flex items-center justify-between text-on-surface-variant border border-surface-container/60">
              <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                  <span class="material-symbols-outlined text-lg">support_agent</span>
                </div>
                <div class="flex flex-col">
                  <span class="font-label-md text-xs font-semibold text-on-surface">Besoin d'aide ou un souci ?</span>
                  <span class="font-body-sm text-[11px] text-outline">Contact délégué ou modération</span>
                </div>
              </div>
              <a href="<?= url('messages') ?>" class="px-3 py-1.5 bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-sm text-xs font-semibold rounded-lg shadow-xs transition-all">
                Aide
              </a>
            </div>

          </div>
        </div>

      </div>
    </main>
  </div>

  <!-- ==============================================================
   * JAVASCRIPT MICRO-INTERACTIONS & CLIENT-SIDE LOGIC
   * ============================================================== -->
  <script>
    const BASE_URL = document.body.getAttribute('data-base-url') || '';
    const CSRF_TOKEN = document.body.getAttribute('data-csrf') || '';

    // Toast Dispatcher interactif
    function triggerToast(message) {
      const container = document.getElementById('toast-center');
      if (!container) return;

      const toast = document.createElement('div');
      toast.className = 'pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-xl bg-surface-container-lowest text-on-surface shadow-xl text-xs font-medium border border-surface-container transform translate-y-2 opacity-0 transition-all duration-300';
      toast.innerHTML = `
        <span class="material-symbols-outlined text-primary text-base" style="font-variation-settings: 'FILL' 1;">check_circle</span>
        <span>${message}</span>
      `;
      container.appendChild(toast);

      requestAnimationFrame(() => {
        toast.classList.remove('translate-y-2', 'opacity-0');
      });

      setTimeout(() => {
        toast.classList.add('opacity-0', '-translate-y-2');
        setTimeout(() => toast.remove(), 300);
      }, 3500);
    }

    // Basculer l'état Lu / Non Lu avec appel API
    function toggleReadState(id) {
      const card = document.querySelector(`[data-id="${id}"]`);
      if (!card) return;

      const isUnread = card.classList.contains('unread');
      
      if (isUnread) {
        card.classList.remove('unread');
        card.classList.add('read', 'opacity-90');
        const bar = card.querySelector('.absolute.left-0');
        if (bar) bar.style.display = 'none';
        triggerToast('Notification marquée comme lue');
        updateUnreadBadgeCount(-1);
      } else {
        card.classList.add('unread');
        card.classList.remove('read', 'opacity-90');
        const bar = card.querySelector('.absolute.left-0');
        if (bar) bar.style.display = '';
        triggerToast('Notification marquée comme non lue');
        updateUnreadBadgeCount(1);
      }

      // Synchronisation avec l'API si ID numérique
      if (typeof id === 'number' || !isNaN(parseInt(id, 10))) {
        fetch(`${BASE_URL}/notifications/mark-as-read`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify({ id: id, csrf_token: CSRF_TOKEN })
        }).catch(() => {});
      }
    }

    // Marquer toutes les notifications comme lues
    function markAllNotificationsAsRead() {
      const unreads = document.querySelectorAll('.notification-card.unread');
      unreads.forEach(card => {
        card.classList.remove('unread');
        card.classList.add('read', 'opacity-90');
        const bar = card.querySelector('.absolute.left-0');
        if (bar) bar.style.display = 'none';
      });

      const badge = document.getElementById('unread-counter-badge');
      if (badge) {
        badge.innerText = '0 non lue';
        badge.classList.remove('bg-secondary-container', 'text-on-secondary-container');
        badge.classList.add('bg-surface-container', 'text-outline');
      }

      const topbarPill = document.getElementById('topbar-unread-pill');
      if (topbarPill) topbarPill.remove();

      const asidePill = document.getElementById('aside-unread-pill');
      if (asidePill) asidePill.remove();

      const tabUnread = document.getElementById('tab-count-unread');
      if (tabUnread) tabUnread.innerText = '0';

      triggerToast('Toutes les notifications sont désormais lues');

      // Appel API backend
      fetch(`${BASE_URL}/notifications/mark-all-read`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ csrf_token: CSRF_TOKEN })
      }).catch(() => {});
    }

    // Archiver / Supprimer une notification
    function archiveNotif(id) {
      const card = document.querySelector(`[data-id="${id}"]`);
      if (!card) return;

      const wasUnread = card.classList.contains('unread');
      card.style.transition = 'all 0.3s ease-out';
      card.style.opacity = '0';
      card.style.transform = 'translateX(20px)';

      setTimeout(() => {
        card.remove();
        if (wasUnread) updateUnreadBadgeCount(-1);
        triggerToast('Notification archivée');
      }, 300);

      // Synchronisation backend
      if (typeof id === 'number' || !isNaN(parseInt(id, 10))) {
        fetch(`${BASE_URL}/notifications/delete`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify({ id: id, csrf_token: CSRF_TOKEN })
        }).catch(() => {});
      }
    }

    // Mise à jour dynamique du compteur
    function updateUnreadBadgeCount(change) {
      const badge = document.getElementById('unread-counter-badge');
      if (!badge) return;
      const current = parseInt(badge.innerText, 10) || 0;
      const next = Math.max(0, current + change);
      badge.innerText = `${next} non lue${next > 1 ? 's' : ''}`;
      if (next === 0) {
        badge.classList.remove('bg-secondary-container', 'text-on-secondary-container');
        badge.classList.add('bg-surface-container', 'text-outline');
      } else {
        badge.classList.add('bg-secondary-container', 'text-on-secondary-container');
        badge.classList.remove('bg-surface-container', 'text-outline');
      }

      const tabUnread = document.getElementById('tab-count-unread');
      if (tabUnread) tabUnread.innerText = String(next);
    }

    // Filtrage par onglet de catégorie
    function filterNotifications(filter, button) {
      document.querySelectorAll('.filter-tab').forEach(b => {
        b.classList.remove('bg-primary', 'text-on-primary', 'shadow-xs');
        b.classList.add('text-on-surface-variant');
      });
      button.classList.add('bg-primary', 'text-on-primary', 'shadow-xs');
      button.classList.remove('text-on-surface-variant');

      const cards = document.querySelectorAll('.notification-card');
      let visibleCount = 0;

      cards.forEach(card => {
        let isVisible = false;
        if (filter === 'all') {
          isVisible = true;
        } else if (filter === 'unread') {
          isVisible = card.classList.contains('unread');
        } else {
          isVisible = card.getAttribute('data-category') === filter;
        }

        if (isVisible) {
          card.style.display = '';
          visibleCount++;
        } else {
          card.style.display = 'none';
        }
      });

      // Mettre à jour l'affichage des en-têtes de groupe
      document.querySelectorAll('.notification-group').forEach(group => {
        const visibleChildren = group.querySelectorAll('.notification-card:not([style*="display: none"])');
        group.style.display = visibleChildren.length > 0 ? '' : 'none';
      });

      // État vide
      const emptyState = document.getElementById('filter-empty-state');
      if (emptyState) {
        if (visibleCount === 0) {
          emptyState.classList.remove('hidden');
        } else {
          emptyState.classList.add('hidden');
        }
      }
    }

    // Actions pour les invitations de binômes
    function acceptBinome(id, name) {
      triggerToast(`Félicitations ! Vous formez un binôme avec ${name}`);
      toggleReadState(id);
    }

    function declineBinome(id) {
      archiveNotif(id);
      triggerToast('Invitation poliment déclinée');
    }

    // Récompense de Karma
    function sendKarmaThanks(btnId) {
      const btn = document.getElementById(btnId);
      if (!btn) return;
      btn.disabled = true;
      btn.classList.add('opacity-70', 'cursor-not-allowed');
      btn.innerHTML = `
        <span class="material-symbols-outlined text-base">check</span>
        <span>Remerciement envoyé (+5 pts karma)</span>
      `;
      triggerToast('5 points de karma crédités avec succès !');
    }

    // Préférences rapides
    function toggleSetting(name, el) {
      const status = el.checked ? 'activées' : 'désactivées';
      triggerToast(`Alertes pour « ${name} » ${status}`);
    }

    function openQuickSettingsModal() {
      triggerToast('Panneau des préférences de notification ouvert');
    }
  </script>
</body>
</html>
