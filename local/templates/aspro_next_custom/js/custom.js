/*
You can use this file with your scripts.
It will not be overwritten when you upgrade solution.
*/

/*!
 * jQuery Cookie Plugin v1.4.1
 * https://github.com/carhartl/jquery-cookie
 *
 * Copyright 2013 Klaus Hartl
 * Released under the MIT license
 */
(function (factory) {
    if (typeof define === 'function' && define.amd) {
        // AMD
        define(['jquery'], factory);
    } else if (typeof exports === 'object') {
        // CommonJS
        factory(require('jquery'));
    } else {
        // Browser globals
        factory(jQuery);
    }
}(function ($) {

    var pluses = /\+/g;

    function encode(s) {
        return config.raw ? s : encodeURIComponent(s);
    }

    function decode(s) {
        return config.raw ? s : decodeURIComponent(s);
    }

    function stringifyCookieValue(value) {
        return encode(config.json ? JSON.stringify(value) : String(value));
    }

    function parseCookieValue(s) {
        if (s.indexOf('"') === 0) {
            // This is a quoted cookie as according to RFC2068, unescape...
            s = s.slice(1, -1).replace(/\\"/g, '"').replace(/\\\\/g, '\\');
        }

        try {
            // Replace server-side written pluses with spaces.
            // If we can't decode the cookie, ignore it, it's unusable.
            // If we can't parse the cookie, ignore it, it's unusable.
            s = decodeURIComponent(s.replace(pluses, ' '));
            return config.json ? JSON.parse(s) : s;
        } catch(e) {}
    }

    function read(s, converter) {
        var value = config.raw ? s : parseCookieValue(s);
        return $.isFunction(converter) ? converter(value) : value;
    }

    var config = $.cookie = function (key, value, options) {

        // Write

        if (value !== undefined && !$.isFunction(value)) {
            options = $.extend({}, config.defaults, options);

            if (typeof options.expires === 'number') {
                var days = options.expires, t = options.expires = new Date();
                t.setTime(+t + days * 864e+5);
            }

            return (document.cookie = [
                encode(key), '=', stringifyCookieValue(value),
                options.expires ? '; expires=' + options.expires.toUTCString() : '', // use expires attribute, max-age is not supported by IE
                options.path    ? '; path=' + options.path : '',
                options.domain  ? '; domain=' + options.domain : '',
                options.secure  ? '; secure' : ''
            ].join(''));
        }

        // Read

        var result = key ? undefined : {};

        // To prevent the for loop in the first place assign an empty array
        // in case there are no cookies at all. Also prevents odd result when
        // calling $.cookie().
        var cookies = document.cookie ? document.cookie.split('; ') : [];

        for (var i = 0, l = cookies.length; i < l; i++) {
            var parts = cookies[i].split('=');
            var name = decode(parts.shift());
            var cookie = parts.join('=');

            if (key && key === name) {
                // If second argument (value) is a function it's a converter...
                result = read(cookie, value);
                break;
            }

            // Prevent storing a cookie that we couldn't decode.
            if (!key && (cookie = read(cookie)) !== undefined) {
                result[name] = cookie;
            }
        }

        return result;
    };

    config.defaults = {};

    $.removeCookie = function (key, options) {
        if ($.cookie(key) === undefined) {
            return false;
        }

        // Must not alter options, thus extending a fresh object...
        $.cookie(key, '', $.extend({}, options, { expires: -1 }));
        return !$.cookie(key);
    };

}));

$(function() {
    // Проверяем запись в куках о посещении
    if (!$.cookie('cookies_modal')) {
        // если cookie не установлен, выводим блок
        // setTimeout("document.querySelector('.modal-cookie').style.display='inline-block'");
        setTimeout(function () {
            $(".modal-block").addClass('modal-open');
            $(".modal-black-wrapper").addClass('modal-open');
        }, 3000);
        $.cookie('cookies_modal', true, {
            // Время хранения cookie в днях
            expires: 3000,
            path: '/'
        });
    }
});

$(document).ready(function () {
//close popup
$('.modal-block').on('click', function(event){
    if( $(event.target).is('.close-modal') || $(event.target).is('.modal-black-wrapper') ) {
        event.preventDefault();
        $(this).removeClass('modal-open');
        $('.modal-black-wrapper').removeClass('modal-open');
    }
});

//close popup when clicking the esc keyboard button
$(document).keyup(function(event){
    if(event.which=='27'){
        $('.modal-block').removeClass('modal-open');
        $('.modal-black-wrapper').removeClass('modal-open');
    }
});

//close popup when clicking black wrapper
$('.modal-black-wrapper').on('click', function(event){
    event.preventDefault();
    $('.modal-block').removeClass('modal-open');
    $('.modal-black-wrapper').removeClass('modal-open');
});




$('.header-custom__toggle').click(function() {
	if ($('.header-custom__menu').hasClass('active')) {
		$('.header-custom__menu').removeClass('active');
		$('.header-custom__toggle').addClass('closed');
        $('body').removeClass('disable_scroll_active_mobile_menu');
	} else {
		$('.header-custom__menu').addClass('active');
		$('.header-custom__toggle').removeClass('closed');
        $('body').addClass('disable_scroll_active_mobile_menu');
	}
})

if(window.innerWidth>1200)
  $('.header-custom__item').hover(
    function() {
      if($(this).hasClass('has-submenu')){
        $(this).addClass('submenu-active');
        $('.header-custom').addClass('overlay');
      }
        return false;
    },
    function() {
      if($(this).hasClass('has-submenu')){
        $(this).removeClass('submenu-active');
        $('.header-custom').removeClass('overlay');
      }
        return false;
    }
  );
else
  $('.header-custom__item').click(
    function() {
        $(this).toggleClass('submenu-active');
    }
  );
});





jQuery(document).ready(function($){
    //open popup
    $('.unique-bouquet__btn-modal-open').on('click', function(event){
        event.preventDefault();
        $('.unique-bouquet__modal-block').addClass('modal-open');
        $('.unique-bouquet__modal-black-wrapper').addClass('modal-open');
    });
    //close popup
    $('.unique-bouquet__modal-block').on('click', function(event){
        if( $(event.target).is('.close-modal') || $(event.target).is('.modal-black-wrapper') ) {
            event.preventDefault();
            $(this).removeClass('modal-open');
            $('.unique-bouquet__modal-black-wrapper').removeClass('modal-open');
        }
    });
    //close popup when clicking the esc keyboard button
    $(document).keyup(function(event){
        if(event.which=='27'){
            $('.unique-bouquet__modal-block').removeClass('modal-open');
            $('.unique-bouquet__modal-black-wrapper').removeClass('modal-open');
        }
    });
    //close popup when clicking black wrapper
    $('.unique-bouquet__modal-black-wrapper').on('click', function(event){
        event.preventDefault();
        $('.unique-bouquet__modal-block').removeClass('modal-open');
        $('.unique-bouquet__modal-black-wrapper').removeClass('modal-open');
    })

    //удаление маски email в оформлении заказа:
    $('#soa-property-2').inputmask('remove');
});

$(document).ready(function(){
	$('.slider-sale').slick({
		autoplay: true,
		autoplaySpeed: 5000,
	});
});