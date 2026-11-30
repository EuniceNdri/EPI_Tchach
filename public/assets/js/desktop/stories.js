(() => {
  const rail = document.querySelector('.story-rail');
  const composer = document.getElementById('storyComposerDialog');
  const viewer = document.getElementById('storyViewerDialog');
  if (!rail || !(composer instanceof HTMLDialogElement) || !(viewer instanceof HTMLDialogElement)) return;

  const baseUrl = document.body.dataset.baseUrl || '';
  const csrfToken = rail.dataset.storyCsrf || '';
  const author = document.getElementById('storyViewerAuthor');
  const authorAvatar = document.getElementById('storyViewerAvatar');
  const authorTime = document.getElementById('storyViewerTime');
  const authorGroup = document.getElementById('storyViewerGroup');
  const authorCounter = document.getElementById('storyViewerCounter');
  const content = document.getElementById('storyViewerContent');
  const progress = document.getElementById('storyProgress');
  const viewButton = document.getElementById('storyViewersButton');
  const viewersList = document.getElementById('storyViewersList');
  const deleteButton = document.getElementById('storyDeleteButton');
  const storyImagePreview = document.getElementById('storyImagePreview');
  const railFilters = document.querySelectorAll('#storyRailFilters [data-rail-filter]');
  const groups = Array.from(document.querySelectorAll('[data-story-group]')).map((button) => {
    try {
      return { button, group: JSON.parse(button.dataset.storyGroup || '{}') };
    } catch (error) {
      console.error('Données de story illisibles.', error);
      return null;
    }
  }).filter(Boolean);

  let groupIndex = 0;
  let storyIndex = 0;
  let timer = null;
  let animationFrame = null;
  const duration = 8000;

  let currentProgressFill = null;
  let progressStartedAt = 0;
  let progressElapsed = 0;
  let isPaused = false;
  let pausedByVisibility = false;
  let touchStartX = 0;

  function stopProgress() {
    window.clearTimeout(timer);
    window.cancelAnimationFrame(animationFrame);
    timer = null;
    animationFrame = null;
  }

  function startProgress() {
    stopProgress();
    isPaused = false;
    progressStartedAt = performance.now() - progressElapsed;
    const pauseButton = document.getElementById('btn-toggle-play');
    const pauseIcon = document.getElementById('play-pause-icon');
    if (pauseButton) {
      pauseButton.setAttribute('aria-label', 'Mettre en pause la story');
      pauseButton.setAttribute('aria-pressed', 'false');
    }
    if (pauseIcon) pauseIcon.textContent = 'pause';
    const tick = (now) => {
      const elapsed = Math.min(duration, now - progressStartedAt);
      const percent = (elapsed / duration) * 100;
      if (currentProgressFill) {
        currentProgressFill.style.width = `${percent}%`;
      }
      if (percent < 100) animationFrame = window.requestAnimationFrame(tick);
    };
    animationFrame = window.requestAnimationFrame(tick);
    timer = window.setTimeout(nextStory, Math.max(0, duration - progressElapsed));
  }

  async function sendForm(path, values) {
    const body = new FormData();
    Object.entries({ ...values, csrf_token: csrfToken }).forEach(([key, value]) => body.append(key, value));
    const response = await fetch(`${baseUrl}/${path}`, {
      method: 'POST',
      body,
      headers: { Accept: 'application/json' },
      credentials: 'same-origin',
    });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Une erreur est survenue.');
    return result;
  }

  function currentStory() {
    return groups[groupIndex]?.group.stories?.[storyIndex] || null;
  }

  function formatTimeAgo(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr.replace(' ', 'T'));
    if (isNaN(date.getTime())) return dateStr;
    const diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
    if (diffSec < 60) return 'À l’instant';
    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) return `Il y a ${diffMin} min`;
    const diffHours = Math.floor(diffMin / 60);
    if (diffHours < 24) return `Il y a ${diffHours} h`;
    return date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
  }

  async function showStory() {
    const entry = groups[groupIndex];
    const story = currentStory();
    if (!entry || !story) return closeViewer();

    progressElapsed = 0;
    isPaused = false;
    const stories = entry.group.stories || [];
    const totalStories = stories.length;

    author.textContent = entry.group.name || 'Utilisateur';
    if (authorAvatar) {
      if (entry.group.avatar_url) {
        authorAvatar.innerHTML = `<img src="${baseUrl}/public/${entry.group.avatar_url.replace(/^\/+/, '')}" alt="" />`;
      } else {
        const initial = (entry.group.name || 'U').charAt(0).toUpperCase();
        authorAvatar.textContent = initial;
      }
    }
    if (authorGroup) {
      authorGroup.textContent = entry.group.filiere || (entry.group.is_owner ? 'Votre story' : (entry.group.is_friend ? 'Ami' : 'Campus'));
    }
    if (authorCounter) {
      authorCounter.textContent = `Story ${storyIndex + 1}/${totalStories}`;
    }
    if (authorTime) {
      authorTime.textContent = formatTimeAgo(story.created_at);
    }

    // Barre de progression segmentée (1 barre par story)
    progress.replaceChildren();
    currentProgressFill = null;
    for (let i = 0; i < totalStories; i++) {
      const seg = document.createElement('div');
      seg.className = 'story-progress-segment' + (i < storyIndex ? ' is-completed' : '');
      const fill = document.createElement('div');
      fill.className = 'story-progress-fill';
      if (i < storyIndex) {
        fill.style.width = '100%';
      } else if (i === storyIndex) {
        fill.style.width = '0%';
        currentProgressFill = fill;
      } else {
        fill.style.width = '0%';
      }
      seg.appendChild(fill);
      progress.appendChild(seg);
    }

    content.replaceChildren();
    content.classList.toggle('has-image', Boolean(story.image_url));
    if (viewersList) {
      viewersList.hidden = true;
      viewersList.replaceChildren();
    }
    if (viewButton) {
      viewButton.hidden = !entry.group.is_owner;
      viewButton.textContent = `${story.views} vue${story.views === 1 ? '' : 's'} · voir les personnes`;
    }
    if (deleteButton) deleteButton.hidden = !entry.group.is_owner;

    if (story.image_url) {
      const image = new Image();
      image.src = `${baseUrl}/stories/image?id=${encodeURIComponent(story.id)}`;
      image.alt = 'Image de la story';
      content.append(image);
    }
    if (story.text) {
      const text = document.createElement('div');
      text.className = 'story-text';
      text.textContent = story.text;
      content.append(text);
    }

    if (!entry.group.is_owner) {
      try {
        await sendForm('stories/view', { story_id: String(story.id) });
      } catch (error) {
        console.error('La story n’a pas pu être marquée comme vue.', error);
      }
    }
    startProgress();
  }

  function closeViewer() {
    stopProgress();
    progressElapsed = 0;
    isPaused = false;
    pausedByVisibility = false;
    if (viewer.open) viewer.close();
  }

  function toggleProgress() {
    if (!viewer.open) return;
    const pauseButton = document.getElementById('btn-toggle-play');
    const pauseIcon = document.getElementById('play-pause-icon');
    if (!isPaused) {
      progressElapsed = Math.min(duration, performance.now() - progressStartedAt);
      stopProgress();
      isPaused = true;
      pausedByVisibility = false;
      if (pauseButton) {
        pauseButton.setAttribute('aria-label', 'Reprendre la story');
        pauseButton.setAttribute('aria-pressed', 'true');
      }
      if (pauseIcon) pauseIcon.textContent = 'play_arrow';
      return;
    }
    startProgress();
  }

  function nextStory() {
    stopProgress();
    if (storyIndex + 1 < groups[groupIndex].group.stories.length) {
      storyIndex += 1;
    } else if (groupIndex + 1 < groups.length) {
      groupIndex += 1;
      storyIndex = 0;
    } else {
      closeViewer();
      return;
    }
    showStory();
  }

  function previousStory() {
    stopProgress();
    if (storyIndex > 0) {
      storyIndex -= 1;
    } else if (groupIndex > 0) {
      groupIndex -= 1;
      storyIndex = groups[groupIndex].group.stories.length - 1;
    } else {
      storyIndex = 0;
    }
    showStory();
  }

  document.getElementById('openStoryComposer')?.addEventListener('click', () => composer.showModal());
  document.querySelectorAll('[data-close-story-dialog]').forEach((button) => {
    button.addEventListener('click', () => {
      composer.close();
      closeViewer();
    });
  });
  groups.forEach(({ button }, index) => {
    button.addEventListener('click', () => {
      groupIndex = index;
      storyIndex = 0;
      viewer.showModal();
      showStory();
    });
  });
  document.getElementById('storyNext')?.addEventListener('click', nextStory);
  document.getElementById('storyPrevious')?.addEventListener('click', previousStory);
  document.getElementById('btn-toggle-play')?.addEventListener('click', toggleProgress);
  viewButton?.addEventListener('click', async () => {
    const story = currentStory();
    if (!story || !viewersList) return;
    viewButton.disabled = true;
    try {
      const response = await fetch(`${baseUrl}/stories/viewers?id=${encodeURIComponent(story.id)}`, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Impossible de charger les vues.');
      viewersList.replaceChildren();
      if (!result.viewers.length) {
        viewersList.textContent = 'Aucune vue pour le moment.';
      } else {
        result.viewers.forEach((person) => {
          const row = document.createElement('div');
          row.textContent = `${person.prenom} ${person.nom}`;
          viewersList.append(row);
        });
      }
      viewersList.hidden = false;
    } catch (error) {
      viewersList.textContent = error.message;
      viewersList.hidden = false;
    } finally {
      viewButton.disabled = false;
    }
  });
  deleteButton?.addEventListener('click', async () => {
    const story = currentStory();
    if (!story || !window.confirm('Supprimer cette story ?')) return;
    deleteButton.disabled = true;
    try {
      await sendForm('stories/delete', { story_id: String(story.id) });
      window.location.reload();
    } catch (error) {
      window.alert(error.message);
      deleteButton.disabled = false;
    }
  });
  viewer.addEventListener('click', (event) => {
    if (event.target === viewer) closeViewer();
  });
  viewer.addEventListener('close', stopProgress);
  content.addEventListener('touchstart', (event) => {
    touchStartX = event.changedTouches[0]?.clientX || 0;
  }, { passive: true });
  content.addEventListener('touchend', (event) => {
    const endX = event.changedTouches[0]?.clientX || 0;
    const deltaX = endX - touchStartX;
    if (Math.abs(deltaX) < 48) return;
    if (deltaX < 0) nextStory();
    else previousStory();
  }, { passive: true });
  document.addEventListener('visibilitychange', () => {
    if (!viewer.open) return;
    if (document.hidden && !isPaused) {
      toggleProgress();
      pausedByVisibility = true;
    } else if (!document.hidden && pausedByVisibility) {
      pausedByVisibility = false;
      if (isPaused) toggleProgress();
    }
  });
  document.addEventListener('keydown', (event) => {
    if (!viewer.open) return;
    if (event.key === 'ArrowRight') nextStory();
    if (event.key === 'ArrowLeft') previousStory();
    if (event.key === 'Escape') closeViewer();
  });
  function filterRail(type) {
    railFilters.forEach((btn) => {
      btn.classList.toggle('is-active', btn.dataset.railFilter === type);
    });
    groups.forEach(({ button, group }) => {
      const hasAmis = Boolean(group.is_friend || (group.stories || []).some((s) => s.visibility === 'amis'));
      const isOwner = Boolean(group.is_owner);
      const isUnseen = Boolean(group.has_unseen);
      let match = true;
      if (type === 'amis') match = isOwner || hasAmis;
      else if (type === 'zones') match = isOwner || !hasAmis;
      else if (type === 'unseen') match = isOwner || isUnseen;
      button.style.display = match ? '' : 'none';
    });
  }

  railFilters.forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      filterRail(btn.dataset.railFilter || 'all');
    });
  });

  document.getElementById('storyImage')?.addEventListener('change', (event) => {
    const file = event.target.files?.[0];
    if (file && file.size > 10 * 1024 * 1024) {
      event.target.value = '';
      window.alert('L’image ne doit pas dépasser 10 Mo.');
      if (storyImagePreview) {
        storyImagePreview.hidden = true;
        storyImagePreview.replaceChildren();
      }
      return;
    }
    if (storyImagePreview) {
      if (file && file.type.startsWith('image/')) {
        const previewUrl = URL.createObjectURL(file);
        storyImagePreview.innerHTML = `<img src="${previewUrl}" alt="Aperçu de la story" />`;
        storyImagePreview.hidden = false;
      } else {
        storyImagePreview.hidden = true;
        storyImagePreview.replaceChildren();
      }
    }
  });
})();
