(function () {
  var select = document.getElementById("pageSelect");
  var canvas = document.getElementById("canvas");
  var saveBtn = document.getElementById("saveBtn");
  if (!select || !canvas) return;
  (window.PARZIN_PAGES || []).forEach(function (p) {
    var opt = document.createElement("option");
    opt.value = p.id;
    opt.textContent = p.title;
    select.appendChild(opt);
  });

  function key() { return "parzin-pb-" + select.value; }
  function blocks() {
    try { return JSON.parse(localStorage.getItem(key()) || "null"); } catch (e) { return null; }
  }
  function render() {
    var data = blocks() || { blocks: (window.PARZIN_DEFAULT_BLOCKS && window.PARZIN_DEFAULT_BLOCKS[select.value]) || [] };
    canvas.innerHTML = "";
    data.blocks.forEach(function (b, i) {
      var el = document.createElement("div");
      el.className = "builder-item";
      el.draggable = true;
      el.dataset.i = String(i);
      el.textContent = (b.type || "text") + " — " + (b.title || b.label || b.cta || "");
      el.addEventListener("dragstart", function (ev) { ev.dataTransfer.setData("move", String(i)); });
      var del = document.createElement("button");
      del.type = "button";
      del.textContent = "حذف";
      del.addEventListener("click", function () {
        data.blocks.splice(i, 1);
        localStorage.setItem(key(), JSON.stringify(data));
        render();
      });
      el.appendChild(del);
      canvas.appendChild(el);
    });
  }
  document.querySelectorAll("[data-type]").forEach(function (btn) {
    btn.addEventListener("dragstart", function (ev) { ev.dataTransfer.setData("type", btn.getAttribute("data-type")); });
  });
  canvas.addEventListener("dragover", function (ev) { ev.preventDefault(); });
  canvas.addEventListener("drop", function (ev) {
    ev.preventDefault();
    var type = ev.dataTransfer.getData("type");
    var data = blocks() || { blocks: [] };
    if (type) {
      data.blocks.push({ type: type, title: "نمونه " + type, text: "قابل ویرایش", label: "ادامه", href: "../index.html#quote", cta: "استعلام" });
    }
    localStorage.setItem(key(), JSON.stringify(data));
    render();
  });
  select.addEventListener("change", render);
  saveBtn.addEventListener("click", function () { render(); alert("در همین مرورگر ذخیره شد."); });
  render();
})();
