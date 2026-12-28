function preventPersianInput(event) {
    const customRegex = /^[a-zA-Z0-9`~!@#$%^&amp;*()_+\-=\[\]{};':"\\|,.&lt;&gt;\/?]+$/;
    if (!customRegex.test(event.key)) {
        event.preventDefault();
        $(".alert-message").css("display","block");
    } else {
        $(".alert-message").css("display", "none");
    }
}


$("form").each(function () {
    var form = this;

    // Suppress the default bubbles
    form.addEventListener("invalid", function (event) {
        event.preventDefault();
    }, true);

    // Support Safari, iOS Safari, and the Android browser—each of which do not prevent
    // form submissions by default
    $(form).on("submit", function (event) {
        if (!this.checkValidity()) {
            event.preventDefault();
        }
    });
});

$(document).ready(function () {

    $(".enLang").on("keydown", preventPersianInput);

    var loginInput = $(".login-form").find("input");
    $(".message-validation").click(function () {
        var parentThis = $(this).closest('.input-group');
        $(this).css("display", "none");
        $(parentThis).removeClass("error");

    })
    $("#refreshCaptchaMobileNational").click(function () {
        $.post("/captcha/refresh/mobile-national", function () {
            $("#captchaImage").attr('src', '/captcha/mobile-national?' + Math.random());
            $(".captcha-input-item").val('');
        })
        $(this).closest('.captcha-login').find('.input-group').children('input').focus();
    });

    $("#refreshCaptchachangepassword").click(function () {
        $.post("/captcha/refresh/change-password", function () {
            $("#captchaImage").attr('src', '/captcha/change-password?' + Math.random());
            $(".captcha-input-item").val('');
        })
        $(this).closest('.captcha-login').find('.input-group').children('input').focus();
    });

    $("#refreshCaptchaUserPass").click(function () {
        $.post("/captcha/refresh/usr-pss", function () {
            $("#captchaImage").attr('src', '/captcha/usr-pss?' + Math.random());
            $(".captcha-input-item").val('');
        })
        $(this).closest('.captcha-login').find('.input-group').children('input').focus();
    });

    // Tooltip only Text
    $('.masterTooltip').hover(function () {
        // Hover over code
        var title = $(this).attr('title');
        $(this).data('tipText', title).removeAttr('title');
        $('<p class="tooltip"></p>').text(title).appendTo('body').fadeIn('slow');
    }, function () {
        // Hover out code
        $(this).attr('title', $(this).data('tipText'));
        $('.tooltip').remove();
    }).mousemove(function (e) {
        var mousex = e.pageX + 20; //Get X coordinates
        var mousey = e.pageY + 10; //Get Y coordinates
        $('.tooltip').css({ top: mousey, left: mousex })
    });

    // check Strong Password
    var resultCheck;
    $('.checkPassword').keyup(function () {
        resultCheck = $(this).siblings('.result');
        $(resultCheck).html(checkStrength($(this).val()));
    })
    function checkStrength(password) {

        var strength = 0
        if (password.length == 0) {
            return ''
        }

        if (password.length < 6) {
            $(resultCheck).removeClass(':not(.result)')
            $(resultCheck).removeClass('warning')
            $(resultCheck).addClass('danger')
            return 'کوتاه'
        }

        if (password.length > 7) strength += 1

        if (password.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) strength += 1

        if (password.match(/([a-zA-Z])/) && password.match(/([0-9])/)) strength += 1

        if (password.match(/([!,%,&,@,#,$,^,*,?,_,~])/)) strength += 1

        if (password.match(/(.*[!,%,&,@,#,$,^,*,?,_,~].*[!,%,&,@,#,$,^,*,?,_,~])/)) strength += 1


        if (strength < 2) {
            return 'ضعیف'
        } else if (strength == 2) {
            $(resultCheck).removeClass('danger')
            $(resultCheck).removeClass('success')
            $(resultCheck).addClass('warning')
            return 'متوسط'
        } else {
            $(resultCheck).removeClass('warning')
            $(resultCheck).addClass('success')
            return 'قوی'
        }
    }

});



$(document).ready(function () {
    $(document).ready(function () {

        $(".header-footer").click(function () {
            $("#login").addClass("open");
        });
        $('.colse-modal').click(function () {
            $("#login").removeClass("open");
        });
        $('.password-content').keydown(function () {
            $(this).attr("type", "password");
        });
        $('.password-content').focus(function () {
            if ($(this).val() === "") {
                $(this).attr("type", "text");
            }
        });
    });

    $(".info-icon").click(function () {
        $(".tooltip-box").toggle();
    })

    //Allow users to enter numbers only
    $(".numericOnly").bind('keypress', function (e) {
        if (e.keyCode == '9' || e.keyCode == '16') {
            return;
        }
        var code;
        if (e.keyCode) code = e.keyCode;
        else if (e.which) code = e.which;
        if (e.which == 46)
            return false;
        if (code == 8 || code == 46)
            return true;
        if (code < 48 || code > 57)
            return false;
    });

    $(".numericOnly").bind('mouseenter', function (e) {
        var val = $(this).val();
        if (val != '0') {
            val = val.replace(/[^0-9]+/g, "")
            $(this).val(val);
        }
    });


    $(".card-data").keyup(function () {
        if (this.value.length == this.maxLength) {
            const index = $('.card-data').index($(event.target));  //current container
            const nextEl = $('.card-data').eq(index + 1);
            nextEl.focus();
        }
    });
});