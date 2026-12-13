(function () {
  var form = document.getElementById("authForm");
  if (!form) return;
  var smsUrl = form.getAttribute("data-sms") || "server/sms.php";
  var mode = form.getAttribute("data-mode") === "register" ? "register" : "login";
  var status = document.getElementById("authStatus");
  var sendBtn = document.getElementById("sendOtp");
  var phone = document.getElementById("phone");
  var code = document.getElementById("otp");
  var nameInput = form.querySelector('input[name="name"]');
  var staffCodeInput = form.querySelector('input[name="staff_code"]');
  var roleInputs = form.querySelectorAll('input[name="role"]');

  function role() {
    var selected = form.querySelector('input[name="role"]:checked');
    return selected ? selected.value : "customer";
  }

  function setStatus(text, ok) {
    if (!status) return;
    status.hidden = false;
    status.textContent = text;
    status.className = "auth-status" + (ok ? " is-ok" : " is-err");
  }

  function syncStaffField() {
    if (!staffCodeInput) return;
    var wrap = staffCodeInput.closest(".auth-field");
    var show = role() === "staff";
    if (wrap) wrap.hidden = !show;
    staffCodeInput.required = show;
  }

  function post(action, body) {
    return fetch(smsUrl + "?action=" + encodeURIComponent(action), {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify(body),
    }).then(function (res) {
      return res.json().then(function (data) {
        return { ok: res.ok && data && data.ok === true, data: data };
      });
    });
  }

  if (sendBtn && phone) {
    sendBtn.addEventListener("click", function () {
      sendBtn.disabled = true;
      var body = { phone: phone.value, role: role() };
      if (role() === "staff" && staffCodeInput) {
        body.staff_code = staffCodeInput.value;
      }
      post("send-otp", body)
        .then(function (result) {
          setStatus((result.data && result.data.message) || "خطا در ارسال کد", result.ok);
        })
        .catch(function () {
          setStatus("سرور پیامک در دسترس نیست. PHP روی پوشه server را اجرا کنید.", false);
        })
        .then(function () {
          sendBtn.disabled = false;
        });
    });
  }

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    var next = role() === "staff" ? "staff.html" : "membership.html";
    var body = {
      phone: phone.value,
      role: role(),
      code: code.value,
      mode: mode,
      name: nameInput ? nameInput.value : "",
      send_install: true,
      url: window.location.origin + "/" + next,
    };
    if (role() === "staff" && staffCodeInput) {
      body.staff_code = staffCodeInput.value;
    }
    post("verify-otp", body)
      .then(function (result) {
        if (!result.ok) {
          setStatus((result.data && result.data.message) || "تأیید ناموفق", false);
          return;
        }
        try {
          sessionStorage.setItem(
            "parzin_auth",
            JSON.stringify({
              role: role(),
              phone: phone.value,
              name: nameInput ? nameInput.value : "",
              mode: mode,
              at: Date.now(),
            })
          );
        } catch (err) {}
        setStatus((result.data && result.data.message) || "تأیید شد.", true);
        window.location.href = next;
      })
      .catch(function () {
        setStatus("ارتباط با سرور پیامک برقرار نشد.", false);
      });
  });

  roleInputs.forEach(function (input) {
    input.addEventListener("change", syncStaffField);
  });
  syncStaffField();
})();
