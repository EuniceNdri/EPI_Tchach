<?php
/**
 * resources/views/smartphone/messages/index.php
 * Vue mobile dédiée pour la messagerie instantanée (style WhatsApp / Telegram mobile).
 */
$pageBase = $pageBase ?? ($baseUrl ?? '');
$base = is_string($pageBase) ? $pageBase : '';
$pageAsset = $pageAsset ?? ($assetBase ?? ($base . '/public/assets'));
$asset = is_string($pageAsset) ? $pageAsset : ($base . '/public/assets');
$friends = is_array($friends ?? null) ? $friends : [];
$groups = is_array($groups ?? null) ? $groups : [];
$groupMembers = is_array($groupMembers ?? null) ? $groupMembers : [];
$messages = is_array($messages ?? null) ? $messages : [];
$selectedFriend = is_array($selectedFriend ?? null) ? $selectedFriend : null;
$selectedGroup = is_array($selectedGroup ?? null) ? $selectedGroup : null;
$selectedId = isset($selectedFriend['id']) ? (int)$selectedFriend['id'] : null;
$selectedGroupId = isset($selectedGroup['id']) ? (int)$selectedGroup['id'] : null;
$csrfToken = is_string($csrfToken ?? null) ? $csrfToken : '';
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$unreadMessagesCount = max(0, (int)($unreadMessagesCount ?? 0));

$hasActiveChat = ($selectedFriend !== null || $selectedGroup !== null);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
  <title><?= $hasActiveChat ? ($selectedGroup ? htmlspecialchars($selectedGroup['name']) : htmlspecialchars(trim($selectedFriend['prenom'] . ' ' . $selectedFriend['nom']))) : 'Messagerie' ?> · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($asset) ?>/images/logo_epi.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/community-shell.css">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/smartphone/app-shell.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/desktop/messages.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($asset) ?>/css/feedback.css">
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
  <style>
    body.mobile-messages-page {
      padding-top: <?= $hasActiveChat ? '56px' : 'calc(var(--mobile-topbar-height) + var(--safe-top))' ?>;
      padding-bottom: <?= $hasActiveChat ? '70px' : 'calc(var(--mobile-nav-height) + var(--safe-bottom))' ?>;
      background: var(--community-bg, #f8fafc);
    }
    .mobile-chat-bubble {
      max-width: 82%;
      padding: 0.65rem 0.95rem;
      border-radius: 16px;
      font-size: 0.9rem;
      line-height: 1.4;
      margin-bottom: 0.5rem;
      word-break: break-word;
    }
    .mobile-chat-bubble.mine {
      margin-left: auto;
      background: #00685f;
      color: #ffffff;
      border-bottom-right-radius: 4px;
    }
    .mobile-chat-bubble.other {
      margin-right: auto;
      background: var(--community-surface, #ffffff);
      color: var(--community-text, #0f172a);
      border: 1px solid var(--community-line, #e2e8f0);
      border-bottom-left-radius: 4px;
    }
    .mobile-msg-time {
      font-size: 0.65rem;
      opacity: 0.75;
      text-align: right;
      margin-top: 2px;
    }
  </style>
</head>
<body class="mobile-app mobile-messages-page community-shell" data-base-url="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>">
  <?php include ROOT_PATH . '/resources/views/partials/feedback-toast.php'; ?>

  <?php if (!$hasActiveChat): ?>
    <!-- ==================== VUE 1 : LISTE DES CONVERSATIONS ==================== -->
    <header class="mobile-topbar">
      <div style="display:flex; align-items:center; gap:0.5rem;">
        <span style="font-family:'Plus Jakarta Sans', sans-serif; font-weight:800; font-size:1.15rem; color:#00685f;">Discussions</span>
        <?php if ($unreadMessagesCount > 0): ?>
          <span style="background:#00685f; color:#fff; font-size:0.75rem; font-weight:800; padding:1px 7px; border-radius:999px;"><?= $unreadMessagesCount ?></span>
        <?php endif; ?>
      </div>
      <a href="<?= htmlspecialchars($base) ?>/friends" class="mobile-icon-btn" aria-label="Nouveau message">
        <span class="material-symbols-outlined" style="font-size:20px;">edit_square</span>
      </a>
    </header>

    <main style="padding:0.75rem 0.75rem 2rem;">
      <!-- Groupes et Salons de discussion -->
      <?php if (!empty($groups)): ?>
        <div style="font-size:0.72rem; font-weight:800; text-transform:uppercase; color:#94a3b8; letter-spacing:0.05em; margin:0.5rem 0.5rem 0.35rem;">
          Groupes de zone
        </div>
        <div style="background:var(--community-surface, #fff); border-radius:16px; border:1px solid var(--community-line, #e2e8f0); overflow:hidden; margin-bottom:1rem;">
          <?php foreach ($groups as $g): ?>
            <a href="<?= htmlspecialchars($base) ?>/messages?group=<?= (int)$g['id'] ?>" style="display:flex; align-items:center; gap:0.75rem; padding:0.85rem 1rem; text-decoration:none; color:inherit; border-bottom:1px solid var(--community-line, #f1f5f9);">
              <div style="width:42px; height:42px; border-radius:12px; background:rgba(0,104,95,0.1); color:#00685f; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <span class="material-symbols-outlined">groups</span>
              </div>
              <div style="flex:1; min-width:0;">
                <div style="font-weight:700; font-size:0.9rem; color:var(--community-text, #0f172a); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                  <?= htmlspecialchars($g['name']) ?>
                </div>
                <div style="font-size:0.75rem; color:#64748b;"><?= (int)($g['member_count'] ?? 0) ?> membres</div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Contacts & Discussions directes -->
      <div style="font-size:0.72rem; font-weight:800; text-transform:uppercase; color:#94a3b8; letter-spacing:0.05em; margin:0.5rem 0.5rem 0.35rem;">
        Messages directs (<?= count($friends) ?>)
      </div>
      <div style="background:var(--community-surface, #fff); border-radius:16px; border:1px solid var(--community-line, #e2e8f0); overflow:hidden;">
        <?php if (empty($friends)): ?>
          <div style="padding:2.5rem 1rem; text-align:center; color:#94a3b8;">
            <span class="material-symbols-outlined" style="font-size:36px; margin-bottom:0.5rem;">chat_bubble_outline</span>
            <p style="margin:0; font-size:0.85rem;">Aucune conversation en cours.<br>Ajoutez des amis ou démarrez un binômage pour discuter !</p>
          </div>
        <?php endif; ?>

        <?php foreach ($friends as $f):
          $fName = trim($f['prenom'] . ' ' . $f['nom']);
          $fAvatar = !empty($f['avatar_url']) ? (string)$f['avatar_url'] : null;
          $fUnread = (int)($f['unread_count'] ?? 0);
        ?>
          <a href="<?= htmlspecialchars($base) ?>/messages?user=<?= (int)$f['id'] ?>" style="display:flex; align-items:center; gap:0.75rem; padding:0.85rem 1rem; text-decoration:none; color:inherit; border-bottom:1px solid var(--community-line, #f1f5f9);">
            <?= renderAvatar($f['prenom'], $f['nom'], $fAvatar, 44, true) ?>
            <div style="flex:1; min-width:0;">
              <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:2px;">
                <div style="display:flex; align-items:center; gap:4px; overflow:hidden;">
                  <strong style="font-size:0.9rem; color:var(--community-text, #0f172a); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($fName) ?></strong>
                  <?= renderUserBadges(getUserBadges($f), 1) ?>
                </div>
                <?php if (!empty($f['last_message_date'])): ?>
                  <span style="font-size:0.7rem; color:#94a3b8;"><?= htmlspecialchars(date('H:i', strtotime($f['last_message_date']))) ?></span>
                <?php endif; ?>
              </div>
              <div style="display:flex; align-items:center; justify-content:space-between;">
                <span style="font-size:0.8rem; color:#64748b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:80%;">
                  <?= !empty($f['last_message']) ? htmlspecialchars($f['last_message']) : 'Démarrer la discussion...' ?>
                </span>
                <?php if ($fUnread > 0): ?>
                  <span style="background:#00685f; color:#fff; font-size:0.68rem; font-weight:800; min-width:18px; height:18px; border-radius:999px; display:flex; align-items:center; justify-content:center; padding:0 4px;"><?= $fUnread ?></span>
                <?php endif; ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </main>

    <!-- Bottom Navigation Bar Mobile -->
    <?php include ROOT_PATH . '/resources/views/smartphone/partials/mobile-nav.php'; ?>

  <?php else: ?>
    <!-- ==================== VUE 2 : CONVERSATION ACTIVE ==================== -->
    <header class="mobile-topbar" style="height:56px;">
      <div style="display:flex; align-items:center; gap:0.5rem; flex:1; min-width:0;">
        <a href="<?= htmlspecialchars($base) ?>/messages" class="mobile-icon-btn" style="width:34px; height:34px;" aria-label="Retour aux discussions">
          <span class="material-symbols-outlined">arrow_back</span>
        </a>
        
        <?php if ($selectedFriend): ?>
          <?= renderAvatar($selectedFriend['prenom'], $selectedFriend['nom'], (string)($selectedFriend['avatar_url'] ?? null), 36) ?>
          <div style="flex:1; min-width:0;" id="contactHeaderToggle">
            <div style="display:flex; align-items:center; gap:4px;">
              <strong style="font-size:0.9rem; color:var(--community-text, #0f172a); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars(trim($selectedFriend['prenom'] . ' ' . $selectedFriend['nom'])) ?></strong>
              <?= renderUserBadges(getUserBadges($selectedFriend), 1) ?>
            </div>
            <span style="font-size:0.7rem; color:#10b981;">● En ligne</span>
          </div>
        <?php elseif ($selectedGroup): ?>
          <div style="width:36px; height:36px; border-radius:10px; background:rgba(0,104,95,0.1); color:#00685f; display:flex; align-items:center; justify-content:center;">
            <span class="material-symbols-outlined" style="font-size:20px;">groups</span>
          </div>
          <div style="flex:1; min-width:0;" id="groupHeaderToggle">
            <strong style="font-size:0.9rem; color:var(--community-text, #0f172a); display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($selectedGroup['name']) ?></strong>
            <span style="font-size:0.7rem; color:#64748b;"><?= count($groupMembers) ?> participants</span>
          </div>
        <?php endif; ?>
      </div>
    </header>

    <!-- Fil des messages -->
    <main id="chatMessages" style="padding:1rem 0.75rem; display:flex; flex-direction:column;">
      <?php if (empty($messages)): ?>
        <div style="margin:auto; text-align:center; padding:3rem 1rem; color:#94a3b8;">
          <span class="material-symbols-outlined" style="font-size:40px; margin-bottom:0.5rem;">waving_hand</span>
          <p style="margin:0; font-size:0.85rem;">Dites bonjour pour démarrer la discussion !</p>
        </div>
      <?php endif; ?>

      <?php foreach ($messages as $msg):
        $isMe = ((int)$msg['expediteur_id'] === $currentUserId);
      ?>
        <div class="mobile-chat-bubble <?= $isMe ? 'mine' : 'other' ?>">
          <?php if (!$isMe && $selectedGroup): ?>
            <div style="font-size:0.72rem; font-weight:800; color:#00685f; margin-bottom:2px;">
              <?= htmlspecialchars($msg['prenom'] . ' ' . $msg['nom']) ?>
            </div>
          <?php endif; ?>
          <div><?= nl2br(htmlspecialchars((string)$msg['contenu'], ENT_QUOTES, 'UTF-8')) ?></div>
          <div class="mobile-msg-time">
            <?= htmlspecialchars(date('H:i', strtotime((string)$msg['date_creation']))) ?>
            <?php if ($isMe): ?> ✓✓<?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </main>

    <!-- Compositeur de message fixé en bas -->
    <div style="position:fixed; bottom:0; left:0; right:0; background:var(--community-surface, #ffffff); border-top:1px solid var(--community-line, #e2e8f0); padding:0.6rem 0.75rem calc(0.6rem + env(safe-area-inset-bottom, 0px)); z-index:1000; box-shadow:0 -4px 16px rgba(0,0,0,0.05);">
      <form method="post" action="<?= htmlspecialchars($base) ?>/<?= $selectedGroup ? 'messages/groups/send' : 'messages/send' ?>" style="display:flex; align-items:center; gap:0.5rem; margin:0;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($selectedGroup): ?>
          <input type="hidden" name="group_id" value="<?= $selectedGroupId ?>">
        <?php else: ?>
          <input type="hidden" name="destinataire_id" value="<?= $selectedId ?>">
        <?php endif; ?>
        <input type="text" name="contenu" placeholder="Message..." required autocomplete="off" style="flex:1; padding:0.65rem 0.95rem; border-radius:999px; border:1.5px solid #cbd5e1; font-size:0.9rem; background:var(--community-bg, #f8fafc); outline:none;">
        <button type="submit" style="width:40px; height:40px; border-radius:50%; border:none; background:#00685f; color:#ffffff; display:flex; align-items:center; justify-content:center; cursor:pointer; flex-shrink:0;">
          <span class="material-symbols-outlined" style="font-size:20px;">send</span>
        </button>
      </form>
    </div>
  <?php endif; ?>

  <script>
    // Auto-scroll vers le dernier message
    const msgContainer = document.getElementById('chatMessages');
    if (msgContainer) {
      window.scrollTo(0, document.body.scrollHeight);
    }
  </script>
</body>
</html>
