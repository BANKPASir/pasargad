var redirectTime = $("#RedirectTime").val();

$(document).ready(function () {

    (function () {
        const duration = redirectTime; // زمان به ثانیه
        const color = "#f1c40f";

        // ساخت شمارنده
        const counter = document.createElement("div");
        counter.id = "custom-countdown";
        counter.style.position = "fixed";
        counter.style.top = "10px";
        counter.style.left = "10px"; // گوشه سمت چپ
        counter.style.zIndex = "9999";
        counter.style.padding = "4px 15px";
        counter.style.color = color;
        counter.style.fontSize = "11px";
        counter.style.borderRadius = "4px";
        counter.style.border = "1px solid #f1c40f"; // solid border
        counter.style.textAlign = "center";
        counter.style.fontWeight = "normal";
        counter.style.lineHeight = "18px";

        // تابع برای فرمت دقیقه:ثانیه
        function formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${mins}:${secs.toString().padStart(2, '0')}`;
        }

        let timeLeft = duration;
        counter.innerText = `زمان باقیمانده ${formatTime(timeLeft)}`;
        document.body.appendChild(counter);

        const interval = setInterval(() => {
            timeLeft--;
            counter.innerText = `زمان باقیمانده ${formatTime(timeLeft)}`;
            if (timeLeft <= 0) {
                clearInterval(interval);
                counter.innerText = "پایان زمان جلسه";
            }
        }, 1000);
    })();
});