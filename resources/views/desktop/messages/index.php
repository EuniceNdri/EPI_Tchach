<?php
/**
 * ==============================================================
 * resources/views/desktop/messages/index.php
 * Messagerie Instantanée Campus · Design WhatsApp Web 3-Volets
 * Navigation latérale unifiée avec composant partagé desktop-sidebar
 * ==============================================================
 */

$base = is_string($baseUrl ?? null) ? $baseUrl : '';
$asset = is_string($assetBase ?? null)
  ? $assetBase
  : ($base !== '' ? $base . '/public/assets' : '/public/assets');
$logoFile = $asset . '/images/logo_epi.svg';

$friends = is_array($friends ?? null) ? $friends : [];
$groups = is_array($groups ?? null) ? $groups : [];
$requests = is_array($requests ?? null) ? $requests : [];
$messages = is_array($messages ?? null) ? $messages : [];
$groupMessages = is_array($groupMessages ?? null) ? $groupMessages : [];
$groupMembers = is_array($groupMembers ?? null) ? $groupMembers : [];

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$currentUserName = trim((string)($_SESSION['user_prenom'] ?? 'Étudiant') . ' ' . (string)($_SESSION['user_nom'] ?? ''));
$userPrenom = (string)($_SESSION['user_prenom'] ?? 'Étudiant');
$userNom = (string)($_SESSION['user_nom'] ?? '');
$userRole = strtolower((string)($_SESSION['user_role'] ?? 'etudiant'));
$userFiliere = (string)($_SESSION['filiere'] ?? 'Informatique');
$currentUserAvatar = !empty($_SESSION['user_avatar'])
  ? url('public/' . ltrim((string)$_SESSION['user_avatar'], '/'))
  : '';

$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : ($_SESSION['social_csrf'] ?? '');
$flashSuccess = is_string($flashSuccess ?? null) ? $flashSuccess : '';
$flashError = is_string($flashError ?? null) ? $flashError : '';

$selectedId = isset($selectedFriend['id']) ? (int)$selectedFriend['id'] : null;
$selectedGroupId = isset($selectedGroup['id']) ? (int)$selectedGroup['id'] : null;

$roleLabels = [
  'etudiant' => 'Étudiant',
  'professeur' => 'Professeur',
  'moderateur' => 'Modérateur',
  'administrateur' => 'Administrateur',
  'delegue_general' => 'Délégué Général',
  'delegue_de_classe' => 'Délégué de Classe',
];

// Calcul du total des non lus
$totalUnread = 0;
foreach ($friends as $f) {
  $totalUnread += (int)($f['unread_count'] ?? 0);
}
foreach ($groups as $g) {
  $totalUnread += (int)($g['unread_count'] ?? 0);
}

// Extraction des médias partagés dans la conversation active
$sharedMedia = [];
if (!empty($messages)) {
  foreach ($messages as $m) {
    if (!empty($m['attachments']) && is_array($m['attachments'])) {
      foreach ($m['attachments'] as $att) {
        $sharedMedia[] = $att;
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <meta content="web_dashboard" name="shell-type"/>
  <title><?= $selectedFriend ? htmlspecialchars($selectedFriend['prenom'] . ' ' . $selectedFriend['nom']) . ' · ' : ($selectedGroup ? htmlspecialchars($selectedGroup['name']) . ' · ' : '') ?>Messagerie Étudiante · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($asset) ?>/images/logo_epi.svg"/>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/community-shell.css?v=<?= (int)filemtime(ROOT_PATH . '/public/assets/css/desktop/community-shell.css') ?>"/>
  <style>
    @layer base {
      html, body { margin:0; padding:0; height:100%; overflow:hidden; }
      body { overscroll-behavior:none; }
    }
    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgba(0, 104, 95, 0.2); border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: rgba(0, 104, 95, 0.4); }
    .scrollbar-none::-webkit-scrollbar { display: none; }
    .scrollbar-none { -ms-overflow-style: none; scrollbar-width: none; }
    @keyframes fadeIn { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:translateY(0); } }
    .animate-fade-in { animation: fadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    .chat-fade-in { animation: fadeIn 0.2s ease-out forwards; }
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
<body class="bg-surface font-body-md text-on-surface antialiased h-screen overflow-hidden flex flex-col">

  <!-- ==============================================================
   * BARRE SUPÉRIEURE DESKTOP (STICKY TOPBAR H-16)
   * ============================================================== -->
  <header class="fixed top-0 left-0 right-0 h-16 bg-surface-container-lowest/95 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 px-gutter border-b border-surface-container/60">
    <div class="h-16 w-full flex items-center justify-between gap-space-lg">
      
      <!-- Brand & Titre Campus -->
      <div class="flex items-center gap-space-md w-64 shrink-0">
        <a href="<?= url('salon') ?>" class="flex items-center gap-2 min-w-0 group">
          <img alt="EPI Logo" class="h-8 w-auto object-contain" src="<?= htmlspecialchars($logoFile) ?>" onerror="this.onerror=null; this.src='<?= htmlspecialchars($asset) ?>/images/logo.jpeg';"/>
          <span class="font-headline-sm text-headline-sm text-primary group-hover:text-primary-container font-extrabold tracking-tight truncate">EPI <span class="text-secondary-container">Tchach</span></span>
        </a>
        <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-label-sm font-semibold shrink-0">
          <span class="w-1.5 h-1.5 rounded-full bg-primary inline-block"></span>
          Messagerie
        </span>
      </div>

      <!-- Recherche Globale -->
      <div class="flex-1 max-w-2xl mx-auto flex items-center">
        <div class="relative w-full flex items-center bg-surface-container-low rounded-xl px-space-md py-1.5 focus-within:bg-surface-container-lowest focus-within:shadow-[0_2px_8px_-2px_rgba(15,23,42,0.08)] transition-all">
          <span class="material-symbols-outlined text-outline text-xl mr-space-sm">search</span>
          <input class="w-full bg-transparent text-on-surface placeholder:text-outline font-body-sm text-body-sm focus:outline-none" id="global-search-input" placeholder="Rechercher publications, espaces, camarades..." type="text"/>
          <kbd class="hidden lg:inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-semibold text-outline bg-surface-container rounded border border-outline-variant/30 shrink-0 ml-space-sm">Ctrl+K</kbd>
        </div>
      </div>

      <!-- Actions Droite -->
      <div class="flex items-center gap-space-sm justify-end shrink-0">
        <a href="<?= url('salon') ?>?action=nouveau" class="flex items-center gap-1.5 px-space-md py-2 bg-primary hover:bg-primary-container text-on-primary rounded-xl font-label-md text-label-md shadow-sm transition-all shrink-0">
          <span class="material-symbols-outlined text-lg">add</span>
          <span>Créer</span>
        </a>
        
        <a href="<?= url('messages') ?>" class="relative p-2 rounded-xl text-primary bg-primary/10 transition-colors" title="Messagerie">
          <span class="material-symbols-outlined text-xl">forum</span>
          <?php if ($totalUnread > 0): ?>
            <span class="absolute top-1.5 right-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-primary text-on-primary font-label-sm text-[10px] font-bold ring-2 ring-surface-container-lowest">
              <?= $totalUnread > 9 ? '9+' : $totalUnread ?>
            </span>
          <?php endif; ?>
        </a>

        <a href="<?= url('notifications') ?>" class="relative p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" title="Notifications">
          <span class="material-symbols-outlined text-xl">notifications</span>
        </a>

        <div class="h-6 w-px bg-surface-container-highest mx-1"></div>

        <!-- Profil -->
        <a href="<?= url('profile') ?>" class="relative flex items-center gap-space-sm cursor-pointer group">
          <div class="relative shrink-0">
            <?php if (!empty($currentUserAvatar)): ?>
              <img alt="Profile" class="w-8 h-8 rounded-full object-cover ring-1 ring-primary/20" src="<?= htmlspecialchars($currentUserAvatar) ?>"/>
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
            <span class="font-label-sm text-[10px] text-on-surface-variant">
              <?= htmlspecialchars(ucfirst($userRole)) ?> • <?= htmlspecialchars($userFiliere) ?>
            </span>
          </div>
          <span class="material-symbols-outlined text-outline text-lg transition-transform group-hover:translate-x-0.5">chevron_right</span>
        </a>
      </div>
    </div>
  </header>

  <!-- ==============================================================
   * BARRE LATÉRALE GAUCHE UNIFIÉE (Composant Partagé desktop-sidebar)
   * ============================================================== -->
  <div class="messages-sidebar-fixed-wrapper" style="position:fixed; left:16px; top:76px; bottom:16px; z-index:30; width:275px;">
    <?php 
      $activeNav = 'messages';
      include ROOT_PATH . '/resources/views/desktop/partials/desktop-sidebar.php'; 
    ?>
  </div>

  <!-- ==============================================================
   * CONTENEUR PRINCIPAL MESSAGERIE (WHATSAPP WEB 3 VOLETS)
   * pl-[304px] aligné parfaitement avec le composant sidebar
   * ============================================================== -->
  <div class="pl-[304px] flex-1 h-[calc(100vh-4rem)] mt-16 overflow-hidden">
    <div class="flex flex-row w-full h-full relative overflow-hidden bg-surface">

      <!-- ============================================================
       * VOLET 1 : LISTE DES DISCUSSIONS & GROUPES (GAUCHE)
       * ============================================================ -->
      <aside class="w-80 lg:w-[380px] shrink-0 h-full flex flex-col bg-surface-container-lowest border-r border-surface-container/60 shadow-[2px_0_12px_rgba(15,23,42,0.03)] z-20" id="chat-sidebar">
        
        <!-- En-tête Volet Gauche -->
        <div class="p-space-md bg-surface-container-lowest flex flex-col gap-space-sm shrink-0 border-b border-surface-container/40">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-space-sm">
              <h1 class="font-headline-md text-headline-md text-on-surface tracking-tight font-bold">Discussions</h1>
              <span class="px-2 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-label-sm font-bold" id="active-chats-badge">
                <?= count($friends) + count($groups) ?>
              </span>
            </div>
            <div class="flex items-center gap-1">
              <a href="<?= url('friends') ?>" class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-primary transition-colors" title="Nouvelle discussion / Camarades">
                <span class="material-symbols-outlined text-xl">group_add</span>
              </a>
              <a href="<?= url('friends') ?>" class="p-2 rounded-xl bg-primary text-on-primary hover:bg-primary-container shadow-sm transition-all" title="Nouveau message">
                <span class="material-symbols-outlined text-lg">edit_square</span>
              </a>
            </div>
          </div>

          <!-- Recherche Instantanée -->
          <div class="relative w-full flex items-center bg-surface-container-low rounded-xl px-space-md py-1.5 focus-within:bg-surface-container-lowest focus-within:shadow-[0_2px_8px_-2px_rgba(15,23,42,0.08)] transition-all">
            <span class="material-symbols-outlined text-outline text-lg mr-space-sm">search</span>
            <input class="w-full bg-transparent text-on-surface placeholder:text-outline font-body-sm text-body-sm focus:outline-none" id="conversation-search" placeholder="Rechercher camarade, groupe de TD, cours..." type="text"/>
            <button class="text-outline hover:text-on-surface text-xs" title="Filtrer">
              <span class="material-symbols-outlined text-base">tune</span>
            </button>
          </div>

          <!-- Filtres Rapides WhatsApp Web / Campus -->
          <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-none text-xs">
            <button class="px-3 py-1 rounded-full bg-primary text-on-primary font-label-sm text-label-sm shrink-0 shadow-sm transition-all filter-btn is-active" data-filter="all">Toutes</button>
            <button class="px-3 py-1 rounded-full bg-surface-container text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high font-label-sm text-label-sm shrink-0 transition-colors filter-btn" data-filter="unread">
              Non lues (<?= $totalUnread ?>)
            </button>
            <button class="px-3 py-1 rounded-full bg-surface-container text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high font-label-sm text-label-sm shrink-0 transition-colors filter-btn" data-filter="groups">
              Groupes TD (<?= count($groups) ?>)
            </button>
            <button class="px-3 py-1 rounded-full bg-surface-container text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high font-label-sm text-label-sm shrink-0 transition-colors filter-btn" data-filter="binomes">
              Privées & Binômes (<?= count($friends) ?>)
            </button>
            <?php if (!empty($requests)): ?>
              <button class="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm shrink-0 font-bold shadow-xs transition-colors filter-btn" data-filter="requests">
                Demandes (<?= count($requests) ?>)
              </button>
            <?php endif; ?>
          </div>
        </div>

        <!-- Liste Défilante des Discussions -->
        <div class="flex-1 overflow-y-auto px-2 pb-4 space-y-1" id="conversations-list">
          
          <!-- DEMANDES EN ATTENTE -->
          <?php if (!empty($requests)): ?>
            <div class="conv-section-requests space-y-1 mb-2">
              <div class="px-3 py-1 text-[11px] font-bold text-outline uppercase tracking-wider">Demandes reçues</div>
              <?php foreach ($requests as $req): 
                $reqId = (int)$req['id'];
                $reqName = trim($req['prenom'] . ' ' . $req['nom']);
                $reqAvatar = !empty($req['avatar_url']) ? url('public/' . ltrim((string)$req['avatar_url'], '/')) : '';
              ?>
                <div class="p-3 rounded-2xl bg-surface-container-low border border-surface-container-highest/60 flex flex-col gap-2 conv-item" data-type="requests" data-name="<?= htmlspecialchars(strtolower($reqName)) ?>">
                  <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center shrink-0">
                      <?php if ($reqAvatar): ?>
                        <img src="<?= htmlspecialchars($reqAvatar) ?>" class="w-10 h-10 rounded-full object-cover"/>
                      <?php else: ?>
                        <?= htmlspecialchars(strtoupper(mb_substr($req['prenom'], 0, 1))) ?>
                      <?php endif; ?>
                    </div>
                    <div class="flex-1 min-w-0">
                      <strong class="font-headline-sm text-body-md text-on-surface truncate block"><?= htmlspecialchars($reqName) ?></strong>
                      <span class="text-xs text-outline"><?= htmlspecialchars($roleLabels[$req['role']] ?? ucfirst((string)$req['role'])) ?></span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2 justify-end">
                    <form method="post" action="<?= url('friends/action') ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                      <input type="hidden" name="target_user_id" value="<?= $reqId ?>">
                      <input type="hidden" name="user_id" value="<?= $reqId ?>">
                      <input type="hidden" name="action" value="accept">
                      <input type="hidden" name="return_url" value="messages">
                      <button type="submit" class="px-3 py-1 rounded-xl bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition-all">Accepter</button>
                    </form>
                    <form method="post" action="<?= url('friends/action') ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                      <input type="hidden" name="target_user_id" value="<?= $reqId ?>">
                      <input type="hidden" name="user_id" value="<?= $reqId ?>">
                      <input type="hidden" name="action" value="decline">
                      <input type="hidden" name="return_url" value="messages">
                      <button type="submit" class="px-3 py-1 rounded-xl bg-surface-container text-on-surface-variant text-xs font-semibold hover:bg-surface-container-high transition-all">Refuser</button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- GROUPES DE PROMO -->
          <?php foreach ($groups as $group): 
            $isGroupActive = $selectedGroupId === (int)$group['id'];
            $unreadGrp = (int)($group['unread_count'] ?? 0);
          ?>
            <a href="<?= url('messages?group=' . (int)$group['id']) ?>" 
               class="group relative flex items-center gap-space-sm p-space-sm rounded-2xl transition-all conv-item dynamic-chat-link <?= $isGroupActive ? 'bg-surface-container shadow-sm is-active' : 'hover:bg-surface-container-low' ?>"
               data-type="groups"
               data-group-id="<?= (int)$group['id'] ?>"
               data-unread="<?= $unreadGrp ?>"
               data-name="<?= htmlspecialchars(strtolower($group['name'])) ?>">
              <div class="relative shrink-0">
                <div class="w-12 h-12 rounded-2xl bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-headline-sm text-headline-sm font-bold shadow-sm">
                  <span class="material-symbols-outlined text-secondary text-2xl">groups</span>
                </div>
                <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 bg-primary rounded-full ring-2 ring-surface-container-lowest"></span>
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-1 mb-0.5">
                  <div class="flex items-center gap-1 min-w-0">
                    <span class="font-headline-sm text-body-md font-bold text-on-surface truncate"><?= htmlspecialchars($group['name']) ?></span>
                    <span class="px-1.5 py-0.2 rounded bg-primary/10 text-primary font-label-sm text-[10px] shrink-0 font-bold">Promo</span>
                  </div>
                  <span class="font-label-sm text-[11px] text-outline font-semibold shrink-0">Officiel</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <p class="font-body-sm text-body-sm text-on-surface-variant truncate">Canal d'échange de filière & TD</p>
                  <?php if ($unreadGrp > 0): ?>
                    <span class="h-5 min-w-[20px] px-1.5 rounded-full bg-secondary text-on-secondary font-label-sm text-[11px] font-bold flex items-center justify-center shrink-0 unread-counter">
                      <?= $unreadGrp ?>
                    </span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="active-indicator w-1.5 h-8 bg-primary rounded-full absolute left-0 top-1/2 -translate-y-1/2 <?= $isGroupActive ? '' : 'hidden' ?>"></div>
            </a>
          <?php endforeach; ?>

          <!-- CONVERSATIONS PRIVÉES & BINÔMES -->
          <?php foreach ($friends as $friend): 
            $friendId = (int)$friend['id'];
            $friendName = trim($friend['prenom'] . ' ' . $friend['nom']);
            $isFriendActive = $selectedId === $friendId;
            $unreadCountFriend = (int)($friend['unread_count'] ?? 0);
            $friendAvatar = !empty($friend['avatar_url']) ? url('public/' . ltrim((string)$friend['avatar_url'], '/')) : '';
            $timeLabel = !empty($friend['last_activity']) ? date('H:i', strtotime((string)$friend['last_activity'])) : '';
          ?>
            <a href="<?= url('messages?user=' . $friendId) ?>" 
               class="group relative flex items-center gap-space-sm p-space-sm rounded-2xl transition-all conv-item dynamic-chat-link <?= $isFriendActive ? 'bg-surface-container shadow-sm is-active' : 'hover:bg-surface-container-low' ?>"
               data-type="binomes"
               data-user-id="<?= $friendId ?>"
               data-unread="<?= $unreadCountFriend ?>"
               data-name="<?= htmlspecialchars(strtolower($friendName)) ?>">
              <div class="relative shrink-0">
                <?php if ($friendAvatar): ?>
                  <img class="w-12 h-12 rounded-2xl object-cover shadow-sm" alt="<?= htmlspecialchars($friendName) ?>" src="<?= htmlspecialchars($friendAvatar) ?>"/>
                <?php else: ?>
                  <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center font-headline-sm font-bold shadow-sm">
                    <?= htmlspecialchars(strtoupper(mb_substr($friend['prenom'], 0, 1))) ?>
                  </div>
                <?php endif; ?>
                <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 bg-primary rounded-full ring-2 ring-surface-container-lowest"></span>
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-1 mb-0.5">
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span class="font-headline-sm text-body-md font-bold text-on-surface truncate"><?= htmlspecialchars($friendName) ?></span>
                    <?php if (!empty($friend['binome_role'])): ?>
                      <span class="px-1.5 py-0.2 rounded <?= $friend['binome_role'] === 'mentor' ? 'bg-primary-fixed text-on-primary-fixed' : 'bg-secondary-fixed text-on-secondary-fixed' ?> font-label-sm text-[10px] font-bold shrink-0">
                        <?= $friend['binome_role'] === 'mentor' ? 'Mentor' : 'Mentoré' ?>
                      </span>
                    <?php endif; ?>
                  </div>
                  <?php if ($timeLabel): ?>
                    <span class="font-label-sm text-[11px] <?= $unreadCountFriend > 0 ? 'text-primary font-bold' : 'text-outline' ?> shrink-0"><?= htmlspecialchars($timeLabel) ?></span>
                  <?php endif; ?>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <p class="font-body-sm text-body-sm <?= $unreadCountFriend > 0 ? 'text-on-surface font-semibold' : 'text-on-surface-variant' ?> truncate last-msg-text">
                    <?= !empty($friend['last_message']) ? htmlspecialchars($friend['last_message']) : 'Démarrer la discussion...' ?>
                  </p>
                  <?php if ($unreadCountFriend > 0): ?>
                    <span class="h-5 min-w-[20px] px-1.5 rounded-full bg-primary text-on-primary font-label-sm text-[11px] font-bold flex items-center justify-center shrink-0 unread-counter">
                      <?= $unreadCountFriend ?>
                    </span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="active-indicator w-1.5 h-8 bg-primary rounded-full absolute left-0 top-1/2 -translate-y-1/2 <?= $isFriendActive ? '' : 'hidden' ?>"></div>
            </a>
          <?php endforeach; ?>

          <div class="text-center py-6 text-outline text-xs hidden" id="no-filter-match">
            Aucune discussion trouvée.
          </div>
        </div>

        <!-- Statut de Synchronisation P2P -->
        <div class="p-3 bg-surface-container-low flex items-center justify-between text-outline font-label-sm text-[11px] border-t border-surface-container/60 shrink-0">
          <span class="flex items-center gap-1.5 text-primary font-medium">
            <span class="w-2 h-2 rounded-full bg-primary inline-block animate-pulse"></span>
            Campus Socket 4.1 connectée
          </span>
          <span class="flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">lock</span>
            <span>Bout en bout</span>
          </span>
        </div>
      </aside>

      <!-- ============================================================
       * VOLET 2 : CONVERSATION ACTIVE CENTRALE (DYNAMIQUE SANS RECHARGEMENT)
       * ============================================================ -->
      <main class="flex-1 flex flex-col h-full bg-surface-container-low min-w-0 relative" id="active-chat-stage">
        
        <?php if ($selectedFriend): 
          $friendName = trim($selectedFriend['prenom'] . ' ' . $selectedFriend['nom']);
          $friendAvatar = !empty($selectedFriend['avatar_url']) ? url('public/' . ltrim((string)$selectedFriend['avatar_url'], '/')) : '';
          $friendRole = $roleLabels[$selectedFriend['role']] ?? ucfirst((string)$selectedFriend['role']);
          $friendFiliere = !empty($selectedFriend['filiere']) ? $selectedFriend['filiere'] : 'Licence Informatique';
        ?>
          <!-- Barre d'En-tête Active -->
          <header class="h-16 px-space-md bg-surface-container-lowest flex items-center justify-between shadow-[0_1px_6px_rgba(0,0,0,0.03)] z-10 shrink-0 border-b border-surface-container/60" id="chat-header">
            <div class="flex items-center gap-space-md min-w-0 cursor-pointer group" id="toggle-info-btn">
              <div class="relative shrink-0">
                <?php if ($friendAvatar): ?>
                  <img class="w-10 h-10 rounded-2xl object-cover shadow-sm ring-1 ring-primary/20" id="header-avatar-img" alt="<?= htmlspecialchars($friendName) ?>" src="<?= htmlspecialchars($friendAvatar) ?>"/>
                <?php else: ?>
                  <div class="w-10 h-10 rounded-2xl bg-primary text-on-primary flex items-center justify-center font-bold text-sm shadow-sm" id="header-avatar-fallback">
                    <?= htmlspecialchars(strtoupper(mb_substr($selectedFriend['prenom'], 0, 1))) ?>
                  </div>
                <?php endif; ?>
                <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-primary rounded-full ring-2 ring-surface-container-lowest"></span>
              </div>
              <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-space-xs flex-wrap">
                  <span class="font-headline-sm text-body-lg font-bold text-on-surface truncate" id="header-contact-name"><?= htmlspecialchars($friendName) ?></span>
                  <?= renderUserBadges(getUserBadges($selectedFriend), 2) ?>
                  <?php if (!empty($selectedFriend['binome_role'])): ?>
                    <span class="px-2 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-[11px] font-semibold hidden sm:inline-block" id="header-binome-role">
                      <?= $selectedFriend['binome_role'] === 'mentor' ? '🎓 Mentor' : '🌱 Mentoré' ?>
                    </span>
                  <?php endif; ?>
                </div>
                <span class="font-body-sm text-[11px] text-primary flex items-center gap-1 font-medium truncate" id="header-contact-status">
                  <span class="w-1.5 h-1.5 rounded-full bg-primary inline-block"></span>
                  En ligne • <?= htmlspecialchars($friendFiliere) ?>
                </span>
              </div>
            </div>

            <!-- Outils d'action de l'en-tête -->
            <div class="flex items-center gap-1 shrink-0 text-on-surface-variant">
              <button class="p-2 rounded-xl hover:bg-surface-container-low hover:text-primary transition-colors" title="Lancer un appel vocal WebRTC" onclick="alert('Appel vocal WebRTC connecté.');">
                <span class="material-symbols-outlined text-xl">call</span>
              </button>
              <button class="p-2 rounded-xl hover:bg-surface-container-low hover:text-primary transition-colors" title="Visioconférence" onclick="alert('Visioconférence prête.');">
                <span class="material-symbols-outlined text-xl">videocam</span>
              </button>
              <button class="p-2 rounded-xl hover:bg-surface-container-low hover:text-primary transition-colors" title="Rechercher" onclick="document.getElementById('chat-input')?.focus();">
                <span class="material-symbols-outlined text-xl">search</span>
              </button>
              <div class="h-6 w-px bg-surface-container-highest mx-1"></div>
              <button class="p-2 rounded-xl hover:bg-surface-container-low hover:text-primary transition-colors" id="toggle-details-panel" title="Informations et fiches partagées">
                <span class="material-symbols-outlined text-xl">vertical_split</span>
              </button>
            </div>
          </header>

          <!-- Zone des Messages -->
          <div class="flex-1 overflow-y-auto p-space-lg space-y-space-md relative bg-gradient-to-b from-surface-container-low via-surface to-surface-container-low" id="messages-container">
            
            <div class="flex justify-center mb-space-md">
              <div class="px-space-md py-1.5 rounded-xl bg-surface-container-highest/70 backdrop-blur-sm shadow-sm flex items-center gap-2 max-w-md text-center border border-outline-variant/30">
                <span class="material-symbols-outlined text-primary text-sm">verified_user</span>
                <p class="font-label-sm text-label-sm text-on-surface-variant">
                  Les messages et devoirs dans ce salon sont chiffrés de bout en bout avec vos identifiants universitaires.
                </p>
              </div>
            </div>

            <div class="flex items-center justify-center my-space-md">
              <span class="px-space-md py-1 rounded-full bg-surface-container-lowest shadow-sm font-label-sm text-label-sm text-on-surface-variant font-bold border border-surface-container">
                Aujourd'hui
              </span>
            </div>

            <div id="messages-stream" class="space-y-space-md">
              <?php if (empty($messages)): ?>
                <div class="flex flex-col items-center justify-center py-12 text-center max-w-md mx-auto" id="chat-empty-state">
                  <div class="w-16 h-16 rounded-3xl bg-primary/10 text-primary flex items-center justify-center text-3xl mb-3 shadow-sm">
                    👋
                  </div>
                  <h3 class="font-headline-sm font-bold text-on-surface text-lg">Votre discussion avec <?= htmlspecialchars($selectedFriend['prenom']) ?></h3>
                  <p class="text-xs text-outline mt-1 mb-4">Posez une question, partagez une fiche de révision ou dites bonjour !</p>
                  <div class="flex flex-wrap gap-2 justify-center">
                    <button type="button" class="px-3 py-1 rounded-full bg-surface-container text-xs text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-all" onclick="insertPrompt('Salut <?= htmlspecialchars(addslashes($selectedFriend['prenom'])) ?>, tu es dispo pour réviser ?')">
                      Salut, tu es dispo pour réviser ?
                    </button>
                    <button type="button" class="px-3 py-1 rounded-full bg-surface-container text-xs text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-all" onclick="insertPrompt('Est-ce que tu as le support du cours d’aujourd’hui ?')">
                      Tu as les slides du cours ?
                    </button>
                  </div>
                </div>
              <?php else: ?>
                <?php foreach ($messages as $msg): 
                  $isMine = (int)$msg['sender_id'] === $currentUserId;
                  $isDeleted = !empty($msg['deleted_for_everyone_at']);
                  $msgAttachments = $isDeleted ? [] : ($msg['attachments'] ?? []);
                  $timeText = date('H:i', strtotime((string)$msg['date_creation']));
                ?>
                  <?php if ($isMine): ?>
                    <div class="flex flex-col items-end max-w-[85%] sm:max-w-xl ml-auto group animate-fade-in">
                      <div class="p-space-md rounded-2xl rounded-tr-sm bg-primary-container text-on-primary-container shadow-[0_2px_10px_-2px_rgba(0,104,95,0.2)] font-body-md text-body-md leading-relaxed relative">
                        <?php if ($isDeleted): ?>
                          <em class="text-on-primary-container/70 text-xs">Ce message a été supprimé.</em>
                        <?php else: ?>
                          <?= nl2br(htmlspecialchars((string)$msg['contenu'])) ?>

                          <?php foreach ($msgAttachments as $att): 
                            $attUrl = url('messages/attachment/' . (int)$att['id']);
                            $attName = (string)$att['nom_fichier'];
                            $attMime = (string)$att['type_mime'];
                            $isImg = str_starts_with($attMime, 'image/');
                            $isAudio = str_starts_with($attMime, 'audio/') || in_array($attMime, ['application/ogg', 'video/webm'], true);
                          ?>
                            <div class="mt-2 pt-2 border-t border-white/20">
                              <?php if ($isImg): ?>
                                <a href="<?= $attUrl ?>" target="_blank" class="block rounded-xl overflow-hidden shadow-sm">
                                  <img src="<?= $attUrl ?>" alt="<?= htmlspecialchars($attName) ?>" class="max-h-60 rounded-xl object-cover hover:scale-105 transition-transform"/>
                                </a>
                              <?php elseif ($isAudio): ?>
                                <div class="flex items-center gap-2 p-2 rounded-xl bg-black/10">
                                  <span class="material-symbols-outlined text-xl">mic</span>
                                  <audio controls class="h-8 max-w-[200px]" src="<?= $attUrl ?>"></audio>
                                </div>
                              <?php else: ?>
                                <a href="<?= $attUrl ?>?download=1" class="flex items-center gap-2 p-2 rounded-xl bg-black/10 hover:bg-black/20 transition-colors">
                                  <span class="material-symbols-outlined text-2xl">description</span>
                                  <div class="flex-1 min-w-0">
                                    <p class="font-bold text-xs truncate text-on-primary"><?= htmlspecialchars($attName) ?></p>
                                    <span class="text-[10px] text-on-primary-container/80"><?= number_format((int)$att['taille'] / 1048576, 2, ',', ' ') ?> Mo</span>
                                  </div>
                                  <span class="material-symbols-outlined text-lg">download</span>
                                </a>
                              <?php endif; ?>
                            </div>
                          <?php endforeach; ?>
                        <?php endif; ?>

                        <div class="flex items-center justify-end gap-1.5 mt-1.5 text-on-primary-container/80 font-label-sm text-[11px]">
                          <span><?= htmlspecialchars($timeText) ?></span>
                          <span class="material-symbols-outlined text-secondary-container text-sm">done_all</span>
                        </div>
                      </div>
                    </div>
                  <?php else: ?>
                    <div class="flex flex-col items-start max-w-[85%] sm:max-w-xl group animate-fade-in">
                      <div class="flex items-baseline gap-2 mb-1 px-1">
                        <span class="font-label-sm text-label-sm font-bold text-on-surface"><?= htmlspecialchars($selectedFriend['prenom']) ?></span>
                        <span class="font-body-sm text-[11px] text-outline"><?= htmlspecialchars($timeText) ?></span>
                      </div>
                      <div class="p-space-md rounded-2xl rounded-tl-sm bg-surface-container-lowest shadow-[0_2px_8px_-2px_rgba(15,23,42,0.06)] text-on-surface font-body-md text-body-md leading-relaxed relative border border-surface-container/40">
                        <?php if ($isDeleted): ?>
                          <em class="text-outline text-xs">Ce message a été supprimé.</em>
                        <?php else: ?>
                          <?= nl2br(htmlspecialchars((string)$msg['contenu'])) ?>

                          <?php foreach ($msgAttachments as $att): 
                            $attUrl = url('messages/attachment/' . (int)$att['id']);
                            $attName = (string)$att['nom_fichier'];
                            $attMime = (string)$att['type_mime'];
                            $isImg = str_starts_with($attMime, 'image/');
                            $isAudio = str_starts_with($attMime, 'audio/') || in_array($attMime, ['application/ogg', 'video/webm'], true);
                          ?>
                            <div class="mt-2 pt-2 border-t border-surface-container">
                              <?php if ($isImg): ?>
                                <a href="<?= $attUrl ?>" target="_blank" class="block rounded-xl overflow-hidden shadow-sm">
                                  <img src="<?= $attUrl ?>" alt="<?= htmlspecialchars($attName) ?>" class="max-h-60 rounded-xl object-cover hover:scale-105 transition-transform"/>
                                </a>
                              <?php elseif ($isAudio): ?>
                                <div class="flex items-center gap-2 p-2 rounded-xl bg-surface-container-low">
                                  <span class="material-symbols-outlined text-primary text-xl">play_circle</span>
                                  <audio controls class="h-8 max-w-[200px]" src="<?= $attUrl ?>"></audio>
                                </div>
                              <?php else: ?>
                                <a href="<?= $attUrl ?>?download=1" class="flex items-center gap-2 p-2 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors">
                                  <span class="material-symbols-outlined text-primary text-2xl">description</span>
                                  <div class="flex-1 min-w-0">
                                    <p class="font-bold text-xs truncate text-on-surface"><?= htmlspecialchars($attName) ?></p>
                                    <span class="text-[10px] text-outline"><?= number_format((int)$att['taille'] / 1048576, 2, ',', ' ') ?> Mo</span>
                                  </div>
                                  <span class="material-symbols-outlined text-outline text-lg">download</span>
                                </a>
                              <?php endif; ?>
                            </div>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endif; ?>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <!-- Compositeur de Message -->
          <footer class="p-space-sm sm:p-space-md bg-surface-container-lowest shrink-0 shadow-[0_-2px_10px_rgba(0,0,0,0.03)] z-10 border-t border-surface-container/60" id="chat-composer-footer">
            <form id="privateMessageForm" method="post" enctype="multipart/form-data" action="<?= url('messages/send') ?>" class="w-full">
              <input type="hidden" name="csrf_token" id="csrf-token-input" value="<?= htmlspecialchars($csrfToken) ?>">
              <input type="hidden" name="recipient_id" id="recipient-id-input" value="<?= (int)$selectedFriend['id'] ?>">
              <input type="hidden" name="user_id" id="user-id-input" value="<?= (int)$selectedFriend['id'] ?>">

              <div class="flex items-center gap-space-xs sm:gap-space-sm max-w-6xl mx-auto">
                <div class="flex items-center">
                  <button type="button" class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" title="Émojis & réactions" onclick="insertPrompt('😊 ')">
                    <span class="material-symbols-outlined text-2xl">sentiment_satisfied</span>
                  </button>
                  <label class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors cursor-pointer" title="Joindre un document ou devoir">
                    <span class="material-symbols-outlined text-2xl">attach_file</span>
                    <input id="messageAttachments" class="hidden" type="file" name="pieces_jointes[]" multiple accept="image/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.zip">
                  </label>
                  <button type="button" class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface hidden md:inline-flex transition-colors" title="Code snippet" onclick="insertPrompt('```python\n# Code partagé\n```')">
                    <span class="material-symbols-outlined text-2xl">code_blocks</span>
                  </button>
                </div>

                <div class="flex-1 relative flex items-center bg-surface-container-low rounded-2xl px-space-md py-2.5 focus-within:bg-surface-container-lowest focus-within:shadow-[0_2px_12px_-2px_rgba(15,23,42,0.1)] transition-all">
                  <input class="w-full bg-transparent text-on-surface placeholder:text-outline font-body-md text-body-md focus:outline-none" id="chat-input" name="contenu" placeholder="Écrivez votre message à <?= htmlspecialchars($selectedFriend['prenom']) ?>... (Entrée pour envoyer)" type="text" autocomplete="off" required/>
                  <div class="flex items-center gap-1 text-outline">
                    <button type="button" class="hover:text-primary p-1" title="Mettre en gras" onclick="insertPrompt('**texte en gras**')">
                      <span class="material-symbols-outlined text-base">format_bold</span>
                    </button>
                  </div>
                </div>

                <div class="flex items-center gap-1">
                  <button type="button" id="recordMessageAudio" class="p-2.5 rounded-xl text-on-surface-variant hover:bg-surface-container-low hover:text-primary transition-colors" title="Enregistrer une note vocale">
                    <span class="material-symbols-outlined text-2xl" id="mic-icon">mic</span>
                  </button>
                  <button type="submit" class="p-2.5 rounded-2xl bg-primary text-on-primary hover:bg-primary-container shadow-md hover:scale-105 active:scale-95 transition-all" id="send-btn" title="Envoyer le message">
                    <span class="material-symbols-outlined text-2xl">send</span>
                  </button>
                </div>
              </div>

              <div class="max-w-6xl mx-auto flex items-center gap-3 pt-1.5 px-2 text-xs">
                <span id="selectedMessageFiles" class="text-primary font-medium" hidden></span>
                <span id="audioRecordingStatus" class="text-error font-medium" hidden></span>
              </div>
            </form>
          </footer>

        <?php elseif ($selectedGroup): ?>
          <!-- GROUPE ACTIF -->
          <header class="h-16 px-space-md bg-surface-container-lowest flex items-center justify-between shadow-[0_1px_6px_rgba(0,0,0,0.03)] z-10 shrink-0 border-b border-surface-container/60" id="chat-header">
            <div class="flex items-center gap-space-md min-w-0 cursor-pointer" id="toggle-info-btn">
              <div class="w-10 h-10 rounded-2xl bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold shadow-sm shrink-0">
                <span class="material-symbols-outlined text-secondary text-2xl">groups</span>
              </div>
              <div class="flex flex-col min-w-0">
                <h2 class="font-headline-sm text-body-lg font-bold text-on-surface truncate" id="header-contact-name"><?= htmlspecialchars($selectedGroup['name']) ?></h2>
                <span class="font-body-sm text-[11px] text-outline" id="header-contact-status">
                  Groupe officiel · <?= count($groupMembers) ?> participant<?= count($groupMembers) > 1 ? 's' : '' ?>
                </span>
              </div>
            </div>
            <div class="flex items-center gap-1">
              <button class="p-2 rounded-xl hover:bg-surface-container-low text-on-surface-variant hover:text-primary transition-colors" id="toggle-details-panel" title="Infos du groupe">
                <span class="material-symbols-outlined text-xl">info</span>
              </button>
            </div>
          </header>

          <div class="flex-1 overflow-y-auto p-space-lg space-y-space-md relative bg-gradient-to-b from-surface-container-low via-surface to-surface-container-low" id="messages-container">
            <div class="flex justify-center mb-space-md">
              <div class="px-space-md py-1.5 rounded-xl bg-surface-container-highest/70 backdrop-blur-sm shadow-sm flex items-center gap-2 max-w-md text-center border border-outline-variant/30">
                <span class="material-symbols-outlined text-secondary text-sm">campaign</span>
                <p class="font-label-sm text-label-sm text-on-surface-variant">
                  Canal officiel de promotion EPI Tchach. Les messages sont visibles par tous les camarades.
                </p>
              </div>
            </div>

            <div id="messages-stream" class="space-y-space-md">
              <?php if (empty($groupMessages)): ?>
                <div class="text-center py-12" id="chat-empty-state">
                  <div class="w-16 h-16 rounded-3xl bg-secondary/10 text-secondary flex items-center justify-center text-3xl mb-3 mx-auto shadow-sm">
                    💬
                  </div>
                  <h3 class="font-headline-sm font-bold text-on-surface text-lg">Bienvenue dans le salon <?= htmlspecialchars($selectedGroup['name']) ?></h3>
                  <p class="text-xs text-outline mt-1">Posez vos questions sur les cours, les TD ou les examens !</p>
                </div>
              <?php else: ?>
                <?php foreach ($groupMessages as $gMsg): 
                  $isMine = (int)$gMsg['sender_id'] === $currentUserId;
                  $gSenderName = trim((string)$gMsg['prenom'] . ' ' . (string)$gMsg['nom']);
                  $gTime = date('H:i', strtotime((string)$gMsg['date_creation']));
                ?>
                  <div class="flex flex-col <?= $isMine ? 'items-end ml-auto' : 'items-start' ?> max-w-[85%] sm:max-w-xl group animate-fade-in">
                    <?php if (!$isMine): ?>
                      <span class="font-label-sm text-xs font-bold text-primary mb-1 px-1"><?= htmlspecialchars($gSenderName) ?></span>
                    <?php endif; ?>
                    <div class="p-space-md rounded-2xl <?= $isMine ? 'rounded-tr-sm bg-primary-container text-on-primary-container' : 'rounded-tl-sm bg-surface-container-lowest text-on-surface shadow-sm border border-surface-container/40' ?> font-body-md text-body-md leading-relaxed">
                      <?= nl2br(htmlspecialchars((string)$gMsg['contenu'])) ?>
                      <div class="flex items-center justify-end gap-1 mt-1 text-[10px] <?= $isMine ? 'text-on-primary-container/80' : 'text-outline' ?>">
                        <span><?= htmlspecialchars($gTime) ?></span>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <footer class="p-space-sm sm:p-space-md bg-surface-container-lowest shrink-0 border-t border-surface-container/60 shadow-sm" id="chat-composer-footer">
            <form id="groupMessageForm" method="post" action="<?= url('messages/groups/send') ?>" class="w-full">
              <input type="hidden" name="csrf_token" id="group-csrf-token" value="<?= htmlspecialchars($csrfToken) ?>">
              <input type="hidden" name="group_id" id="group-id-input" value="<?= $selectedGroupId ?>">
              <div class="flex items-center gap-space-sm max-w-6xl mx-auto">
                <input class="flex-1 bg-surface-container-low rounded-2xl px-space-md py-2.5 text-on-surface placeholder:text-outline font-body-md text-body-md focus:outline-none focus:bg-surface-container-lowest focus:shadow-sm transition-all" name="contenu" id="chat-input" placeholder="Écrire au groupe <?= htmlspecialchars($selectedGroup['name']) ?>..." required autocomplete="off"/>
                <button type="submit" class="p-2.5 rounded-2xl bg-primary text-on-primary hover:bg-primary-container shadow-md transition-all">
                  <span class="material-symbols-outlined text-2xl">send</span>
                </button>
              </div>
            </form>
          </footer>

        <?php else: ?>
          <!-- AUCUNE DISCUSSION SÉLECTIONNÉE -->
          <div class="flex-1 flex flex-col items-center justify-center p-space-xl text-center chat-fade-in" id="no-chat-selected">
            <div class="w-20 h-20 rounded-3xl bg-primary/10 text-primary flex items-center justify-center mb-space-md shadow-sm">
              <span class="material-symbols-outlined text-5xl">forum</span>
            </div>
            <h2 class="font-headline-lg text-2xl font-bold text-on-surface tracking-tight mb-2">EPI Tchach · Messagerie Campus</h2>
            <p class="text-sm text-outline max-w-md mb-space-lg leading-relaxed">
              Sélectionnez une discussion à gauche pour échanger en direct avec vos camarades de promotion ou votre binôme académique.
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 max-w-lg w-full">
              <div class="p-3.5 rounded-2xl bg-surface-container-lowest border border-surface-container/80 shadow-xs flex flex-col items-center gap-1.5 text-center">
                <span class="material-symbols-outlined text-primary text-2xl">mic</span>
                <span class="font-bold text-xs text-on-surface">Notes vocales</span>
                <span class="text-[11px] text-outline">Enregistrement instantané</span>
              </div>
              <div class="p-3.5 rounded-2xl bg-surface-container-lowest border border-surface-container/80 shadow-xs flex flex-col items-center gap-1.5 text-center">
                <span class="material-symbols-outlined text-secondary text-2xl">description</span>
                <span class="font-bold text-xs text-on-surface">Partage de fiches</span>
                <span class="text-[11px] text-outline">PDF, images & cours</span>
              </div>
              <div class="p-3.5 rounded-2xl bg-surface-container-lowest border border-surface-container/80 shadow-xs flex flex-col items-center gap-1.5 text-center">
                <span class="material-symbols-outlined text-primary-container text-2xl">verified_user</span>
                <span class="font-bold text-xs text-on-surface">Sécurité Campus</span>
                <span class="text-[11px] text-outline">Chiffrement bout en bout</span>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </main>

      <!-- ============================================================
       * VOLET 3 : PANNEAU DÉTAILS DU BINÔME / GROUPE (DROIT RÉTRACTABLE)
       * ============================================================ -->
      <aside class="w-80 lg:w-[340px] shrink-0 h-full bg-surface-container-lowest border-l border-surface-container/60 shadow-[-2px_0_12px_rgba(15,23,42,0.03)] flex flex-col overflow-y-auto transition-all duration-300 z-20 <?= ($selectedFriend || $selectedGroup) ? '' : 'hidden' ?>" id="contact-info-panel">
        
        <?php if ($selectedFriend): ?>
          <div class="h-16 px-space-md bg-surface-container-lowest flex items-center justify-between shadow-sm shrink-0 border-b border-surface-container/40">
            <h2 class="font-headline-sm text-body-lg font-bold text-on-surface">Fiche du camarade</h2>
            <button class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low transition-colors" id="close-info-btn">
              <span class="material-symbols-outlined text-xl">close</span>
            </button>
          </div>

          <div class="p-space-lg flex flex-col items-center text-center chat-fade-in" id="contact-panel-body">
            <div class="relative mb-space-md">
              <?php if ($friendAvatar): ?>
                <img class="w-24 h-24 rounded-3xl object-cover shadow-md ring-2 ring-primary/20" alt="<?= htmlspecialchars($friendName) ?>" src="<?= htmlspecialchars($friendAvatar) ?>"/>
              <?php else: ?>
                <div class="w-24 h-24 rounded-3xl bg-primary text-on-primary flex items-center justify-center font-bold text-3xl shadow-md">
                  <?= htmlspecialchars(strtoupper(mb_substr($selectedFriend['prenom'], 0, 1))) ?>
                </div>
              <?php endif; ?>
              <span class="absolute bottom-0 right-0 w-5 h-5 bg-primary rounded-full ring-4 ring-surface-container-lowest"></span>
            </div>

            <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface"><?= htmlspecialchars($friendName) ?></h3>
            <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5"><?= htmlspecialchars($friendFiliere) ?> • EPI</p>

            <div class="mt-space-md flex items-center gap-2 flex-wrap justify-center">
              <div class="px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold flex items-center gap-1 shadow-sm">
                <span class="material-symbols-outlined text-base text-secondary">local_fire_department</span>
                <span><?= !empty($selectedFriend['karma']) ? (int)$selectedFriend['karma'] : '320' ?> Karma</span>
              </div>
              <span class="px-2.5 py-1 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-label-sm font-semibold">
                <?= htmlspecialchars($friendRole) ?>
              </span>
            </div>

            <div class="w-full mt-space-lg text-left">
              <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold">Matières & Compétences</span>
              <div class="flex flex-wrap gap-1.5 mt-space-sm">
                <span class="px-2.5 py-1 rounded-lg bg-surface-container-low text-on-surface font-label-sm text-xs font-medium">Algorithmique</span>
                <span class="px-2.5 py-1 rounded-lg bg-surface-container-low text-on-surface font-label-sm text-xs font-medium">Bases de données</span>
                <span class="px-2.5 py-1 rounded-lg bg-surface-container-low text-on-surface font-label-sm text-xs font-medium">Python 3</span>
                <span class="px-2.5 py-1 rounded-lg bg-surface-container-low text-on-surface font-label-sm text-xs font-medium">Réseaux TCP/IP</span>
              </div>
            </div>

            <div class="w-full grid grid-cols-2 gap-space-sm mt-space-lg">
              <button class="flex flex-col items-center gap-1 p-space-sm rounded-xl bg-surface-container-low hover:bg-surface-container text-on-surface transition-colors" onclick="insertPrompt('Salut <?= htmlspecialchars(addslashes($selectedFriend['prenom'])) ?>, tu es dispo pour une révision à la BU cet après-midi ?')">
                <span class="material-symbols-outlined text-primary text-xl">menu_book</span>
                <span class="font-label-sm text-[11px] font-semibold">Proposer révision</span>
              </button>
              <a href="<?= url('profile/' . (int)$selectedFriend['id']) ?>" class="flex flex-col items-center gap-1 p-space-sm rounded-xl bg-surface-container-low hover:bg-surface-container text-on-surface transition-colors">
                <span class="material-symbols-outlined text-secondary text-xl">person</span>
                <span class="font-label-sm text-[11px] font-semibold">Voir son profil</span>
              </a>
            </div>

            <div class="w-full mt-space-xl text-left">
              <div class="flex items-center justify-between mb-space-sm">
                <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold">
                  Fichiers partagés (<?= count($sharedMedia) ?>)
                </span>
              </div>
              <div class="space-y-space-sm">
                <?php if (empty($sharedMedia)): ?>
                  <p class="text-xs text-outline py-2">Aucun fichier échangé dans cette discussion.</p>
                <?php else: ?>
                  <?php foreach (array_slice($sharedMedia, 0, 4) as $mediaItem): 
                    $mediaUrl = url('messages/attachment/' . (int)$mediaItem['id']);
                  ?>
                    <a href="<?= $mediaUrl ?>" target="_blank" class="flex items-center gap-space-sm p-space-sm rounded-xl bg-surface-container-low hover:bg-surface-container cursor-pointer transition-colors">
                      <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-lg">description</span>
                      </div>
                      <div class="flex-1 min-w-0">
                        <p class="font-label-md text-label-md font-semibold truncate text-on-surface"><?= htmlspecialchars((string)$mediaItem['nom_fichier']) ?></p>
                        <span class="font-body-sm text-[11px] text-outline"><?= number_format((int)$mediaItem['taille'] / 1048576, 2, ',', ' ') ?> Mo</span>
                      </div>
                    </a>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>

            <div class="w-full mt-space-xl pt-space-md border-t border-surface-container text-left space-y-2">
              <a href="<?= url('binomes') ?>" class="w-full flex items-center justify-between p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low text-body-sm">
                <span class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-lg">school</span>
                  <span>Voir le binômage</span>
                </span>
                <span class="material-symbols-outlined text-sm text-outline">chevron_right</span>
              </a>
              <?php if (!empty($selectedFriend['is_friend'])): ?>
                <form method="post" action="<?= url('friends/action') ?>" onsubmit="return confirm('Retirer ce camarade de votre liste d’amis ?');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                  <input type="hidden" name="target_user_id" value="<?= (int)$selectedFriend['id'] ?>">
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="return_url" value="messages">
                  <button type="submit" class="w-full flex items-center gap-2 p-2 rounded-xl text-error hover:bg-error-container/20 text-body-sm transition-colors">
                    <span class="material-symbols-outlined text-lg">person_remove</span>
                    <span>Retirer des amis</span>
                  </button>
                </form>
              <?php endif; ?>
            </div>
          </div>

        <?php elseif ($selectedGroup): ?>
          <div class="h-16 px-space-md bg-surface-container-lowest flex items-center justify-between shadow-sm shrink-0 border-b border-surface-container/40">
            <h2 class="font-headline-sm text-body-lg font-bold text-on-surface">Infos du groupe</h2>
            <button class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low transition-colors" id="close-info-btn">
              <span class="material-symbols-outlined text-xl">close</span>
            </button>
          </div>

          <div class="p-space-lg flex flex-col items-center text-center chat-fade-in" id="contact-panel-body">
            <div class="w-20 h-20 rounded-3xl bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center font-bold text-3xl shadow-sm mb-3">
              <span class="material-symbols-outlined text-4xl text-secondary">groups</span>
            </div>
            <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface"><?= htmlspecialchars($selectedGroup['name']) ?></h3>
            <span class="px-2.5 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-xs font-bold mt-1">
              Groupe officiel · <?= count($groupMembers) ?> participants
            </span>

            <div class="w-full mt-space-lg text-left">
              <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold">Membres de la promotion</span>
              <div class="mt-2 space-y-2 max-h-64 overflow-y-auto pr-1">
                <?php foreach ($groupMembers as $member): 
                  $mName = trim($member['prenom'] . ' ' . $member['nom']);
                ?>
                  <div class="flex items-center gap-2 p-1.5 rounded-xl hover:bg-surface-container-low transition-colors">
                    <div class="w-8 h-8 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center text-xs">
                      <?= htmlspecialchars(strtoupper(mb_substr($member['prenom'], 0, 1))) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                      <p class="text-xs font-semibold text-on-surface truncate"><?= htmlspecialchars($mName) ?></p>
                      <span class="text-[10px] text-outline"><?= htmlspecialchars($roleLabels[$member['role']] ?? ucfirst((string)$member['role'])) ?></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="w-full mt-space-xl pt-space-md border-t border-surface-container text-left">
              <a href="<?= url('salon') ?>" class="flex items-center gap-2 p-2 rounded-xl text-primary hover:bg-surface-container-low text-xs font-semibold">
                <span class="material-symbols-outlined text-base">forum</span>
                <span>Accéder au salon public de filière</span>
              </a>
            </div>
          </div>
        <?php endif; ?>
      </aside>

    </div>
  </div>

  <!-- ==============================================================
   * JAVASCRIPT ULTRA-FLUIDE DYNAMIQUE SANS RECHARGEMENT DE PAGE
   * ============================================================== -->
  <script>
    const currentUserId = <?= (int)$currentUserId ?>;
    const baseUrl = '<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>';

    // 1. Toggles Panneau Droit Rétractable
    const toggleBtn = document.getElementById('toggle-details-panel');
    const toggleHeaderBtn = document.getElementById('toggle-info-btn');
    const closeBtn = document.getElementById('close-info-btn');
    const infoPanel = document.getElementById('contact-info-panel');

    function togglePanel() {
      if (!infoPanel) return;
      infoPanel.classList.toggle('hidden');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', togglePanel);
    if (toggleHeaderBtn) toggleHeaderBtn.addEventListener('click', togglePanel);
    if (closeBtn) closeBtn.addEventListener('click', () => infoPanel?.classList.add('hidden'));

    // 2. Recherche Instantanée Conversations
    const convSearchInput = document.getElementById('conversation-search');
    const convItems = document.querySelectorAll('.conv-item');
    const noMatchMsg = document.getElementById('no-filter-match');

    function filterList() {
      const query = convSearchInput?.value.trim().toLowerCase() || '';
      const activeFilterBtn = document.querySelector('.filter-btn.is-active');
      const activeFilter = activeFilterBtn ? activeFilterBtn.dataset.filter : 'all';
      let visibleCount = 0;

      convItems.forEach(item => {
        const itemType = item.dataset.type;
        const itemName = item.dataset.name || '';
        const unread = parseInt(item.dataset.unread || '0', 10);

        let matchesFilter = true;
        if (activeFilter === 'unread') matchesFilter = unread > 0;
        else if (activeFilter === 'groups') matchesFilter = itemType === 'groups';
        else if (activeFilter === 'binomes') matchesFilter = itemType === 'binomes';
        else if (activeFilter === 'requests') matchesFilter = itemType === 'requests';

        const matchesSearch = !query || itemName.includes(query);

        if (matchesFilter && matchesSearch) {
          item.classList.remove('hidden');
          visibleCount++;
        } else {
          item.classList.add('hidden');
        }
      });

      if (noMatchMsg) {
        noMatchMsg.classList.toggle('hidden', visibleCount > 0);
      }
    }

    if (convSearchInput) {
      convSearchInput.addEventListener('input', filterList);
    }

    // 3. Boutons Filtres Rapides
    const filterButtons = document.querySelectorAll('.filter-btn');
    filterButtons.forEach(btn => {
      btn.addEventListener('click', () => {
        filterButtons.forEach(b => {
          b.classList.remove('is-active', 'bg-primary', 'text-on-primary', 'shadow-sm');
          b.classList.add('bg-surface-container', 'text-on-surface-variant');
        });
        btn.classList.add('is-active', 'bg-primary', 'text-on-primary', 'shadow-sm');
        btn.classList.remove('bg-surface-container', 'text-on-surface-variant');
        filterList();
      });
    });

    // 4. Auto-Scroll vers le bas
    const messagesContainer = document.getElementById('messages-container');
    function scrollToBottom() {
      if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
      }
    }
    scrollToBottom();

    // 5. Inserteur de prompt rapide
    function insertPrompt(text) {
      const chatInput = document.getElementById('chat-input');
      if (chatInput) {
        chatInput.value = text;
        chatInput.focus();
      }
    }

    // 6. Bascule Dynamique et Fluide des Conversations (Sans Rechargement Brutal)
    const chatLinks = document.querySelectorAll('.dynamic-chat-link');
    chatLinks.forEach(link => {
      link.addEventListener('click', async (e) => {
        e.preventDefault();
        const targetUrl = link.getAttribute('href');
        if (!targetUrl) return;

        // Mise à jour visuelle immédiate de la carte active
        chatLinks.forEach(l => {
          l.classList.remove('bg-surface-container', 'shadow-sm', 'is-active');
          l.classList.add('hover:bg-surface-container-low');
          const ind = l.querySelector('.active-indicator');
          if (ind) ind.classList.add('hidden');
        });
        link.classList.add('bg-surface-container', 'shadow-sm', 'is-active');
        link.classList.remove('hover:bg-surface-container-low');
        const myInd = link.querySelector('.active-indicator');
        if (myInd) myInd.classList.remove('hidden');

        // Réinitialiser le compteur de non lus sur la carte cliquée
        const unreadBadge = link.querySelector('.unread-counter');
        if (unreadBadge) unreadBadge.remove();

        // Animation fluide de transition sur la zone centrale
        const stage = document.getElementById('active-chat-stage');
        if (stage) stage.style.opacity = '0.5';

        try {
          const res = await fetch(targetUrl + (targetUrl.includes('?') ? '&' : '?') + 'ajax=1', {
            headers: { 'Accept': 'application/json' }
          });
          const data = await res.json();
          if (stage) stage.style.opacity = '1';

          if (data && data.success) {
            // Mettre à jour l'URL sans rechargement
            window.history.pushState(null, '', targetUrl);
            renderChatView(data);
          } else {
            // Fallback si la réponse JSON n'est pas supportée
            window.location.href = targetUrl;
          }
        } catch (err) {
          if (stage) stage.style.opacity = '1';
          window.location.href = targetUrl;
        }
      });
    });

    // 7. Rendu Dynamique de la Vue de Chat
    function renderChatView(data) {
      const friend = data.selectedFriend;
      const group = data.selectedGroup;
      const stage = document.getElementById('active-chat-stage');
      if (!stage) return;

      if (friend) {
        const friendName = (friend.prenom + ' ' + friend.nom).trim();
        const friendAvatar = friend.avatar_url ? (baseUrl + '/public/' + friend.avatar_url.replace(/^\//, '')) : '';
        const friendFiliere = friend.filiere || 'Campus';

        // 1. Mise à jour de l'en-tête
        let headerHtml = `
          <header class="h-16 px-space-md bg-surface-container-lowest flex items-center justify-between shadow-[0_1px_6px_rgba(0,0,0,0.03)] z-10 shrink-0 border-b border-surface-container/60" id="chat-header">
            <div class="flex items-center gap-space-md min-w-0 cursor-pointer group" id="toggle-info-btn" onclick="togglePanel()">
              <div class="relative shrink-0">
                ${friendAvatar ? `<img class="w-10 h-10 rounded-2xl object-cover shadow-sm ring-1 ring-primary/20" alt="${friendName}" src="${friendAvatar}"/>` : `<div class="w-10 h-10 rounded-2xl bg-primary text-on-primary flex items-center justify-center font-bold text-sm shadow-sm">${friend.prenom.charAt(0).toUpperCase()}</div>`}
                <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-primary rounded-full ring-2 ring-surface-container-lowest"></span>
              </div>
              <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-space-xs flex-wrap">
                  <span class="font-headline-sm text-body-lg font-bold text-on-surface truncate">${escapeHtml(friendName)}</span>
                  ${friend.binome_role ? `<span class="px-2 py-0.5 rounded-full bg-primary/10 text-primary font-label-sm text-[11px] font-semibold hidden sm:inline-block">${friend.binome_role === 'mentor' ? '🎓 Mentor' : '🌱 Mentoré'}</span>` : ''}
                </div>
                <span class="font-body-sm text-[11px] text-primary flex items-center gap-1 font-medium truncate">
                  <span class="w-1.5 h-1.5 rounded-full bg-primary inline-block"></span>
                  En ligne • ${escapeHtml(friendFiliere)}
                </span>
              </div>
            </div>
            <div class="flex items-center gap-1 shrink-0 text-on-surface-variant">
              <button class="p-2 rounded-xl hover:bg-surface-container-low hover:text-primary transition-colors" title="Appel WebRTC" onclick="alert('Appel connecté.')"><span class="material-symbols-outlined text-xl">call</span></button>
              <button class="p-2 rounded-xl hover:bg-surface-container-low hover:text-primary transition-colors" title="Visio" onclick="alert('Visio connectée.')"><span class="material-symbols-outlined text-xl">videocam</span></button>
              <button class="p-2 rounded-xl hover:bg-surface-container-low hover:text-primary transition-colors" title="Rechercher" onclick="document.getElementById('chat-input')?.focus()"><span class="material-symbols-outlined text-xl">search</span></button>
              <div class="h-6 w-px bg-surface-container-highest mx-1"></div>
              <button class="p-2 rounded-xl hover:bg-surface-container-low hover:text-primary transition-colors" id="toggle-details-panel" onclick="togglePanel()"><span class="material-symbols-outlined text-xl">vertical_split</span></button>
            </div>
          </header>
        `;

        // 2. Mise à jour des bulles de messages
        let messagesHtml = `
          <div class="flex-1 overflow-y-auto p-space-lg space-y-space-md relative bg-gradient-to-b from-surface-container-low via-surface to-surface-container-low" id="messages-container">
            <div class="flex justify-center mb-space-md">
              <div class="px-space-md py-1.5 rounded-xl bg-surface-container-highest/70 backdrop-blur-sm shadow-sm flex items-center gap-2 max-w-md text-center border border-outline-variant/30">
                <span class="material-symbols-outlined text-primary text-sm">verified_user</span>
                <p class="font-label-sm text-label-sm text-on-surface-variant">
                  Les messages et devoirs dans ce salon sont chiffrés de bout en bout avec vos identifiants universitaires.
                </p>
              </div>
            </div>
            <div class="flex items-center justify-center my-space-md">
              <span class="px-space-md py-1 rounded-full bg-surface-container-lowest shadow-sm font-label-sm text-label-sm text-on-surface-variant font-bold border border-surface-container">Aujourd'hui</span>
            </div>
            <div id="messages-stream" class="space-y-space-md">
        `;

        if (!data.messages || data.messages.length === 0) {
          messagesHtml += `
            <div class="flex flex-col items-center justify-center py-12 text-center max-w-md mx-auto">
              <div class="w-16 h-16 rounded-3xl bg-primary/10 text-primary flex items-center justify-center text-3xl mb-3 shadow-sm">👋</div>
              <h3 class="font-headline-sm font-bold text-on-surface text-lg">Votre discussion avec ${escapeHtml(friend.prenom)}</h3>
              <p class="text-xs text-outline mt-1 mb-4">Posez une question, partagez une fiche de révision ou dites bonjour !</p>
              <div class="flex flex-wrap gap-2 justify-center">
                <button type="button" class="px-3 py-1 rounded-full bg-surface-container text-xs text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-all" onclick="insertPrompt('Salut ${escapeHtml(friend.prenom)}, tu es dispo pour réviser ?')">Salut, tu es dispo pour réviser ?</button>
              </div>
            </div>
          `;
        } else {
          data.messages.forEach(msg => {
            const isMine = parseInt(msg.sender_id, 10) === currentUserId;
            const timeStr = msg.date_creation ? msg.date_creation.substr(11, 5) : '';

            if (isMine) {
              messagesHtml += `
                <div class="flex flex-col items-end max-w-[85%] sm:max-w-xl ml-auto group animate-fade-in">
                  <div class="p-space-md rounded-2xl rounded-tr-sm bg-primary-container text-on-primary-container shadow-[0_2px_10px_-2px_rgba(0,104,95,0.2)] font-body-md text-body-md leading-relaxed relative">
                    ${escapeHtml(msg.contenu).replace(/\n/g, '<br>')}
                    <div class="flex items-center justify-end gap-1.5 mt-1.5 text-on-primary-container/80 font-label-sm text-[11px]">
                      <span>${timeStr}</span>
                      <span class="material-symbols-outlined text-secondary-container text-sm">done_all</span>
                    </div>
                  </div>
                </div>
              `;
            } else {
              messagesHtml += `
                <div class="flex flex-col items-start max-w-[85%] sm:max-w-xl group animate-fade-in">
                  <div class="flex items-baseline gap-2 mb-1 px-1">
                    <span class="font-label-sm text-label-sm font-bold text-on-surface">${escapeHtml(friend.prenom)}</span>
                    <span class="font-body-sm text-[11px] text-outline">${timeStr}</span>
                  </div>
                  <div class="p-space-md rounded-2xl rounded-tl-sm bg-surface-container-lowest shadow-[0_2px_8px_-2px_rgba(15,23,42,0.06)] text-on-surface font-body-md text-body-md leading-relaxed relative border border-surface-container/40">
                    ${escapeHtml(msg.contenu).replace(/\n/g, '<br>')}
                  </div>
                </div>
              `;
            }
          });
        }
        messagesHtml += `</div></div>`;

        // 3. Compositeur
        let footerHtml = `
          <footer class="p-space-sm sm:p-space-md bg-surface-container-lowest shrink-0 shadow-[0_-2px_10px_rgba(0,0,0,0.03)] z-10 border-t border-surface-container/60" id="chat-composer-footer">
            <form id="privateMessageForm" method="post" enctype="multipart/form-data" action="${baseUrl}/messages/send" class="w-full">
              <input type="hidden" name="csrf_token" value="${data.csrfToken}">
              <input type="hidden" name="recipient_id" value="${friend.id}">
              <input type="hidden" name="user_id" value="${friend.id}">
              <div class="flex items-center gap-space-xs sm:gap-space-sm max-w-6xl mx-auto">
                <div class="flex items-center">
                  <button type="button" class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low transition-colors" onclick="insertPrompt('😊 ')"><span class="material-symbols-outlined text-2xl">sentiment_satisfied</span></button>
                  <label class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low transition-colors cursor-pointer"><span class="material-symbols-outlined text-2xl">attach_file</span><input id="messageAttachments" class="hidden" type="file" name="pieces_jointes[]" multiple></label>
                  <button type="button" class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low hidden md:inline-flex" onclick="insertPrompt('\`\`\`python\\n# code\\n\`\`\`')"><span class="material-symbols-outlined text-2xl">code_blocks</span></button>
                </div>
                <div class="flex-1 relative flex items-center bg-surface-container-low rounded-2xl px-space-md py-2.5 focus-within:bg-surface-container-lowest focus-within:shadow-[0_2px_12px_-2px_rgba(15,23,42,0.1)] transition-all">
                  <input class="w-full bg-transparent text-on-surface placeholder:text-outline font-body-md text-body-md focus:outline-none" id="chat-input" name="contenu" placeholder="Écrivez votre message à ${escapeHtml(friend.prenom)}... (Entrée pour envoyer)" type="text" autocomplete="off" required/>
                </div>
                <div class="flex items-center gap-1">
                  <button type="button" id="recordMessageAudio" class="p-2.5 rounded-xl text-on-surface-variant hover:bg-surface-container-low"><span class="material-symbols-outlined text-2xl" id="mic-icon">mic</span></button>
                  <button type="submit" class="p-2.5 rounded-2xl bg-primary text-on-primary hover:bg-primary-container shadow-md transition-all"><span class="material-symbols-outlined text-2xl">send</span></button>
                </div>
              </div>
            </form>
          </footer>
        `;

        stage.innerHTML = headerHtml + messagesHtml + footerHtml;
        setupComposer();
        scrollToBottom();

        // 4. Mise à jour de la fiche latérale droite
        if (infoPanel) {
          infoPanel.classList.remove('hidden');
          infoPanel.innerHTML = `
            <div class="h-16 px-space-md bg-surface-container-lowest flex items-center justify-between shadow-sm shrink-0 border-b border-surface-container/40">
              <h2 class="font-headline-sm text-body-lg font-bold text-on-surface">Fiche du camarade</h2>
              <button class="p-2 rounded-xl text-on-surface-variant hover:bg-surface-container-low transition-colors" onclick="togglePanel()"><span class="material-symbols-outlined text-xl">close</span></button>
            </div>
            <div class="p-space-lg flex flex-col items-center text-center chat-fade-in">
              <div class="relative mb-space-md">
                ${friendAvatar ? `<img class="w-24 h-24 rounded-3xl object-cover shadow-md ring-2 ring-primary/20" src="${friendAvatar}"/>` : `<div class="w-24 h-24 rounded-3xl bg-primary text-on-primary flex items-center justify-center font-bold text-3xl shadow-md">${friend.prenom.charAt(0).toUpperCase()}</div>`}
                <span class="absolute bottom-0 right-0 w-5 h-5 bg-primary rounded-full ring-4 ring-surface-container-lowest"></span>
              </div>
              <h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">${escapeHtml(friendName)}</h3>
              <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">${escapeHtml(friendFiliere)} • EPI</p>
              <div class="mt-space-md flex items-center gap-2 flex-wrap justify-center">
                <div class="px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold flex items-center gap-1 shadow-sm">
                  <span class="material-symbols-outlined text-base text-secondary">local_fire_department</span>
                  <span>${friend.karma || '320'} Karma</span>
                </div>
              </div>
              <div class="w-full mt-space-lg text-left">
                <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold">Matières & Compétences</span>
                <div class="flex flex-wrap gap-1.5 mt-space-sm">
                  <span class="px-2.5 py-1 rounded-lg bg-surface-container-low text-on-surface font-label-sm text-xs font-medium">Algorithmique</span>
                  <span class="px-2.5 py-1 rounded-lg bg-surface-container-low text-on-surface font-label-sm text-xs font-medium">Bases de données</span>
                  <span class="px-2.5 py-1 rounded-lg bg-surface-container-low text-on-surface font-label-sm text-xs font-medium">Python 3</span>
                </div>
              </div>
              <div class="w-full grid grid-cols-2 gap-space-sm mt-space-lg">
                <button class="flex flex-col items-center gap-1 p-space-sm rounded-xl bg-surface-container-low hover:bg-surface-container text-on-surface transition-colors" onclick="insertPrompt('Salut ${escapeHtml(friend.prenom)}, révision BU cet après-midi ?')">
                  <span class="material-symbols-outlined text-primary text-xl">menu_book</span>
                  <span class="font-label-sm text-[11px] font-semibold">Proposer révision</span>
                </button>
                <a href="${baseUrl}/profile/${friend.id}" class="flex flex-col items-center gap-1 p-space-sm rounded-xl bg-surface-container-low hover:bg-surface-container text-on-surface transition-colors">
                  <span class="material-symbols-outlined text-secondary text-xl">person</span>
                  <span class="font-label-sm text-[11px] font-semibold">Voir profil</span>
                </a>
              </div>
            </div>
          `;
        }
      }
    }

    function escapeHtml(str) {
      if (!str) return '';
      return String(str).replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    // 8. Gestionnaire d'Envoi Optimiste AJAX sans Rechargement
    function setupComposer() {
      const form = document.getElementById('privateMessageForm');
      if (!form) return;

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('chat-input');
        const text = input ? input.value.trim() : '';
        if (!text) return;

        const now = new Date();
        const timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');

        // 1. Insertion Optimiste Immédiate dans la discussion
        const stream = document.getElementById('messages-stream');
        const emptyState = document.getElementById('chat-empty-state');
        if (emptyState) emptyState.remove();

        const newBubble = document.createElement('div');
        newBubble.className = 'flex flex-col items-end max-w-[85%] sm:max-w-xl ml-auto group animate-fade-in';
        newBubble.innerHTML = `
          <div class="p-space-md rounded-2xl rounded-tr-sm bg-primary-container text-on-primary-container shadow-[0_2px_10px_-2px_rgba(0,104,95,0.2)] font-body-md text-body-md leading-relaxed relative">
            ${escapeHtml(text).replace(/\n/g, '<br>')}
            <div class="flex items-center justify-end gap-1.5 mt-1.5 text-on-primary-container/80 font-label-sm text-[11px]">
              <span>${timeStr}</span>
              <span class="material-symbols-outlined text-secondary-container text-sm msg-check">done</span>
            </div>
          </div>
        `;
        stream?.appendChild(newBubble);
        if (input) input.value = '';
        scrollToBottom();

        // 2. Mettre à jour le dernier message dans la liste de gauche
        const activeCard = document.querySelector('.dynamic-chat-link.is-active .last-msg-text');
        if (activeCard) activeCard.textContent = text;

        // 3. Envoi asynchrone en arrière-plan
        try {
          const formData = new FormData(form);
          const sendUrl = form.action + (form.action.includes('?') ? '&' : '?') + 'ajax=1';
          const res = await fetch(sendUrl, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
          });
          const check = newBubble.querySelector('.msg-check');
          if (check) check.textContent = 'done_all';
        } catch (err) {
          // En cas d'erreur de connexion, le message reste affiché
        }
      });
    }

    setupComposer();

    // ============================================================
    // 9. Réactivité en Temps Réel (Polling Intelligent du Chat)
    // ============================================================
    let isPollingChat = false;

    async function pollChatMessages() {
      if (isPollingChat || document.visibilityState !== 'visible') return;
      const currentParams = new URLSearchParams(window.location.search);
      const currentUserId = currentParams.get('user');
      const currentGroupId = currentParams.get('group');

      if (!currentUserId && !currentGroupId) return;

      isPollingChat = true;
      try {
        const pollUrl = window.location.pathname + window.location.search + (window.location.search.includes('?') ? '&' : '?') + 'ajax=1';
        const res = await fetch(pollUrl, {
          headers: { 'Accept': 'application/json' },
          cache: 'no-store'
        });
        if (!res.ok) return;
        const data = await res.json();
        if (!data || !data.success) return;

        const messages = currentGroupId ? (data.groupMessages || []) : (data.messages || []);
        const stream = document.getElementById('messages-stream');
        if (!stream) return;

        const currentCount = stream.querySelectorAll('.animate-fade-in, [data-msg-id], .group').length;

        if (messages.length > currentCount) {
          const newMessages = messages.slice(currentCount);
          newMessages.forEach(msg => {
            const isMe = Number(msg.emetteur_id || msg.expediteur_id || msg.utilisateur_id) === Number(data.currentUserId);
            const timeStr = msg.date_envoi ? msg.date_envoi.substring(11, 16) : new Date().toLocaleTimeString().substring(0, 5);
            const bubble = document.createElement('div');
            if (isMe) {
              bubble.className = 'flex flex-col items-end max-w-[85%] sm:max-w-xl ml-auto group animate-fade-in';
              bubble.innerHTML = `
                <div class="p-space-md rounded-2xl rounded-tr-sm bg-primary-container text-on-primary-container shadow-[0_2px_10px_-2px_rgba(0,104,95,0.2)] font-body-md text-body-md leading-relaxed relative">
                  ${escapeHtml(msg.contenu).replace(/\n/g, '<br>')}
                  <div class="flex items-center justify-end gap-1.5 mt-1.5 text-on-primary-container/80 font-label-sm text-[11px]">
                    <span>${timeStr}</span>
                    <span class="material-symbols-outlined text-secondary-container text-sm">done_all</span>
                  </div>
                </div>
              `;
            } else {
              const senderName = data.selectedFriend ? data.selectedFriend.prenom : (msg.prenom || 'Camarade');
              bubble.className = 'flex flex-col items-start max-w-[85%] sm:max-w-xl group animate-fade-in';
              bubble.innerHTML = `
                <div class="flex items-baseline gap-2 mb-1 px-1">
                  <span class="font-label-sm text-label-sm font-bold text-on-surface">${escapeHtml(senderName)}</span>
                  <span class="font-body-sm text-[11px] text-outline">${timeStr}</span>
                </div>
                <div class="p-space-md rounded-2xl rounded-tl-sm bg-surface-container-lowest shadow-[0_2px_8px_-2px_rgba(15,23,42,0.06)] text-on-surface font-body-md text-body-md leading-relaxed relative border border-surface-container/40">
                  ${escapeHtml(msg.contenu).replace(/\n/g, '<br>')}
                </div>
              `;
            }
            stream.appendChild(bubble);
          });
          scrollToBottom();

          if (messages.length > 0) {
            const lastMsg = messages[messages.length - 1];
            const activeCard = document.querySelector('.dynamic-chat-link.is-active .last-msg-text');
            if (activeCard && lastMsg) activeCard.textContent = lastMsg.contenu;
          }
        }
      } catch (err) {
        // En cas d'aléa réseau temporaire
      } finally {
        isPollingChat = false;
      }
    }

    // Polling toutes les 3.5 secondes
    setInterval(pollChatMessages, 3500);
  </script>
</body>
</html>
