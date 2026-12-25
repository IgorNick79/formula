const isMb = window.matchMedia('(max-width: 768px)').matches;

(function () {
  const phoneFields = 'form input:is([type="tel"], .phone, .phone_input, [autocomplete="tel"]):not([readonly], [type="hidden"])';

  function normalizePhone(value) {
    const digits = String(value).replace(/\D/g, '');
    return /^[78]\d{10}$/.test(digits) ? digits.slice(1) : value;
  }

  function applyPhoneMask(input) {
    if (input.inputmask || !window.jQuery?.fn.inputmask) return;
    window.jQuery(input).inputmask({
      mask: '+7 (999) 999-99-99',
      showMaskOnHover: false,
      clearIncomplete: true,
      onBeforeMask: normalizePhone,
      onBeforePaste: normalizePhone
    });
  }

  window.formulaApplyPhoneMasks = root => root.querySelectorAll(phoneFields).forEach(applyPhoneMask);
  window.formulaApplyPhoneMasks(document);
  document.addEventListener('focusin', event => {
    if (event.target.matches(phoneFields)) applyPhoneMask(event.target);
  });
})();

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
  const str = isMb ? 'mobile' : 'settings';

  $('.slider').each(function () {
    let flag = true;
    if ($(this).hasClass('nope')) flag = false;
    if (($(this).hasClass('mobile-deny')) && (isMb)) flag = false;
    if (($(this).hasClass('desktop-deny')) && (!isMb)) flag = false;
    if (!flag) return true;

    const $slider = $(this);

    var settings = {
      draggable: true,
      infinite: $slider.hasClass('edges') ? false : true,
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
function initHotareas($slider, $items, navigate) {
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
      .on('click.hotarea',      function ()  {
        if (navigate) navigate(method === 'slickNext' ? 1 : -1);
        else $items.slick(method);
      });
  }

  bind($hotPrev, $arrPrev, 'slickPrev');
  bind($hotNext, $arrNext, 'slickNext');
}

function close_menu() {
  if ($('body').hasClass('menu-opened')) {
      $('body').removeClass('menu-opened');
      $('.mega-menu.active').removeClass('active').attr('aria-hidden', 'true').prop('inert', true);
      $('nav.menu li[aria-expanded="true"]').removeClass('active').attr('aria-expanded', 'false');
      $('nav.menu li:has(a[aria-current])').addClass('active');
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

        if ($select.find('button[data-filter-apply]').length) return;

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
  $('[data-menu-preview]').each(function () {
    const $menu = $(this);
    let previewToken = 0;

    $menu.find('li[data-src]').on('mouseenter focusin', function () {
      const item = this;
      const {src, title, text, previewPosition} = item.dataset;
      const token = ++previewToken;
      if (!src) return;

      const $layers = $menu.find('.item-a, .item-b');
      const $visible = $layers.filter('.active');
      if ($visible.find('img').attr('src') === src) return;

      setTimeout(function () {
        if (token !== previewToken) return;
        const preloader = new Image();
        preloader.onload = function () {
          if (token !== previewToken || !$menu.hasClass('active')) return;
          const $hidden = $layers.not('.active');
          $hidden.find('img').attr('src', src).css('object-position', previewPosition || '');
          $hidden.find('.display').text(title || item.textContent.trim());
          $hidden.find('.body').text(title ? text || '' : '');
          $visible.removeClass('active');
          $hidden.addClass('active');
          $menu.find('[data-preview-selected]').removeAttr('data-preview-selected');
          if (title) item.setAttribute('data-preview-selected', '');
        };
        preloader.src = src;
      }, 100);
    });
  });
});


$(function () {
  const header = document.querySelector('.header');
  const desktop = matchMedia('(min-width: 1000px)');
  let lastY = window.scrollY;
  const floatingActions = document.querySelector('.floating-actions');
  if (floatingActions) {
    const updateActions = () => {
      floatingActions.hidden = window.scrollY < window.innerHeight;
    };
    updateActions();
    window.addEventListener('scroll', updateActions, { passive: true });
    window.addEventListener('resize', updateActions);
    window.addEventListener('pageshow', updateActions);
    floatingActions.querySelector('button').addEventListener('click', () => {
      const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      window.scrollTo({ top: 0, behavior: reducedMotion ? 'instant' : 'smooth' });
    });
  }
  if (!header) return;
  const topline = header.querySelector('.topline');
  let restoreTimer;
  function restoreHeader() {
    clearTimeout(restoreTimer);
    header.classList.remove('fixed', 'is-pinned', 'with-topline');
    if (topline) topline.inert = false;
  }
  function updateHeader(event) {
    const y = window.scrollY;
    const delta = y - lastY;
    lastY = y;
    if (!desktop.matches) {
      if (event?.type !== 'scroll') return;
      if (y <= $(window).height() || delta > 20) header.classList.remove('fixed');
      else if (delta < -20) header.classList.add('fixed');
      return;
    }
    if (!topline) return;
    if (y < window.innerHeight) {
      if (!header.classList.contains('fixed')) return;
      if (y <= header.offsetHeight || matchMedia('(prefers-reduced-motion: reduce)').matches) {
        restoreHeader();
      } else if (header.classList.contains('is-pinned')) {
        header.classList.remove('is-pinned', 'with-topline');
        topline.inert = true;
        restoreTimer = setTimeout(restoreHeader, 320);
      }
      return;
    }
    clearTimeout(restoreTimer);
    if (!header.classList.contains('fixed')) {
      header.classList.add('fixed');
      // Establish the offscreen position before sliding in the compact row.
      header.getBoundingClientRect();
    }
    if (!header.classList.contains('is-pinned') || delta > 0) {
      header.classList.remove('with-topline');
    } else if (delta < 0) {
      header.classList.add('with-topline');
    }
    header.classList.add('is-pinned');
    topline.inert = !header.classList.contains('with-topline');
  }
  desktop.addEventListener('change', () => { restoreHeader(); updateHeader(); });
  window.addEventListener('scroll', updateHeader, { passive: true });
  window.addEventListener('resize', updateHeader);
  window.addEventListener('pageshow', updateHeader);
  updateHeader();
});

$(document).ready( function() {
  update_slider();


  $('.mega-menu[aria-hidden="true"]').prop('inert', true);
  $('nav.menu li').on('mouseenter focusin', function () {
    if ($(this).attr('aria-expanded') === 'true') return;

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

    $menus.removeClass('active').attr('aria-hidden', 'true').prop('inert', true);
    $next.addClass('active').attr('aria-hidden', 'false').prop('inert', false);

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
      if (!tab.length) return;
      if (tab.hasClass('active')) {
        tab.removeClass('active');
        tab.children('button[aria-expanded]').attr('aria-expanded', 'false');
      } else {
        $('.accordeon .tab-item.active').removeClass('active')
          .children('button[aria-expanded]').attr('aria-expanded', 'false');
        tab.addClass('active').children('button[aria-expanded]').attr('aria-expanded', 'true');
      }
    });
  }

  if ($('.input').length) {
    $('.input').on('focus', function () {
      var $input = $(this);
      var $field = $input.closest('.inputbox');

      if ($field.hasClass('floating-label-field')) return;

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
  // В старой разметке контактов часы иногда повторяются последней строкой адреса.
  document.querySelectorAll('.section-contact .block-item:first-child .editorial').forEach(address => {
    const hours = address.querySelector('p + p');
    if (!hours) return;
    const line = hours.previousElementSibling.lastChild;
    if (line && line.previousSibling?.nodeName === 'BR' && line.textContent.trim() === hours.textContent.trim()) {
      line.previousSibling.remove();
      line.remove();
    }
  });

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

    let destination = $target.offset().top;
    const anchor = this.closest('.section-anchor');
    if (anchor && matchMedia('(min-width: 1000px)').matches) {
      const photo = $target.is('.section-contact') && $target[0].querySelector('.images');
      if (photo) {
        const rect = photo.getBoundingClientRect();
        destination = window.scrollY + rect.top + (rect.height - window.innerHeight) / 2;
      } else {
        const styles = getComputedStyle(document.body);
        const compact = parseFloat(styles.getPropertyValue('--compact-nav-height')) || 0;
        const extra = destination < window.scrollY ? parseFloat(styles.getPropertyValue('--compact-topline-height')) || 0 : 0;
        destination -= anchor.offsetHeight;
        if (destination >= window.innerHeight) destination -= compact + extra;
      }
    }
    $('html, body').stop(true).animate(
      { scrollTop: destination },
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

(function () {
    var toc = document.querySelector('.toc-list');
    if (!toc) return;

    /* Высота фиксированной шапки, если она есть */
    var OFFSET = 100;

    toc.addEventListener('click', function (e) {
        var a = e.target.closest('a[href^="#"]');
        if (!a) return;

        var id = a.getAttribute('href').slice(1);
        if (!id) return;

        var target = document.getElementById(id);
        if (!target) return;

        e.preventDefault();

        var top = target.getBoundingClientRect().top + window.pageYOffset - OFFSET;
        window.scrollTo({ top: top, behavior: 'smooth' });

        if (window.history && history.pushState) {
            history.pushState(null, '', '#' + id);
        }
    });
})();


(function () {
    'use strict';

    function formatPriceBlock(priceNew, priceOld) {
        if (!priceOld) return { html: priceNew, hasOld: false };

        var el = document.createElement('span');
        el.className = 'muted old-price';
        el.style.textDecoration = 'line-through';
        el.textContent = priceOld;

        return {
            html: '<span class="muted" style="text-decoration:line-through;">'
                  + el.textContent.replace(/[<>&]/g, function (c) {
                        return { '<': '&lt;', '>': '&gt;', '&': '&amp;' }[c];
                    })
                  + '</span> ' + priceNew,
            hasOld: true
        };
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.sizes button[data-offer-id]');
        if (!btn) return;
        e.preventDefault();

        var $sizes   = btn.closest('.sizes');
        var product = btn.closest('.section-product .product-item');
        var $buy = btn.closest('.buy')?.querySelector('[data-catalog-buy], .to-cart');
        if ($buy?.classList.contains('cart-loading')) return;
        var $item    = btn.closest('.catalog .item');
        var offerId  = btn.getAttribute('data-offer-id');
        var priceNew = btn.getAttribute('data-price')     || '';
        var priceOld = btn.getAttribute('data-price-old') || '';

        if (!offerId || (!$buy && !product)) return;

        /* 1. active state */
        $sizes.querySelectorAll('button').forEach(function (b) {
            b.classList.remove('active');
            b.setAttribute('aria-pressed', 'false');
        });
        btn.classList.add('active');
        btn.setAttribute('aria-pressed', 'true');

        /* 2. Показываем штатную кнопку выбранного предложения */
        product?.querySelectorAll('[data-offer-basket]').forEach(function (action) {
            action.hidden = action.dataset.offerBasket !== offerId;
        });
        if ($buy) {
            $buy.dataset.item = offerId;
            $buy.classList.remove('clicked');
            $($buy).trigger('catalog:offer');
        }

        /* 3. Цена под карточкой */
        var $priceBlock = product ? product.querySelector('.price .price-l') : $item?.querySelector('.text .price-s');
        if ($priceBlock && priceNew) {
            if (priceOld) {
                $priceBlock.innerHTML = formatPriceBlock(priceNew, priceOld).html;
            } else {
                $priceBlock.textContent = priceNew;
            }
        }
    });

    /* ─── Синхронизация цены при загрузке ───
       Первая кнопка active, а .price-s показывает MIN_PRICE.
       Если MIN_PRICE ≠ цена первого размера — выравниваем. */
    document.querySelectorAll('.catalog .item').forEach(function ($item) {
        var $activeSize = $item.querySelector('.sizes button.active[data-price]');
        var $priceBlock = $item.querySelector('.text .price-s');
        if (!$activeSize || !$priceBlock) return;

        var priceNew = $activeSize.getAttribute('data-price')     || '';
        var priceOld = $activeSize.getAttribute('data-price-old') || '';
        if (!priceNew) return;

        if (priceOld) {
            $priceBlock.innerHTML = formatPriceBlock(priceNew, priceOld).html;
        } else {
            $priceBlock.textContent = priceNew;
        }
    });
})();

(function () {
    function updateWishCount(count) {
        // Если позже добавите счётчик в шапку — повесите на любой из этих классов
        var selectors = ['.wish_count', '.wishlist_count', '.fav_count', '.js-wish-count'];
        selectors.forEach(function (sel) {
            document.querySelectorAll(sel).forEach(function (el) {
                el.textContent = count;
                el.setAttribute('data-count', count);
            });
        });
    }

    function wishIds() {
        var cookie = document.cookie.split('; ').find(function (part) {
            return part.startsWith('WISHLIST=');
        });
        try {
            var ids = JSON.parse(decodeURIComponent(cookie ? cookie.slice(9) : '[]'));
            return Array.isArray(ids) ? ids : [];
        } catch (_) {
            return [];
        }
    }

    function syncWishlist(ids) {
        var selected = new Set(ids.map(String));
        document.querySelectorAll('[data-wish]').forEach(function (button) {
            var added = selected.has(button.dataset.item);
            var label = added ? 'Удалить из избранного' : 'Добавить в избранное';
            button.classList.toggle('added', added);
            button.setAttribute('aria-pressed', String(added));
            button.setAttribute('aria-label', label);
            button.title = label;
        });
        updateWishCount(ids.length);
    }

    function readWishlist() {
        syncWishlist(wishIds());
    }

    document.addEventListener('DOMContentLoaded', readWishlist);
    document.addEventListener('formula:wishlist:render', readWishlist);
    window.addEventListener('pageshow', readWishlist);

    // The server stores the full wishlist in one cookie, so writes must be serialized.
    var requestPending = false;

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-wish]');
        if (!btn) return;
        e.preventDefault();
        if (requestPending) return;
        requestPending = true;

        btn.dataset.loading = '1';

        BX.ajax({
            url:      '/local/ajax/wishlist.php',
            method:   'POST',
            timeout: 15,
            dataType: 'json',
            data: {
                sessid: BX.bitrix_sessid(),
                action: 'TOGGLE',
                id:     btn.dataset.item,
                iblock: btn.dataset.iblock || ''
            },
            onsuccess: function (res) {
                requestPending = false;
                delete btn.dataset.loading;

                if (!res || res.STATUS !== 'OK') {
                    console.warn('wishlist error', res);
                    return;
                }

                syncWishlist(Array.isArray(res.IDS) ? res.IDS : wishIds());
            },
            onfailure: function () {
                requestPending = false;
                delete btn.dataset.loading;
            }
        });
    });
})();

(function () {
    'use strict';

    var PANEL_URL  = '/local/ajax/cart-panel.php';
    var UPDATE_URL = '/local/ajax/cart-panel-update.php';

    var catalogBasket = new Set();
    function syncCatalogButton() {
        if (this.classList.contains('cart-loading')) return;
        var added = catalogBasket.has(this.dataset.item);
        if (this.classList.contains('in-cart') === added && this.style.display !== 'none') return;
        this.classList.toggle('to-cart', !added);
        this.classList.toggle('in-cart', added);
        this.style.removeProperty('display');
        this.textContent = added ? 'В корзине' : 'Положить в корзину';
    }
    $(document).on('catalog:offer', '[data-catalog-buy]', syncCatalogButton);
    function syncCatalogItem(id, added) {
        if (added) catalogBasket.add(id);
        else catalogBasket.delete(id);
        $('[data-catalog-buy][data-item="' + id + '"]').removeClass('clicked').each(syncCatalogButton);
    }
    var $panel, $overlay;

    function $p() {
        if (!$panel || !$panel.length) $panel = $('#cart-panel');
        return $panel;
    }
    function $o() {
        if (!$overlay || !$overlay.length) $overlay = $('#cart-panel-overlay');
        return $overlay;
    }
    function open() {
        if (!$p().length) return;
        if (!$p().hasClass('open')) {
            const root = document.documentElement;
            if (window.innerWidth > root.clientWidth)
                root.style.setProperty('--cart-scrollbar-gutter', 'stable');
        }
        $p().addClass('open');
        $o().addClass('open');
        $('body').addClass('show-cart');
        reload();
    }

    function close() {
        $p().removeClass('open');
        $o().removeClass('open');
        $('body').removeClass('show-cart');
        document.documentElement.style.removeProperty('--cart-scrollbar-gutter');
    }

    function syncAddonArrows(track) {
        var group = track.parentElement;
        group.querySelector('.arr.prev').disabled = track.scrollLeft < 1;
        group.querySelector('.arr.next').disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
    }

    function selectAddonTab($tab) {
        var $root = $tab.closest('[data-addons]');
        $tab.addClass('active').siblings().removeClass('active');
        return $root.find('[data-tab-content]').hide().filter(function () {
            return this.dataset.tabContent === $tab[0].dataset.tab;
        }).show();
    }

    $(document).on('click', '[data-addons] .tab-nav li[data-tab]:not(.active)', function () {
        var $group = selectAddonTab($(this));
        if ($group.closest('[data-panel-addons]').length)
            syncAddonArrows($group.find('.items')[0]);
        else
            setTimeout(function () { $(window).trigger('resize'); }, 50);
    });

    $(document).on('click', '[data-panel-addons] [data-addon-step]', function () {
        var track = this.closest('[data-tab-content]').querySelector('.items');
        var step = track.firstElementChild.offsetWidth + parseFloat(getComputedStyle(track).columnGap);
        track.scrollBy({left: Number(this.dataset.addonStep) * step, behavior: 'smooth'});
    });
    $(window).on('resize', function () {
        $p().find('[data-panel-addons] [data-tab-content]:visible .items').each(function () {
            syncAddonArrows(this);
        });
    });

    var panelRevision = 0;
    function reload() {
        if (!$p().length) return;
        var revision = ++panelRevision;
        return $.ajax({
            url:      PANEL_URL,
            method:   'GET',
            dataType: 'html',
            cache:    false,
            timeout:  15000,
            success:  function (html) {
                if (revision !== panelRevision) return;
                var previous = $p().find('[data-panel-addons]');
                var selectedTab = previous.find('.tab-nav li.active').attr('data-tab');
                var addonScroll = previous.find('[data-tab-content]:visible .items').scrollLeft();
                var scroll = $p().find('.panel-main').scrollTop();
                $p().html(html);
                var addons = $p().find('[data-panel-addons]');
                if (addons.length) {
                    var $tab = addons.find('.tab-nav li[data-tab]').filter(function () {
                        return this.dataset.tab === selectedTab;
                    });
                    if ($tab.length) selectAddonTab($tab).find('.items').scrollLeft(addonScroll || 0);
                    addons.find('.items').on('scroll', function () { syncAddonArrows(this); });
                    addons.find('[data-tab-content]:visible .items').each(function () { syncAddonArrows(this); });
                }
                if (previous.length && addons.length) {
                    $p().find('.panel-main').scrollTop(scroll);
                }
                var count = $p().find('[data-cart-position-count]').attr('data-cart-position-count');
                if (count !== undefined) {
                    setBasketCount(Number(count));
                    catalogBasket = new Set($p().find('[data-basket-item][data-product-id]').map(function () {
                        return this.dataset.productId;
                    }).get());
                    $('[data-catalog-buy]').each(syncCatalogButton);
                }
            },
            error: function () {
              if (revision !== panelRevision) return;
              $p().html('<div class="cart-empty">Ошибка загрузки корзины</div>');
            }
        });
    }

    var quantityBusy = false;
    var quantityControls = '#cart-panel, #bx-soa-basket, #basket-root';

    function setBasketCount(count) {
        $('[data-cart-count]').text(count).prop('hidden', count === 0);
    }

    $(function () {
        var url = new URL(window.location.href);
        var products = document.getElementById('catalog-products');
        if (products) {
            // Sorting, filtering and pagination replace cards without a page reload.
            new MutationObserver(function (changes) {
                changes.forEach(function (change) {
                    change.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) $(node).find('[data-catalog-buy]').each(syncCatalogButton);
                    });
                });
            }).observe(products, { childList: true, subtree: true });
        }
        if ($('[data-catalog-buy]').length && Number($('[data-cart-count]').first().text()) > 0 &&
            url.searchParams.get('basket_panel') !== '1') reload();
        if (url.pathname === '/' && url.searchParams.get('basket_panel') === '1') {
            url.searchParams.delete('basket_panel');
            window.history.replaceState(window.history.state, '', url);
            open();
        }
        var checkoutBack = document.querySelector('[data-checkout-back]');
        if (checkoutBack) {
            var previous = window.history.state?.checkoutReturn || document.referrer;
            if (previous) {
                try {
                    var target = new URL(previous, window.location.origin);
                    var route = decodeURIComponent(target.pathname);
                    var technical = /^\/(?:order|basket|auth|ajax|bitrix|local|_site|upload)(?:\/|$)/i;
                    var stateAction = [...target.searchParams.keys()].some(function (key) {
                        return /^(?:action|logout|sessid|copy_order|del_id|ajax|soa-action)$/i.test(key);
                    });
                    if (target.origin === window.location.origin && !technical.test(route)
                        && !/\.php(?:\/|$)/i.test(route) && !/[\x00-\x20\\]/.test(route)
                        && !route.startsWith('//') && !stateAction) {
                        checkoutBack.href = target.href;
                        window.history.replaceState({...window.history.state, checkoutReturn: target.href}, '');
                    }
                } catch (_) {
                    // Keep the link to the homepage if the previous URL is unavailable.
                }
            }
        }
    });

    function updateQuantity(item, quantity, remove, upsellProductId) {
        if (quantityBusy)
            return;
        var checkout = window.BX && BX.Sale && BX.Sale.OrderAjaxComponent;
        if (!checkout || !checkout.basketBlockNode)
            checkout = null;
        if (checkout && (checkout.BXFormPosting || checkout.basketSyncPending))
            return;

        quantityBusy = true;
        if (upsellProductId)
            item.prop('disabled', true).attr('aria-busy', 'true');
        if (checkout) {
            checkout.basketSyncPending = true;
            checkout.updateOrderSaveState();
        }
        $(quantityControls).attr('aria-busy', 'true');
        var message = '';
        var redirecting = false;
        var removedProductId = '';

        function finish() {
            quantityBusy = false;
            if (upsellProductId)
                item.prop('disabled', false).removeAttr('aria-busy');
            $(quantityControls).removeAttr('aria-busy');
            if (message)
                window.alert(message);
        }

        $.ajax({
            url: UPDATE_URL,
            method: 'POST',
            dataType: 'json',
            timeout: 15000,
            data: {
                sessid: BX.bitrix_sessid(),
                action: upsellProductId ? 'delete-product' : (remove ? 'delete' : 'update'),
                id: item.attr('data-basket-item'),
                product_id: upsellProductId,
                quantity: quantity
            }
        }).done(function (result) {
            if (!result || result.STATUS !== 'OK') {
                message = result && result.MESSAGE || 'Не удалось изменить корзину';
                return;
            }
            setBasketCount(Number(result.REMAINING));
            if (remove && result.PRODUCT_IN_BASKET === false) {
                removedProductId = upsellProductId || item.attr('data-product-id') || '';
                if (/^\d+$/.test(removedProductId)) {
                    syncCatalogItem(removedProductId, false);
                    if (window.arBasketAspro && window.arBasketAspro.BASKET)
                        delete window.arBasketAspro.BASKET[removedProductId];
                    $('[data-addons] .buy-set.to-cart[data-item="' + removedProductId + '"]')
                        .removeClass('clicked').show().next('.buy-set.in-cart').hide();
                    var productActions = $('[data-product-scroll] .buy .counter_wrapp');
                    productActions.find('.in-cart[data-item="' + removedProductId + '"]').hide();
                    productActions.find('.to-cart[data-item="' + removedProductId + '"]')
                        .removeClass('clicked').show().closest('.button_block').removeClass('wide');
                }
            }
            BX.onCustomEvent('OnBasketChange', [{source: 'cart-panel'}]);
            if (checkout && result.IS_EMPTY) {
                redirecting = true;
                window.location.assign('/?basket_panel=1');
            } else if (document.getElementById('basket-root') || document.getElementById('formula-basket-empty')) {
                redirecting = true;
                window.location.reload();
            }
        }).fail(function () {
            message = 'Не удалось подтвердить изменение корзины';
        }).always(function () {
            if (redirecting)
                return;
            var panelRequest = $p().hasClass('open') ? reload() : null;
            function finishAfterPanel() {
                if (panelRequest)
                    panelRequest.always(finish);
                else
                    finish();
            }
            if (checkout)
                checkout.refreshBasketTotals(finishAfterPanel);
            else
                finishAfterPanel();
        });
    }

    /* Открытие по клику на иконку корзины в шапке */
    $(document).on('click', '.cart-trigger', function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        if ($(this).closest('#cart-panel').length) {
            e.preventDefault();
            close();
            return;
        }
        open();
    });

    /* Клик по «В корзине» в карточке → открыть панель */
    $(document).on('click', '.in-cart', function (e) {
        e.preventDefault();
        if ($(this).is('.buy-set') && $(this).closest('[data-addons]').length) {
            updateQuantity($(this), 1, true, this.dataset.item);
            return;
        }
        open();
    });

    /* Закрытие — клик по оверлею */
    $(document).on('click', '#cart-panel-overlay, body.show-cart .overlay', close);

    /* Закрытие — Esc */
    $(document).on('keydown', function (e) {
        if ((e.key === 'Escape' || e.keyCode === 27) && $p().hasClass('open')) {
            close();
        }
    });

    $(document).ajaxSend(function (event, xhr, settings) {
        if (settings.type !== 'POST' || !/\/ajax\/item\.php(?:\?|$)/i.test(settings.url))
            return;

        var data = new URLSearchParams(settings.data);
        var productId = data.get('item');
        if (data.get('add_item') !== 'Y' || !/^\d+$/.test(productId))
            return;

        xhr.done(function (result) {
            if (result && result.STATUS === 'OK') {
                syncCatalogItem(productId, true);
                reload();
            } else {
                $('[data-catalog-buy][data-item="' + productId + '"]').removeClass('clicked').each(syncCatalogButton);
            }
        }).fail(function () {
            $('[data-catalog-buy][data-item="' + productId + '"]').removeClass('clicked');
        });

        var buttons = $('[data-addons] .buy-set, [data-catalog-buy], .section-product .buy .to-cart')
            .filter('.to-cart.clicked[data-item="' + productId + '"]');
        if (!buttons.length)
            return;

        var loadingStarted = performance.now();
        var minimumLoadingMs = 1500;
        buttons.addClass('is-loading').prop('disabled', true).attr('aria-busy', 'true');
        var purchase = buttons.not('.buy-set');
        purchase.addClass('cart-loading').append(
            '<span class="cart-dots" aria-hidden="true"><i></i><i></i><i></i></span>'
        );

        xhr.always(function () {
            var remaining = Math.max(0, minimumLoadingMs - (performance.now() - loadingStarted));
            setTimeout(function () {
                buttons.removeClass('is-loading clicked').prop('disabled', false).removeAttr('aria-busy');
                purchase.removeClass('cart-loading').children('.cart-dots').remove();
                var cards = purchase.filter('[data-catalog-buy]');
                cards.each(syncCatalogButton);
                // После ухода курсора оставляем подтверждение видимым ещё секунду.
                var confirmed = cards.filter('.in-cart').addClass('cart-confirmed');
                if (confirmed.length) {
                    setTimeout(function () { confirmed.removeClass('cart-confirmed'); }, 1000);
                }
            }, remaining);
        });
    });

    /* ── Открытие панели после добавления в корзину ──
       Флаг ставится только по клику пользователя, поэтому:
       - фоновый опрос корзины при загрузке НЕ открывает панель
       - повторные AJAX Aspro не открывают панель дважды
    */
    (function () {
        var pendingOpen = false;
        var pendingTimer = null;

        /* Клик по любой кнопке добавления → ставим флаг */
        $(document).on('click', '.to-cart, .buy-set:not(.in-cart), .in-cart:not(.buy-set)', function () {
            if (this.hasAttribute('data-catalog-buy') || this.closest('.section-product .buy')) return;
            if ($(this).is('.buy-set') && $(this).closest('[data-addons]').length)
                return;
            pendingOpen = true;

            /* Страховка: если AJAX не придёт (ошибка, отмена) — сбрасываем через 3 с */
            clearTimeout(pendingTimer);
            pendingTimer = setTimeout(function () {
                pendingOpen = false;
            }, 3000);
        });

        /* AJAX завершён → если был клик, открываем ОДИН раз */
        $(document).ajaxComplete(function (event, xhr, settings) {
            if (!pendingOpen) return;

            var url = (settings && settings.url) || '';
            console.log(url);
            if (!/add2basket|add[-_]to[-_]basket|basket\.php/i.test(url)) return;

            pendingOpen = false;
            clearTimeout(pendingTimer);

            setTimeout(function () {
                reload();
                open();
            }, 50);
        });
    })();

    $(document).on('click', '[data-qty-inc], [data-qty-dec], [data-qty-remove]', function () {
        if (!$(this).closest(quantityControls).length)
            return;
        var item = $(this).closest('[data-basket-item]');
        var current = Number(item.attr('data-current-quantity'));
        var decrease = this.hasAttribute('data-qty-dec');
        var remove = this.hasAttribute('data-qty-remove') || (decrease && current <= 1);
        updateQuantity(item, Math.max(1, current + (decrease ? -1 : 1)), remove);
    });

    $(document).on('change', '#cart-panel [data-basket-qty], #basket-root [data-basket-qty]', function () {
        var item = $(this).closest('[data-basket-item]');
        var current = Number(item.attr('data-current-quantity'));
        var next = Number(this.value);
        this.value = current;
        if (Number.isFinite(next) && next >= 1 && next !== current)
            updateQuantity(item, next, false);
    });

})();


(function () {
    'use strict';

    var BUSY = false;

    $(document).on('click', '[data-pagenav-more]', function (e) {
        e.preventDefault();
        if (BUSY) return;

        var $btn = $(this);
        var url  = $btn.attr('data-next-url');
        if (!url) return;
        var $blog = $btn.closest('.section-blog-list .column-last');

        BUSY = true;
        $btn.prop('disabled', true).addClass('loading');

        var request;
        if ($blog.length) {
            // Fetch the same HTML as a direct visit, without jQuery's AJAX header.
            request = $.Deferred();
            fetch(url).then(function (response) {
                if (!response.ok) throw new Error('Could not load the next blog page');
                return response.text();
            }).then(request.resolve, request.reject);
        } else {
            request = $.ajax({
                url: url + (url.indexOf('?') === -1 ? '?' : '&') + 'ajax_get=Y',
                type: 'GET',
                dataType: 'html',
                cache: false
            });
        }
        request.done(function (html) {
            if ($blog.length) {
                var responseDocument = new DOMParser().parseFromString(html, 'text/html');
                var $responseBlog = $(responseDocument.querySelector('.section-blog-list .column-last'));
                var $posts = $responseBlog.children('.blog.items').children('.item');
                var $pager = $responseBlog.children('.pagination');
                if (!$posts.length || !$pager.length) {
                    window.location.href = url;
                    return;
                }
                $blog.children('.blog.items').append($posts);
                $blog.children('.pagination').replaceWith($pager);
                return;
            }
            var $tmp  = $('<div>').html(html);
            var $grid = $('#catalog-products .catalog.grid.items').first();

            var $newItems = $tmp.find('.catalog.grid.items').first().children('.item');
            if (!$newItems.length) {
                $newItems = $tmp.find('.item');
            }

            if (!$grid.length || !$newItems.length) {
                window.location.href = url;
                return;
            }

            $grid.append($newItems);

            if (window.BX) {
                var ob = BX.processHTML($newItems.map(function () {
                    return this.outerHTML;
                }).get().join(''));
                BX.ajax.processScripts(ob.SCRIPT);
            }
            if (typeof window.setStatusButton === 'function') {
                setTimeout(function () { window.setStatusButton(); }, 30);
            }

            var $nextBtn = $tmp.find('[data-pagenav-more]').first();
            if ($nextBtn.length) {
                $btn.attr('data-next-url',     $nextBtn.attr('data-next-url'))
                    .attr('data-current-page', $nextBtn.attr('data-current-page'))
                    .text($nextBtn.text());
            } else {
                var total = $btn.attr('data-record-count') || '0';
                $btn.replaceWith(
                    '<span class="pagemore heading s is-disabled">Показано '
                    + total + ' из ' + total + '</span>'
                );
            }

            var $newPager = $tmp.find('.pagination').first();
            if ($newPager.length) {
                $('.pagination').first().replaceWith($newPager);
            }
        }).fail(function () {
            window.location.href = url;
        }).always(function () {
            BUSY = false;
            $btn.prop('disabled', false).removeClass('loading');
        });
    });
})();
(function () {
    var videos = document.querySelectorAll('video[data-care-video-src]');
    if (!videos.length || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            var video = entry.target;
            if (!entry.isIntersecting || entry.intersectionRatio === 0) {
                video.pause();
                return;
            }
            if (video.ended || video.error) return;
            if (!video.hasAttribute('src')) video.src = video.dataset.careVideoSrc;
            video.play().catch(function () {
                // Keep the poster if the browser blocks autoplay.
            });
        });
    });
    videos.forEach(function (video) {
        observer.observe(video);
    });
})();
