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
  function defaultBlocks() {
    return (window.PARZIN_DEFAULT_BLOCKS && window.PARZIN_DEFAULT_BLOCKS[select.value]) || [];
  }
  function currentData() {
    var stored = blocks();
    if (stored && Array.isArray(stored.blocks)) {
      return { blocks: stored.blocks.slice() };
    }
    return { blocks: defaultBlocks().slice() };
  }
  function render() {
    var data = currentData();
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
        var next = currentData();
        next.blocks.splice(i, 1);
        localStorage.setItem(key(), JSON.stringify(next));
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
    var move = ev.dataTransfer.getData("move");
    var data = currentData();
    if (move !== "") {
      var from = parseInt(move, 10);
      if (!isNaN(from) && from >= 0 && from < data.blocks.length) {
        var target = ev.target && ev.target.closest ? ev.target.closest(".builder-item") : null;
        var to = target ? parseInt(target.dataset.i, 10) : data.blocks.length;
        if (isNaN(to)) to = data.blocks.length;
        var item = data.blocks.splice(from, 1)[0];
        if (to > from) to -= 1;
        data.blocks.splice(to, 0, item);
      }
    } else if (type) {
      data.blocks.push({ type: type, title: "نمونه " + type, text: "قابل ویرایش", label: "ادامه", href: "../index.html#quote", cta: "استعلام" });
    } else {
      return;
    }
    localStorage.setItem(key(), JSON.stringify(data));
    render();
  });
  select.addEventListener("change", render);
  saveBtn.addEventListener("click", function () { render(); alert("در همین مرورگر ذخیره شد."); });
  render();
})();
