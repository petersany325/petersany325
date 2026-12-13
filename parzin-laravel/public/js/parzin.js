(function () {
  const nav = document.getElementById("nav");
  const toggle = document.getElementById("navToggle");
  const links = document.getElementById("navLinks");
  const form = document.getElementById("quoteForm");
  const formNote = document.getElementById("formNote");
  const mobileQuery = window.matchMedia("(max-width: 768px)");

  function onScroll() {
    if (!nav) return;
    nav.classList.toggle("is-scrolled", window.scrollY > 24);
  }

  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  function interactiveNavItems() {
    if (!links) return [];
    return links.querySelectorAll("a, button.nav-auth, button.nav-branch-toggle");
  }

  function setMobileNavTabbable(open) {
    if (!links) return;
    const hide = mobileQuery.matches && !open;
    interactiveNavItems().forEach(function (el) {
      if (hide) {
        el.setAttribute("tabindex", "-1");
      } else {
        el.removeAttribute("tabindex");
      }
    });
    if (hide) {
      links.setAttribute("inert", "");
    } else {
      links.removeAttribute("inert");
    }
  }

  function syncMobileNav() {
    const open = !!(links && links.classList.contains("is-open"));
    setMobileNavTabbable(open);
  }

  function closeMobileNav() {
    if (!links || !toggle) return;
    links.classList.remove("is-open");
    toggle.setAttribute("aria-expanded", "false");
    links.scrollTop = 0;
    links.querySelectorAll(".nav-branch.is-open").forEach(function (branch) {
      branch.classList.remove("is-open");
      const btn = branch.querySelector("[data-tree-toggle]");
      const leaves = branch.querySelector(".nav-leaves");
      if (btn) btn.setAttribute("aria-expanded", "false");
      if (leaves) leaves.hidden = true;
    });
    setMobileNavTabbable(false);
  }

  if (toggle && links) {
    toggle.addEventListener("click", function () {
      const open = links.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      links.scrollTop = 0;
      setMobileNavTabbable(open);
    });

    links.querySelectorAll("a").forEach(function (anchor) {
      anchor.addEventListener("click", function () {
        closeMobileNav();
      });
    });

    links.querySelectorAll("[data-tree-toggle]").forEach(function (button) {
      button.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        const branch = button.closest(".nav-branch");
        if (!branch) return;
        const open = !branch.classList.contains("is-open");
        links.querySelectorAll(".nav-branch.is-open").forEach(function (other) {
          if (other !== branch) {
            other.classList.remove("is-open");
            const otherBtn = other.querySelector("[data-tree-toggle]");
            const otherLeaves = other.querySelector(".nav-leaves");
            if (otherBtn) otherBtn.setAttribute("aria-expanded", "false");
            if (otherLeaves) otherLeaves.hidden = true;
          }
        });
        branch.classList.toggle("is-open", open);
        button.setAttribute("aria-expanded", open ? "true" : "false");
        const leaves = branch.querySelector(".nav-leaves");
        if (leaves) leaves.hidden = !open;
      });
    });

    if (typeof mobileQuery.addEventListener === "function") {
      mobileQuery.addEventListener("change", syncMobileNav);
    } else if (typeof mobileQuery.addListener === "function") {
      mobileQuery.addListener(syncMobileNav);
    }
    syncMobileNav();
  }

  const reveals = document.querySelectorAll(".reveal");
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: "0px 0px -40px 0px" }
    );
    reveals.forEach(function (el) {
      io.observe(el);
    });
  } else {
    reveals.forEach(function (el) {
      el.classList.add("is-visible");
    });
  }

  if (form && formNote) {
    form.addEventListener("submit", function (event) {
      event.preventDefault();
      formNote.hidden = false;
      form.reset();
    });
  }

  const chatFab = document.getElementById("chatFab");
  const chatDock = document.getElementById("chatDock");
  const chatClose = document.getElementById("chatClose");
  const chatForm = document.getElementById("chatForm");
  const chatLog = document.getElementById("chatLog");
  const chatInput = document.getElementById("chatInput");
  const chatName = document.getElementById("chatName");
  const csrf = document.querySelector('meta[name="csrf-token"]');
  let chatTimer = 0;

  function renderChat(messages) {
    if (!chatLog || !Array.isArray(messages)) return;
    chatLog.innerHTML = "";
    messages.forEach(function (item) {
      const bubble = document.createElement("div");
      bubble.className = "chat-bubble" + (item.is_staff ? " is-staff" : "");
      const prefix = item.name ? item.name + ": " : "";
      appendChatText(bubble, prefix + (item.message || ""));
      chatLog.appendChild(bubble);
    });
    chatLog.scrollTop = chatLog.scrollHeight;
  }

  function appendChatText(el, text) {
    String(text).split(/(\/[a-z][a-z0-9\/-]*)/gi).forEach(function (part) {
      if (/^\/[a-z]/i.test(part)) {
        const link = document.createElement("a");
        link.href = part;
        link.textContent = part;
        el.appendChild(link);
      } else {
        el.appendChild(document.createTextNode(part));
      }
    });
  }

  function loadChat() {
    fetch("/chat/messages", { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(function (res) { return res.ok ? res.json() : null; })
      .then(function (data) {
        if (!data) return;
        if (Array.isArray(data.messages)) renderChat(data.messages);
      })
      .catch(function () {});
  }

  function openChat() {
    if (!chatDock || !chatFab) return;
    chatDock.hidden = false;
    chatFab.setAttribute("aria-expanded", "true");
    document.getElementById("chatPlugin")?.classList.add("is-open");
    loadChat();
    window.clearInterval(chatTimer);
    chatTimer = window.setInterval(loadChat, 8000);
  }

  function closeChat() {
    if (!chatDock || !chatFab) return;
    chatDock.hidden = true;
    chatFab.setAttribute("aria-expanded", "false");
    document.getElementById("chatPlugin")?.classList.remove("is-open");
    window.clearInterval(chatTimer);
  }

  if (chatFab && chatDock) {
    chatFab.addEventListener("click", function () {
      if (chatDock.hidden) openChat();
      else closeChat();
    });
  }
  if (chatClose) chatClose.addEventListener("click", closeChat);

  if (chatForm && chatInput) {
    chatForm.addEventListener("submit", function (event) {
      event.preventDefault();
      const text = (chatInput.value || "").trim();
      if (text.length < 2) return;
      const body = new FormData();
      body.append("message", text);
      if (chatName && chatName.value) body.append("name", chatName.value);
      chatInput.value = "";
      fetch("/chat/messages", {
        method: "POST",
        credentials: "same-origin",
        headers: {
          Accept: "application/json",
          "X-CSRF-TOKEN": csrf ? csrf.getAttribute("content") : "",
          "X-Requested-With": "XMLHttpRequest",
        },
        body: body,
      })
        .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
        .then(function (result) {
          if (!result || !result.ok || !result.data || result.data.ok !== true) {
            chatInput.value = text;
            return;
          }
          if (Array.isArray(result.data.messages)) renderChat(result.data.messages);
        })
        .catch(function () {
          chatInput.value = text;
        });
    });
  }
})();
