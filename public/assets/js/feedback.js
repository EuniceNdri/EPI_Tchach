document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("[data-feedback-toast]").forEach((toast) => {
    let timeoutId;
    const close = () => {
      window.clearTimeout(timeoutId);
      toast.classList.add("is-closing");
      toast.addEventListener("animationend", () => toast.remove(), { once: true });
      window.setTimeout(() => toast.remove(), 250);
    };

    toast.querySelector(".feedback-toast-close")?.addEventListener("click", close);
    const dismissAfter = Number(toast.dataset.dismissAfter);
    if (Number.isFinite(dismissAfter) && dismissAfter > 0) {
      timeoutId = window.setTimeout(close, dismissAfter);
    }
  });

  // ============================================================
  // Synchronisation globale et en temps réel des badges campus
  // ============================================================
  const baseUrl = document.body.dataset.baseUrl || "";
  let lastUnreadCount = null;

  const syncCampusNotifications = async () => {
    if (document.visibilityState !== "visible") return;
    try {
      const response = await fetch(`${baseUrl}/notifications/unread-count`, {
        headers: { Accept: "application/json" }
      });
      if (!response.ok) return;
      const data = await response.json();
      if (!data || !data.success || typeof data.count !== "number") return;

      const count = data.count;
      const badges = document.querySelectorAll(".campus-badge-counter, .epi-badge-count");

      badges.forEach((badge) => {
        if (count > 0) {
          badge.textContent = count > 99 ? "99+" : String(count);
          badge.style.display = "";
          badge.hidden = false;
        } else {
          badge.style.display = "none";
          badge.hidden = true;
        }
      });

      if (lastUnreadCount !== null && count > lastUnreadCount) {
        const diff = count - lastUnreadCount;
        if (typeof window.showFeedback === "function") {
          window.showFeedback(`🔔 ${diff} nouvelle${diff > 1 ? "s" : ""} notification${diff > 1 ? "s" : ""} reçue${diff > 1 ? "s" : ""} !`, "info");
        }
      }
      lastUnreadCount = count;
    } catch {
      // Ignorer les déconnexions transitoires
    }
  };

  // Synchronisation initiale et intervalle de 12 secondes
  setTimeout(syncCampusNotifications, 4000);
  setInterval(syncCampusNotifications, 12000);
});
