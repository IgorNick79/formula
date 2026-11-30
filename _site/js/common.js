const isMobile = window.matchMedia('(max-width: 768px)').matches;

function setCookie(name, value, options = {}) {

  options = {
    path: '/',
    ...options
  };

  if (options.expires instanceof Date) options.expires = options.expires.toUTCString();

  let updatedCookie = encodeURIComponent(name) + "=" + encodeURIComponent(value);

  for (let optionKey in options) {
    updatedCookie += "; " + optionKey;
    let optionValue = options[optionKey];
    if (optionValue !== true) {
      updatedCookie += "=" + optionValue;
    }
  }

  document.cookie = updatedCookie;
}

var data = new Object();

function update_slider() {
  const str = data.mobile ? 'mobile' : 'settings';

  $('.slider').each(function () {
    let flag = true;
    if ($(this).hasClass('nope')) flag = false;
    if (($(this).hasClass('mobile-deny')) && (data.mobile)) flag = false;
    if (($(this).hasClass('desktop-deny')) && (!data.mobile)) flag = false;
    if (!flag) return true;

    const $slider = $(this);

    var settings = {
      draggable: true,
      infinite: true,
      arrows: false,
      swipe: true,
      fade: $slider.hasClass('tween') ? true : false,
      dots: $slider.hasClass('dots') ? true : false,
      adaptiveHeight: false,
      slidesToShow: 1,
    };

    if ($slider.data(str)) {
      $.each($slider.data(str), function (key, val) {
        settings[key] = val;
      });
      if (!settings.slidesToScroll) settings.slidesToScroll = settings.slidesToShow;
    }

    var n = parseInt(settings['slidesToShow']);
    var max = $slider.find('.item').length;

    if (max > n) {
      var $items = $slider.find('.items');
      $items.slick(settings);

      // --- стрелки ---
      $slider.find('.arr.next').off('click.slider').on('click.slider', function () {
        $items.slick('slickNext');
      });
      $slider.find('.arr.prev').off('click.slider').on('click.slider', function () {
        $items.slick('slickPrev');
      });

      // --- hotareas ---
      initHotareas($slider, $items);
    }
  });
}

/* =========================================================
   Hotareas — прозрачные области + стрелки, следующие за курсором
   ========================================================= */
function initHotareas($slider, $items) {
  // 1. Определяем, есть ли hotarea: либо в HTML, либо по классу slider
  let $hotPrev = $slider.find('.hotarea.prev');
  let $hotNext = $slider.find('.hotarea.next');

  // автосоздание, если у слайдера есть класс hotareas
  if ($slider.hasClass('hotareas') && !$hotPrev.length && !$hotNext.length) {
    $slider.append('<div class="hotarea prev"></div><div class="hotarea next"></div>');
    $hotPrev = $slider.find('.hotarea.prev');
    $hotNext = $slider.find('.hotarea.next');
  }

  // если hotarea нет ни в HTML, ни по классу — ничего не делаем
  if (!$hotPrev.length && !$hotNext.length) return;

  // 2. Стрелки
  let $arrPrev = $slider.find('.arr.prev');
  let $arrNext = $slider.find('.arr.next');

  if (!$arrPrev.length && !$arrNext.length) return; // некуда показывать

  // защита от повторной инициализации (при ресайзе)
  if ($slider.data('hotarea-init')) return;
  $slider.data('hotarea-init', true);

  // 4. Логика следования за курсором
  const LERP = 0.18;
  let mx = 0, my = 0;   // цель (курсор)
  let x = 0, y = 0;     // текущая позиция стрелки
  let active = null;    // DOM-элемент активной стрелки
  let raf = null;

  function tick() {
    if (!active) { raf = null; return; }
    x += (mx - x) * LERP;
    y += (my - y) * LERP;
    active.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
    raf = requestAnimationFrame(tick);
  }

  function show($arrow, e) {
    active = $arrow[0];
    mx = x = e.clientX;
    my = y = e.clientY;
    active.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
    $arrow.addClass('active');
    if (!raf) raf = requestAnimationFrame(tick);
  }

  function hide($arrow) {
    $arrow.removeClass('active');
    if (active === $arrow[0]) active = null;
  }

  function bind($hot, $arrow, method) {
    if (!$hot.length || !$arrow.length) return;

    $hot
      .off('.hotarea')
      .on('mouseenter.hotarea', function (e) { show($arrow, e); })
      .on('mousemove.hotarea',  function (e) { mx = e.clientX; my = e.clientY; })
      .on('mouseleave.hotarea', function ()  { hide($arrow); })
      .on('click.hotarea',      function ()  { $items.slick(method); });
  }

  bind($hotPrev, $arrPrev, 'slickPrev');
  bind($hotNext, $arrNext, 'slickNext');
}

function close_menu() {
  if ($('body').hasClass('menu-opened')) {
      $('body').removeClass('menu-opened');
      $('.mega-menu.active, nav.menu li.active').removeClass('active');
    }
}

function eventOpenSelect(flag) {
  data["select_bind"] = flag;
  if (flag) {
    $(document).bind('mouseup', function(e){
      let div = $('.select.open');
      if (div.length == 0) return;
      if ( !div.is(e.target) && div.has(e.target).length === 0 ) {
        div.removeClass('open');
        if ($('.select.open').length==0 && data["select_bind"]) eventOpenSelect(false);
      }
    });
  } else {
    $(document).unbind('mouseup');
  }
}

$(document).ready(function() {
    $(document).on('click', '.select-trigger', function(e) {
        e.stopPropagation();
        let ob = $(this).closest('.select');
        if (ob.hasClass('disabled')) return;

        if (!ob.hasClass('open')) {
            $('.select').not(ob).removeClass('open');
            ob.addClass('open');
            if (!data["select_bind"]) eventOpenSelect(true);
        } else {
            ob.removeClass('open');
            if (!$('.select.open').length && data["select_bind"]) eventOpenSelect(false);
        }
    });

    /* Уровень 2. Выбор пункта — базовое поведение для ЛЮБОГО .select */
    $(document).on('click', '.select-lay li', function(e) {
        e.preventDefault();
        let $li = $(this);
        if ($li.hasClass('active')) return;

        let $select = $li.closest('.select');
        let value   = $li.data('value');
        let order   = $li.data('order');

        /* Общее для всех: переставить active, обновить title, закрыть */
        $select.find('.select-lay li').removeClass('active');
        $li.addClass('active');
        $select.find('.title').text($li.find('span').text());
        $select.removeClass('open');
        if (data["select_bind"]) eventOpenSelect(false);

        /* Уровень 3. Специфичное — по data-атрибутам */
        dispatchSelectAction($select, value, order, $li);
    });

    /* Уровень 3. Диспетчер — сюда добавляете новые типы селектов */
    function dispatchSelectAction($select, value, order, $li) {

        /* Сортировка */
        if ($select.is('[data-sort-select]')) {
            handleSortSelect($select, value, order);
            return;
        }

    }

    /* Сортировка: URL + перезагрузка или AJAX */
    function handleSortSelect($select, sortField, order) {
        if (!sortField) return;
        order = order || 'asc';

        let url = new URL(window.location.href);
        url.searchParams.set('sort', sortField);
        url.searchParams.set('order', order);
        url.searchParams.delete('PAGEN_1');

        let ajaxMode = $select.data('ajax-sort') === 'Y';
        if (ajaxMode) {
            url.searchParams.set('sort_ajax', 'Y');
            loadContentAjax(url.toString());
        } else {
            window.location.href = url.toString();
        }
    }

    /* AJAX-обновление контейнера товаров */
    function loadContentAjax(url) {
        var $wrapper = $('#catalog-products');
        if (!$wrapper.length) { window.location.href = url; return; }

        $wrapper.addClass('loading');

        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'html',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(html) {
                var $new = $('<div>').append($.parseHTML(html)).find('#catalog-products').first();
                if ($new.length) {
                    $wrapper.html($new.html());
                    if (window.BX) {
                        var ob = BX.processHTML($new.html());
                        BX.ajax.processScripts(ob.SCRIPT);
                    }
                }
                if (window.history && history.pushState) {
                    history.pushState(null, '', url);
                }
                $wrapper.removeClass('loading');
            },
            error: function() {
                $wrapper.removeClass('loading');
                window.location.href = url;
            }
        });
    }
});

$(function () {
  // состояние: какой слой сейчас видим
  let visibleLayer = 'a'; // 'a' или 'b'
  const $menu = $('#menu-collection');

  function showImage(src, title) {
    // индексы: какой слой сейчас активен, какой — прячем
    const $visible = $menu.find('.item-' + visibleLayer);
    const $hidden  = $menu.find('.item-' + (visibleLayer === 'a' ? 'b' : 'a'));

    // если эта же картинка уже показана — выходим
    if ($visible.find('img').attr('src') === src) return;

    const preloader = new Image();
    preloader.onload = function () {
      // ставим src в скрытый слой (картинка уже в кэше — покажется мгновенно)
      $hidden.find('img').attr('src', src);
      $hidden.find('.display').html(title)
      // своп: переключаем active
      $visible.removeClass('active');
      $hidden.addClass('active');

      // меняем "указатель" видимого слоя
      visibleLayer = visibleLayer === 'a' ? 'b' : 'a';
    };
    preloader.src = src;
  }

  // hover по пунктам
  let hoverToken = 0;
  $menu.find('.block-main li').on('mouseenter', function () {
    const src = $(this).data('src');
    if (!src) return;
    const title = $(this).html();
    const token = ++hoverToken;
    setTimeout(function () {
      if (token !== hoverToken) return;
      showImage(src, title);
    }, 100);
  });
});


$(function () {
  var $top = $('.header');
  var lastY = $(window).scrollTop();
  var threshold = 20;

  $(window).on('scroll', function () {
    var y = $(window).scrollTop();
    var diff = lastY - y;

    if (y <= $(window).height()) {
      $top.removeClass('fixed');
    } else if (diff > threshold) {
      $top.addClass('fixed');
    } else if (diff < -threshold) {
      $top.removeClass('fixed');
    }

    lastY = y;
  });
});

$(document).ready( function() {
  update_slider();


   $('nav.menu li').mouseenter(function () {
    if ($(this).hasClass('active')) return;

    const menu = $(this).data('menu') || '';
    if (menu === '') {
      close_menu();
      return;
    }

    const $body = $('body');
    const alreadyOpened = $body.hasClass('menu-opened');
    const $menus = $('.mega-menu');
    const $next = $('#' + menu);

    if (!alreadyOpened) $body.addClass('menu-opened');

    // если меню уже открыто — глушим transition, переключаем мгновенно
    if (alreadyOpened) $menus.addClass('no-transition');

    $menus.removeClass('active').attr('aria-hidden', true);
    $next.addClass('active').attr('aria-hidden', false);

    // снимаем no-transition в следующем кадре, чтобы будущие анимации работали
    if (alreadyOpened) {
      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          $menus.removeClass('no-transition');
        });
      });
    }

    $('nav.menu li.active')
      .removeClass('active')
      .attr('aria-expanded', false);

    $(this)
      .addClass('active')
      .attr('aria-expanded', true);
  });

  $('.topline').mouseenter(function () {
    close_menu();
  });
  $(document).on('keydown', function (e) {
    if (e.key === 'Escape' || e.keyCode === 27) {
      close_menu();
    }
  });


  let animating = false;
  $('.search-trigger').click(function(){
    if (animating) return;
    animating = true;
    $('body').toggleClass('show-search');
    setTimeout(function () {
      animating = false;
    }, 300);
  });

  let scrollbarSet = false;
  $('.cart-trigger').click(function(){
    if (!scrollbarSet) {
      const sw = window.innerWidth - document.documentElement.clientWidth;
      document.documentElement.style.setProperty('--scrollbar-width', sw + 'px');
      scrollbarSet = true;
    }
    if (animating) return false;
    animating = true;
    $('body').toggleClass('show-cart');
    setTimeout(function () {
      animating = false;
    }, 300);
    return false;
  });

  // Делегирование события: обработчик вешаем на контейнер .sizes, а ловим клик по button внутри.
  $('.sizes').on('click', 'button', function () {
    var $btn   = $(this);
    var $group = $btn.closest('.sizes');

    if ($btn.hasClass('active')) return;

    $group.find('button')
      .removeClass('active')
      .attr('aria-pressed', 'false');
    $btn
      .addClass('active')
      .attr('aria-pressed', 'true');
  });


  $('.viewtype .item').click(function(){
    if (!$(this).hasClass('active')) {
      $(this).addClass('active').siblings().removeClass('active');
      $('.content').removeClass('view-grid');
      if ($(this).data('view') == 'grid') $('.content').addClass('view-grid');
    }
  });

  if ($('.spoiler').length) {
    $('.spoiler .more a').click(function(){
      $(this).closest('.block').removeClass('spoiler');
      return false;
    });
  }

  if ($('.accordeon').length) {
    $('.accordeon .heading').click(function(){
      let tab = $(this).closest('.tab-item');
      if (tab.hasClass('active')) {
        tab.removeClass('active');
      } else {
        $('.accordeon .tab-item').removeClass('active');
        tab.toggleClass('active');
      }
    });
  }

  if ($('.section-hero').length) {
    const scaleRatio = .15;
    $(window).on('scroll', function() {
      let scrollTop = $(this).scrollTop();
      if (!data.windowHeight) data.windowHeight = $(this).height();

      var progress = Math.min(scrollTop / data.windowHeight, 1);
      var scale = 1 + progress * scaleRatio;
      console.log(scale);

      $('.section-hero .im img').css('transform', 'scale(' + scale + ')');
    });
  }

  if ($('.input').length) {
    $('.input').on('focus', function () {
      var $input = $(this);
      var $field = $input.closest('.inputbox');

      // создаём label, если его ещё нет
      if (!$field.find('.form-label').length) {
        let text = $input.attr('placeholder') || '';
        if (text != "" && $input.hasClass('req')) text += '*';
        $('<div class="form-label"></div>')
          .text(text)
          .insertAfter($input);
      }

      $field.addClass('is-active');
    });

    $('.input').on('blur', function () {
      $(this).closest('.inputbox').removeClass('is-active');
    });
  }
});

$(function () {
  const $tabs = $('.ui.l li');
  const $sections = $('.section-collection');
  let isScrolling = false;

  // Автоподстановка id, если у секции его нет —
  // берём id из data-target соответствующего пункта меню
  $sections.each(function (i) {
    const $sec = $(this);
    if (!$sec.attr('id')) {
      const target = $tabs.eq(i).data('target');
      if (target) $sec.attr('id', target.replace('#', ''));
    }
  });

  // 1. Клик — плавный скролл к секции по её id
  $tabs.on('click', function () {
    const target = $(this).data('target');
    const $target = $(target);
    if (!$target.length) return;

    $tabs.removeClass('active');
    $(this).addClass('active');

    isScrolling = true;

    $('html, body').animate(
      { scrollTop: $target.offset().top },
      600,
      function () { isScrolling = false; }
    );
  });

  // 2. Скролл — активный пункт по видимой секции
  $(window).on('scroll', function () {
    if (isScrolling) return;

    const scrollPos = $(window).scrollTop() + $(window).height() / 3;
    let currentId = null;

    $sections.each(function () {
      if ($(this).offset().top <= scrollPos) {
        currentId = $(this).attr('id');
      }
    });

    if (!currentId) return;

    $tabs.removeClass('active')
         .filter('[data-target="#' + currentId + '"]')
         .addClass('active');
  });
});