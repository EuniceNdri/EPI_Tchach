<?php
if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

$pageBase = $pageBase ?? ($baseUrl ?? '');
$base = is_string($pageBase) ? $pageBase : '';
$pageAsset = $pageAsset ?? ($assetBase ?? ($base . '/public/assets'));
$asset = is_string($pageAsset) ? $pageAsset : ($base . '/public/assets');
$publication = is_array($publication ?? null) ? $publication : [];
$comments = is_array($comments ?? null) ? $comments : [];
$publicationAttachments = is_array($publicationAttachments ?? null) ? $publicationAttachments : [];
$commentAttachments = is_array($commentAttachments ?? null) ? $commentAttachments : [];
$publicationTags = is_array($publicationTags ?? null) ? $publicationTags : [];
$publicationMentions = is_array($publicationMentions ?? null) ? $publicationMentions : [];
$pollOptions = is_array($pollOptions ?? null) ? $pollOptions : [];
$unreadMessagesCount = (int)($unreadMessagesCount ?? 0);
$unreadCount = (int)($unreadCount ?? 0);
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$authorName = trim((string)($publication['prenom'] ?? '') . ' ' . (string)($publication['nom'] ?? ''));
$authorAvatar = !empty($publication['avatar_url']) ? (string)$publication['avatar_url'] : null;
$commentCount = count($comments);
$publicationId = (int)($publication['id'] ?? 0);
$publicationType = (string)($publication['type_publication'] ?? 'discussion');
$canComment = $publicationType === 'discussion' && empty($publication['commentaires_fermes']);
$typeLabels = ['discussion' => 'Discussion', 'question' => 'Question', 'sondage' => 'Sondage', 'annonce' => 'Annonce'];
$reactionLabels = ['like' => 'J’aime', 'jadore' => 'J’adore', 'utile' => 'Utile', 'haha' => 'Haha', 'wouah' => 'Wouah', 'triste' => 'Triste'];
$reactionIcons = ['like' => '👍', 'jadore' => '❤️', 'utile' => '💡', 'haha' => '😂', 'wouah' => '😮', 'triste' => '😢'];
$images = array_filter($publicationAttachments, static fn($attachment): bool => str_starts_with((string)($attachment['type_mime'] ?? ''), 'image/'));
$otherFiles = array_filter($publicationAttachments, static fn($attachment): bool => !str_starts_with((string)($attachment['type_mime'] ?? ''), 'image/'));
$formatDate = static function ($value, string $format = 'd/m/Y à H:i'): string {
    $timestamp = strtotime((string)$value);
    return $timestamp === false ? '' : date($format, $timestamp);
};
$renderContent = static function ($value) use ($escape): string {
    $content = (string)$value;
    $segments = preg_split('/(```[^\n]*\n.*?```)/s', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($segments === false) {
        return nl2br($escape($content), false);
    }

    $html = '';
    foreach ($segments as $segment) {
        if (preg_match('/^```([a-zA-Z0-9_+-]*)\n(.*?)```$/s', $segment, $match)) {
            $language = trim($match[1]);
            $html .= '<pre class="mobile-publication-code"><code' . ($language !== '' ? ' data-language="' . $escape($language) . '"' : '') . '>' . $escape(rtrim($match[2], "\n")) . '</code></pre>';
        } else {
            $html .= nl2br($escape($segment), false);
        }
    }
    return $html;
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= $escape($publication['titre'] ?? 'Publication') ?> · EPI Tchach</title>
  <link rel="icon" type="image/svg+xml" href="<?= $escape($asset) ?>/images/logo_epi.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  <link rel="stylesheet" href="<?= $escape($asset) ?>/css/desktop/community-shell.css">
  <link rel="stylesheet" href="<?= $escape($asset) ?>/css/smartphone/app-shell.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= $escape($asset) ?>/css/smartphone/salon.css?v=<?= time() ?>">
  <link rel="stylesheet" href="<?= $escape($asset) ?>/css/feedback.css">
  <?php include ROOT_PATH . '/resources/views/partials/theme-head.php'; ?>
</head>
<body class="mobile-app community-shell mobile-publication-page" data-base-url="<?= $escape($base) ?>" data-publication-id="<?= $publicationId ?>">
  <?php include ROOT_PATH . '/resources/views/partials/feedback-toast.php'; ?>

  <header class="mobile-publication-topbar">
    <a href="<?= $escape($base) ?>/salon" class="mobile-icon-btn" aria-label="Retour au salon">
      <span class="material-symbols-outlined">arrow_back</span>
    </a>
    <div class="mobile-publication-topbar-title">
      <span class="mobile-publication-eyebrow"><?= $escape($typeLabels[$publicationType] ?? 'Publication') ?></span>
      <strong>Détail de la publication</strong>
    </div>
    <button type="button" class="mobile-icon-btn epi-share-btn" data-share-url="<?= $escape($base) ?>/publication/<?= $publicationId ?>" aria-label="Copier le lien">
      <span class="material-symbols-outlined">share</span>
    </button>
  </header>

  <main class="mobile-publication-layout">
    <article class="mobile-publication-card" data-live-publication-id="<?= $publicationId ?>">
      <div class="mobile-publication-context">
        <span class="mobile-publication-type">
          <span class="material-symbols-outlined"><?= $publicationType === 'question' || $publicationType === 'sondage' ? 'poll' : ($publicationType === 'annonce' ? 'campaign' : 'forum') ?></span>
          <?= $escape($typeLabels[$publicationType] ?? 'Publication') ?>
        </span>
        <?php if (!empty($publication['est_epingle']) || ($publication['statut'] ?? '') === 'epingle'): ?>
          <span class="mobile-publication-status is-pinned"><span class="material-symbols-outlined">push_pin</span>Épinglée</span>
        <?php endif; ?>
        <?php if (($publication['statut'] ?? '') === 'resolu'): ?>
          <span class="mobile-publication-status is-solved"><span class="material-symbols-outlined">check_circle</span>Résolue</span>
        <?php endif; ?>
      </div>

      <div class="mobile-publication-author">
        <?= renderAvatar((string)($publication['prenom'] ?? ''), (string)($publication['nom'] ?? ''), $authorAvatar, 46) ?>
        <div class="mobile-publication-author-info">
          <div class="mobile-publication-author-name">
            <strong><?= $escape($authorName) ?></strong>
            <?= renderUserBadges(getUserBadges($publication), 2) ?>
          </div>
          <div class="mobile-publication-meta">
            <span><?= $escape($publication['zone_name'] ?? 'Salon') ?></span>
            <?php if (!empty($publication['category_name'])): ?><span aria-hidden="true">·</span><span><?= $escape($publication['category_name']) ?></span><?php endif; ?>
            <?php if ($formatDate($publication['date_creation'] ?? '') !== ''): ?>
              <span aria-hidden="true">·</span><time datetime="<?= $escape($publication['date_creation'] ?? '') ?>"><?= $escape($formatDate($publication['date_creation'] ?? '')) ?></time>
            <?php endif; ?>
          </div>
        </div>
        <button type="button" class="mobile-publication-report-btn btn-report-trigger" data-report-type="publication" data-report-id="<?= $publicationId ?>" data-report-zone="<?= (int)($publication['zone_id'] ?? 0) ?>" data-report-title="<?= $escape($publication['titre'] ?? 'Publication') ?>" aria-label="Signaler la publication">
          <span class="material-symbols-outlined">more_horiz</span>
        </button>
      </div>

      <?php if (!empty($publication['titre'])): ?>
        <h1 class="mobile-publication-title"><?= $escape($publication['titre']) ?></h1>
      <?php endif; ?>
      <?php if (trim((string)($publication['contenu'] ?? '')) !== ''): ?>
        <div class="mobile-publication-content"><?= $renderContent($publication['contenu']) ?></div>
      <?php endif; ?>

      <?php if ($publicationTags || $publicationMentions): ?>
        <div class="mobile-publication-tags">
          <?php foreach ($publicationTags as $tag): ?>
            <a href="<?= $escape($base) ?>/salon?tag=<?= (int)($tag['id'] ?? 0) ?>">#<?= $escape($tag['nom'] ?? '') ?></a>
          <?php endforeach; ?>
          <?php foreach ($publicationMentions as $mentionedPerson): ?>
            <span class="mobile-publication-mention"><span class="material-symbols-outlined">alternate_email</span><?= $escape(trim((string)($mentionedPerson['prenom'] ?? '') . ' ' . (string)($mentionedPerson['nom'] ?? ''))) ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($images): ?>
        <div class="mobile-publication-images <?= count($images) > 1 ? 'has-multiple' : '' ?>">
          <?php foreach ($images as $image): ?>
            <a href="<?= $escape($base) ?>/attachment/view/<?= (int)$image['id'] ?>" target="_blank" rel="noopener">
              <img src="<?= $escape($base) ?>/attachment/view/<?= (int)$image['id'] ?>" alt="<?= $escape($image['nom_fichier'] ?? 'Image jointe') ?>" loading="lazy">
              <span class="material-symbols-outlined" aria-hidden="true">open_in_full</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($otherFiles): ?>
        <div class="mobile-publication-files">
          <?php foreach ($otherFiles as $file): ?>
            <a href="<?= $escape($base) ?>/attachment/download/<?= (int)$file['id'] ?>">
              <span class="material-symbols-outlined">description</span>
              <span class="mobile-publication-file-name"><?= $escape($file['nom_fichier'] ?? 'Pièce jointe') ?><small><?= strtoupper($escape(pathinfo((string)($file['nom_fichier'] ?? ''), PATHINFO_EXTENSION) ?: 'FICHIER')) ?></small></span>
              <span class="material-symbols-outlined">download</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($publicationType === 'question' && $pollOptions): ?>
        <?php
          $pollTotal = array_sum(array_map(static fn(array $option): int => (int)($option['votes'] ?? 0), $pollOptions));
          $hasVoted = (bool)array_filter($pollOptions, static fn(array $option): bool => !empty($option['user_voted']));
        ?>
        <form class="poll-form mobile-publication-poll" action="<?= $escape($base) ?>/publication/vote" method="post">
          <div class="mobile-publication-poll-heading"><strong>Votre avis</strong><span><?= $pollTotal ?> vote<?= $pollTotal === 1 ? '' : 's' ?></span></div>
          <fieldset class="mobile-publication-poll-options <?= $hasVoted ? 'poll-has-voted' : '' ?>">
            <?php foreach ($pollOptions as $option): ?>
              <?php
                $votes = (int)($option['votes'] ?? 0);
                $percent = $pollTotal > 0 ? (int)round($votes / $pollTotal * 100) : 0;
                $userVoted = !empty($option['user_voted']);
              ?>
              <label class="mobile-publication-poll-option poll-option <?= $userVoted ? 'is-selected' : '' ?>" style="--vote-percent:<?= $percent ?>%">
                <input type="radio" name="option_id" value="<?= (int)$option['id'] ?>" <?= $userVoted ? 'checked' : '' ?> required>
                <span class="mobile-publication-poll-label"><?= $escape($option['texte'] ?? '') ?></span>
                <span class="mobile-publication-poll-result poll-option-result"><strong><?= $votes ?> vote<?= $votes === 1 ? '' : 's' ?> · <?= $percent ?>%</strong></span>
              </label>
            <?php endforeach; ?>
          </fieldset>
          <input type="hidden" name="publication_id" value="<?= $publicationId ?>">
          <button type="submit" class="mobile-publication-vote-btn"><?= $hasVoted ? 'Modifier mon vote' : 'Voter' ?></button>
          <span class="poll-feedback" role="status" aria-live="polite"></span>
        </form>
      <?php endif; ?>

      <div class="mobile-publication-actions">
        <button type="button" class="mobile-publication-action <?= !empty($publication['user_liked']) ? 'is-active' : '' ?>" data-toggle-reaction data-target-type="publication" data-target-id="<?= $publicationId ?>" data-current-reaction="<?= $escape($publication['user_reaction'] ?? '') ?>" aria-label="Réagir à la publication" aria-pressed="<?= !empty($publication['user_liked']) ? 'true' : 'false' ?>">
          <span class="material-symbols-outlined"><?= !empty($publication['user_liked']) ? 'favorite' : 'favorite_border' ?></span><span data-live-likes><?= (int)($publication['likes_count'] ?? 0) ?></span>
        </button>
        <a class="mobile-publication-action" href="#publication-comments">
          <span class="material-symbols-outlined">chat_bubble_outline</span><span><span data-live-comment-count><?= $commentCount ?></span> réponse<?= $commentCount === 1 ? '' : 's' ?></span>
        </a>
        <button type="button" class="mobile-publication-action epi-share-btn" data-share-url="<?= $escape($base) ?>/publication/<?= $publicationId ?>">
          <span class="material-symbols-outlined">share</span><span>Partager</span>
        </button>
        <form class="mobile-publication-save-form" action="<?= $escape($base) ?>/salon/save" method="post">
          <input type="hidden" name="target_type" value="publication">
          <input type="hidden" name="target_id" value="<?= $publicationId ?>">
          <input type="hidden" name="return_page" value="publication">
          <input type="hidden" name="return_publication_id" value="<?= $publicationId ?>">
          <button type="submit" class="mobile-publication-action <?= !empty($publication['saved_id']) ? 'is-active' : '' ?>" aria-label="<?= !empty($publication['saved_id']) ? 'Retirer des éléments enregistrés' : 'Enregistrer la publication' ?>">
            <span class="material-symbols-outlined"><?= !empty($publication['saved_id']) ? 'bookmark' : 'bookmark_border' ?></span><span><?= !empty($publication['saved_id']) ? 'Enregistrée' : 'Enregistrer' ?></span>
          </button>
        </form>
      </div>
    </article>

    <section class="mobile-publication-comments" id="publication-comments" data-live-publication-id="<?= $publicationId ?>" aria-labelledby="publication-comments-title">
      <div class="mobile-publication-comments-heading">
        <div><span class="mobile-publication-eyebrow">Échanges</span><h2 id="publication-comments-title">Commentaires <span data-live-comment-count><?= $commentCount ?></span></h2></div>
        <span class="mobile-publication-comments-note">La conversation continue ici</span>
      </div>

      <?php if ($canComment): ?>
        <form class="discussion-comment-form mobile-publication-comment-form" action="<?= $escape($base) ?>/comment/create" method="post" enctype="multipart/form-data">
          <input type="hidden" name="ajax" value="1">
          <input type="hidden" name="publication_id" value="<?= $publicationId ?>">
          <div class="mobile-publication-comment-avatar"><?= renderAvatar((string)($_SESSION['user_prenom'] ?? 'M'), (string)($_SESSION['user_nom'] ?? ''), (string)($_SESSION['user_avatar'] ?? null), 38) ?></div>
          <div class="mobile-publication-comment-editor">
            <label class="sr-only" for="mobile-publication-comment-content">Votre commentaire</label>
            <textarea id="mobile-publication-comment-content" name="contenu" maxlength="5000" rows="2" placeholder="Écrire un commentaire…" required></textarea>
            <div class="mobile-publication-comment-tools">
              <label class="mobile-publication-attachment-btn" for="mobile-publication-comment-attachment" aria-label="Joindre un fichier"><span class="material-symbols-outlined">attach_file</span></label>
              <input id="mobile-publication-comment-attachment" type="file" name="pieces_jointes[]" multiple hidden>
              <span class="mobile-publication-attachment-name" aria-live="polite"></span>
              <span class="discussion-form-feedback" role="status" aria-live="polite"></span>
              <button type="submit" aria-label="Envoyer le commentaire"><span class="material-symbols-outlined">send</span></button>
            </div>
          </div>
        </form>
      <?php elseif (!empty($publication['commentaires_fermes'])): ?>
        <p class="mobile-publication-comments-closed"><span class="material-symbols-outlined">lock</span>Les commentaires sont fermés pour cette publication.</p>
      <?php else: ?>
        <p class="mobile-publication-comments-closed"><span class="material-symbols-outlined">info</span>Les commentaires sont réservés aux publications de type Discussion.</p>
      <?php endif; ?>

      <?php if (!$comments): ?>
        <div class="mobile-publication-empty-comments">
          <span class="material-symbols-outlined">forum</span>
          <strong><?= $canComment ? 'Pas encore de commentaire' : 'Aucun commentaire' ?></strong>
          <p><?= $canComment ? 'Soyez la première personne à répondre à cette publication.' : 'Cette publication ne permet pas de recevoir des commentaires.' ?></p>
        </div>
      <?php else: ?>
        <div class="mobile-publication-comment-list">
          <?php foreach ($comments as $comment): ?>
            <?php
              $commentId = (int)($comment['id'] ?? 0);
              $parentCommentId = (int)($comment['parent_comment_id'] ?? 0);
              $commentName = trim((string)($comment['prenom'] ?? '') . ' ' . (string)($comment['nom'] ?? ''));
              $commentIsLiked = !empty($comment['user_liked']);
              $commentReaction = (string)($comment['user_reaction'] ?? '');
            ?>
            <article class="publication-comment mobile-publication-comment<?= $parentCommentId > 0 ? ' is-reply' : '' ?><?= !empty($comment['est_solution']) ? ' is-solution' : '' ?>" data-live-comment-id="<?= $commentId ?>" data-parent-comment-id="<?= $parentCommentId > 0 ? $parentCommentId : '' ?>">
              <div class="mobile-publication-comment-avatar"><?= renderAvatar((string)($comment['prenom'] ?? ''), (string)($comment['nom'] ?? ''), !empty($comment['avatar_url']) ? (string)$comment['avatar_url'] : null, 36) ?></div>
              <div class="mobile-publication-comment-body">
                <div class="mobile-publication-comment-meta">
                  <strong><?= $escape($commentName) ?></strong>
                  <?= renderUserBadges(getUserBadges($comment), 1) ?>
                  <?php if (!empty($comment['est_solution'])): ?><span class="mobile-publication-status is-solved"><span class="material-symbols-outlined">check_circle</span>Solution</span><?php endif; ?>
                  <?php if (!empty($comment['est_epingle'])): ?><span class="mobile-publication-status is-pinned"><span class="material-symbols-outlined">push_pin</span>Épinglé</span><?php endif; ?>
                  <time datetime="<?= $escape($comment['date_creation'] ?? '') ?>"><?= $escape($formatDate($comment['date_creation'] ?? '', 'd/m à H:i')) ?></time>
                  <button type="button" class="mobile-publication-report-btn btn-report-trigger" data-report-type="commentaire" data-report-id="<?= $commentId ?>" data-report-zone="<?= (int)($publication['zone_id'] ?? 0) ?>" data-report-title="<?= $escape($commentName) ?>" aria-label="Signaler ce commentaire"><span class="material-symbols-outlined">flag</span></button>
                </div>
                <div class="mobile-publication-comment-text"><?= nl2br($escape($comment['contenu'] ?? ''), false) ?></div>
                <?php foreach ($commentAttachments[$commentId] ?? [] as $attachment): ?>
                  <?php if (str_starts_with((string)($attachment['type_mime'] ?? ''), 'image/')): ?>
                    <a class="mobile-publication-comment-image" href="<?= $escape($base) ?>/attachment/view/<?= (int)$attachment['id'] ?>" target="_blank" rel="noopener"><img src="<?= $escape($base) ?>/attachment/view/<?= (int)$attachment['id'] ?>" alt="<?= $escape($attachment['nom_fichier'] ?? 'Image jointe') ?>" loading="lazy"></a>
                  <?php else: ?>
                    <a class="mobile-publication-comment-file" href="<?= $escape($base) ?>/attachment/download/<?= (int)$attachment['id'] ?>"><span class="material-symbols-outlined">attach_file</span><?= $escape($attachment['nom_fichier'] ?? 'Pièce jointe') ?></a>
                  <?php endif; ?>
                <?php endforeach; ?>
                <button type="button" class="mobile-publication-comment-like <?= $commentIsLiked ? 'is-active' : '' ?>" data-toggle-reaction data-target-type="commentaire" data-target-id="<?= $commentId ?>" data-current-reaction="<?= $escape($commentReaction) ?>" aria-pressed="<?= $commentIsLiked ? 'true' : 'false' ?>">
                  <span><?= $escape($reactionIcons[$commentReaction] ?? ($commentIsLiked ? '♥' : '♡')) ?></span>
                  <span><?= $escape($reactionLabels[$commentReaction] ?? ($commentIsLiked ? 'Aimé' : 'J’aime')) ?></span> · <span data-live-comment-likes><?= (int)($comment['likes_count'] ?? 0) ?></span>
                </button>
                <?php if ($canComment): ?>
                  <button type="button" class="mobile-publication-reply-toggle publication-reply-toggle" aria-expanded="false">
                    <span class="material-symbols-outlined" aria-hidden="true">reply</span>Répondre
                  </button>
                  <form class="discussion-comment-form publication-reply-form mobile-publication-reply-form" action="<?= $escape($base) ?>/comment/create" method="post" hidden>
                    <input type="hidden" name="ajax" value="1">
                    <input type="hidden" name="publication_id" value="<?= $publicationId ?>">
                    <input type="hidden" name="parent_comment_id" value="<?= $commentId ?>">
                    <label class="sr-only" for="mobile-reply-content-<?= $commentId ?>">Votre réponse à <?= $escape($commentName) ?></label>
                    <textarea id="mobile-reply-content-<?= $commentId ?>" name="contenu" maxlength="5000" rows="2" placeholder="Répondre à <?= $escape(explode(' ', $commentName)[0] ?? $commentName) ?>…" required></textarea>
                    <div class="mobile-publication-reply-actions">
                      <span class="discussion-form-feedback" role="status" aria-live="polite"></span>
                      <button type="submit"><span class="material-symbols-outlined" aria-hidden="true">send</span>Répondre</button>
                    </div>
                  </form>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <?php include ROOT_PATH . '/resources/views/desktop/partials/report-modal.php'; ?>
  <script src="<?= $escape($asset) ?>/js/desktop/salon.js?v=<?= time() ?>"></script>
  <script src="<?= $escape($asset) ?>/js/feedback.js" defer></script>
  <script>
    document.getElementById('mobile-publication-comment-attachment')?.addEventListener('change', (event) => {
      const input = event.currentTarget;
      const label = document.querySelector('.mobile-publication-attachment-name');
      if (label && input instanceof HTMLInputElement) {
        label.textContent = Array.from(input.files || []).map((file) => file.name).join(', ');
      }
    });
  </script>
</body>
</html>
