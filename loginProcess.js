
(function () {
    "use strict";
    var initialFocusElementId = document.body ? document.body.getAttribute("data-initial-focus") : null;
    if (!initialFocusElementId) {
        return;
    }
    function applyInitialFocus() {
        var targetElement = document.getElementById(initialFocusElementId);
        if (targetElement) {
            targetElement.focus();
        }
    }
    // Focus is moved on window.load so the page <title> is announced first and is not interrupted.
    // The readyState check covers the case where this script is parsed after the document has loaded.
    if (document.readyState === "complete") {
        applyInitialFocus();
    } else {
        window.addEventListener("load", applyInitialFocus);
    }
})();

// loginProcess.js is shared by several login views; #btnLoginProcess only exists on LoginProcess.
var loginProcessButton = document.getElementById("btnLoginProcess");
if (loginProcessButton) {
    loginProcessButton.addEventListener("click", function () {
        clearTimerStorage();
        $('#login form').submit();
    });
}

function clearTimerStorage() {
    localStorage.removeItem('loginTimerBtn');
}
function fixIOSTextInput(arg) {
    $(arg).attr("type", "password");
}
function fixIOSInputFocus(arg) {
    if ($(arg).val() === "") {
        $(arg).attr("type", "text");
    }
}
