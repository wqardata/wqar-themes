/* لوحة إعدادات عالم الصغار: القوائم القابلة للإضافة والترتيب، والاستيراد على دفعات. */
(function () {
  "use strict";
  document.addEventListener("click", function (e) {
    var t = e.target.closest("[data-wk-add],[data-wk-del],[data-wk-up],[data-wk-down]");
    if (!t) return;
    var rep = t.closest(".wk-rep");
    if (t.hasAttribute("data-wk-add")) {
      var i = Number(rep.dataset.next || 0);
      rep.dataset.next = i + 1;
      var html = rep.querySelector("template").innerHTML.replace(/__i__/g, String(i));
      var list = rep.querySelector(".wk-rep__list");
      list.insertAdjacentHTML("beforeend", html);
      var f = list.lastElementChild.querySelector("input:not([type=hidden]),textarea");
      if (f) f.focus();
      return;
    }
    var row = t.closest(".wk-rep__row");
    if (t.hasAttribute("data-wk-del")) { row.remove(); return; }
    if (t.hasAttribute("data-wk-up") && row.previousElementSibling) row.parentNode.insertBefore(row, row.previousElementSibling);
    if (t.hasAttribute("data-wk-down") && row.nextElementSibling) row.parentNode.insertBefore(row.nextElementSibling, row);
  });

  // الأسماء تحمل فهارس ثابتة؛ قبل الإرسال نعيد ترقيمها حسب الترتيب الظاهر كي يُحفظ الترتيب الجديد.
  document.addEventListener("submit", function (e) {
    e.target.querySelectorAll(".wk-rep__list").forEach(function (list) {
      Array.prototype.forEach.call(list.children, function (row, idx) {
        row.querySelectorAll("[name]").forEach(function (el) {
          el.name = el.name.replace(/\[(\d+)\](?!.*\[\d+\]\[)/, function (m, n, off, str) { return "[" + idx + "]"; });
        });
      });
    });
  });

  var box = document.getElementById("wk-import");
  if (box) {
    var btn = box.querySelector("[data-wk-import-start]");
    var bar = box.querySelector("progress");
    var status = box.querySelector(".wk-import__status");
    btn.addEventListener("click", function () {
      btn.disabled = true;
      var first = box.dataset.done === "1";
      (function step() {
        var body = new FormData();
        body.append("action", "wk_import_step");
        body.append("_ajax_nonce", box.dataset.nonce);
        if (first) body.append("restart", "1");
        first = false;
        fetch(window.ajaxurl, { method: "POST", body: body, credentials: "same-origin" })
          .then(function (r) { return r.json(); })
          .then(function (j) {
            if (!j.success) throw new Error(j.data || "تعذّر الاستيراد");
            bar.value = j.data.progress;
            status.textContent = j.data.message;
            if (j.data.done) { btn.disabled = false; btn.textContent = "إعادة الاستيراد"; box.dataset.done = "1"; } else step();
          })
          .catch(function (err) {
            status.textContent = "توقّف الاستيراد: " + err.message + " — اضغط الزر للمتابعة من حيث توقّف.";
            box.dataset.done = "0";
            btn.disabled = false;
          });
      })();
    });
  }
})();
