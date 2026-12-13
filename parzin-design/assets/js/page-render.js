(function () {
  var storeKey = function (id) { return "parzin-pb-" + id; };

  function blockHtml(block) {
    var t = block.type || "text";
    if (t === "banner") {
      return '<article class="pb-banner"><h2>' + esc(block.title || "") + "</h2><p>" + esc(block.text || "") + '</p>' +
        (block.cta ? '<a class="btn btn-primary" href="' + esc(block.href || "#") + '">' + esc(block.cta) + "</a>" : "") + "</article>";
    }
    if (t === "image") {
      return '<figure class="pb-image"><img src="' + esc(block.src || "assets/img/about-720.webp") + '" alt="' + esc(block.alt || "") + '" loading="lazy" width="800" height="500" /></figure>';
    }
    if (t === "button") {
      return '<p class="pb-actions"><a class="btn btn-primary" href="' + esc(block.href || "#") + '">' + esc(block.label || "ادامه") + "</a></p>";
    }
    if (t === "gallery") {
      var imgs = block.images || ["assets/img/project-window-800.webp", "assets/img/project-door-800.webp", "assets/img/project-curtain-800.webp"];
      return '<div class="pb-gallery">' + imgs.map(function (src) {
        return '<img src="' + esc(src) + '" alt="" loading="lazy" width="400" height="280" />';
      }).join("") + "</div>";
    }
    return '<article class="pb-text"><h2>' + esc(block.title || "") + "</h2><p>" + esc(block.text || "") + "</p></article>";
  }

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c];
    });
  }

  document.querySelectorAll("[data-page].pb-canvas").forEach(function (el) {
    var id = el.getAttribute("data-page");
    var saved = null;
    try { saved = JSON.parse(localStorage.getItem(storeKey(id)) || "null"); } catch (e) { saved = null; }
    var blocks = (saved && saved.blocks) || (window.PARZIN_DEFAULT_BLOCKS && window.PARZIN_DEFAULT_BLOCKS[id]) || [];
    if (!blocks.length) return;
    el.innerHTML = blocks.map(blockHtml).join("");
  });
})();
