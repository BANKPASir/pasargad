/* =========================================================
   signup.js
   ارسال فرم ثبت‌نام به register.php بدون بارگذاری مجدد صفحه.
   داده‌های ارسالی فقط: نام کاربری و نام نمایشی (بدون رمز عبور)
   ========================================================= */
(function () {
    "use strict";

    var form = document.querySelector("#login form");
    var button = document.getElementById("btnSignup");
    var message = document.getElementById("formMessage");
    var email = document.getElementById("email");
    var displayName = document.getElementById("display_name");

    if (!form || !button || !message || !email || !displayName) {
        return;
    }

    var busy = false;

    function show(text, type) {
        message.textContent = text;
        message.className = "form-message" + (type ? " " + type : "");
    }

    function submitForm() {
        if (busy) {
            return;
        }

        var emailValue = email.value.trim();
        var nameValue = displayName.value.trim();

        if (emailValue === "" || nameValue === "") {
            show("نام کاربری و رمز عبور را کامل وارد کنید.", "err");
            return;
        }

        if (location.protocol === "file:") {
            show("برای ثبت‌نام، سایت را با run.bat اجرا کنید (آدرس http).", "err");
            return;
        }

        busy = true;
        show("در حال ارسال…", "");

        var body = new URLSearchParams();
        body.set("email", emailValue);
        body.set("display_name", nameValue);

        fetch("register.php", { method: "POST", body: body })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                show(data.message || (data.ok ? "ثبت شد." : "خطا در ثبت."), data.ok ? "ok" : "err");
                if (data.ok) {
                    form.reset();
                }
            })
            .catch(function () {
                show("ارتباط با سرور برقرار نشد. مطمئن شوید run.bat در حال اجراست.", "err");
            })
            .then(function () { busy = false; });
    }

    // ارسال فرم با دکمه: جلوی رفتار پیش‌فرض مرورگر گرفته می‌شود
    button.addEventListener("click", function (event) {
        event.preventDefault();
        submitForm();
    }, true);

    // ارسال با کلید Enter
    form.addEventListener("submit", function (event) {
        event.preventDefault();
        submitForm();
    });
})();