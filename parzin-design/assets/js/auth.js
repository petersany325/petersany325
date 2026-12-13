(function () {
  var form = document.getElementById("authForm");
  if (!form) return;
  var smsUrl = form.getAttribute("data-sms") || "server/sms.php";
  var status = document.getElementById("authStatus");
  var sendBtn = document.getElementById("sendOtp");
  var phone = document.getElementById("phone");
  var code = document.getElementById("otp");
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
      post("send-otp", { phone: phone.value, role: role() })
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
    post("verify-otp", { phone: phone.value, role: role(), code: code.value })
      .then(function (result) {
        if (!result.ok) {
          setStatus((result.data && result.data.message) || "تأیید ناموفق", false);
          return;
        }
        var next = role() === "staff" ? "staff.html" : "membership.html";
        setStatus("ورود تأیید شد. لینک نصب پیامک می‌شود.", true);
        post("send-install", { phone: phone.value, url: window.location.origin + "/" + next })
          .catch(function () { return null; })
          .then(function () {
            window.location.href = next;
          });
      })
      .catch(function () {
        setStatus("ارتباط با سرور پیامک برقرار نشد.", false);
      });
  });

  roleInputs.forEach(function (input) {
    input.addEventListener("change", function () {});
  });
})();
