(() => {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const hover = matchMedia('(hover: hover)');

    function revealSections() {
        if (reduced.matches || !('IntersectionObserver' in window)) return;
        const observer = new IntersectionObserver(entries => {
            for (const entry of entries) {
                if (entry.intersectionRatio < .25) continue;
                observer.unobserve(entry.target);
                const card = entry.target;
                if (card.matches('#catalog-products .catalog.grid > .item, .product-reveal .grid > .item, .about-approach > article')) {
                    // Measure the actual column so each row starts over, also after a grid switch.
                    const grid = card.parentElement;
                    const gap = parseFloat(getComputedStyle(grid).columnGap) || 0;
                    const left = entry.boundingClientRect.left - grid.getBoundingClientRect().left;
                    const column = Math.max(0, Math.round(left / (entry.boundingClientRect.width + gap)));
                    prepareProduct(card, column);
                }
                for (const part of entry.target.querySelectorAll('.home-wait')) {
                    part.classList.replace('home-wait', 'home-enter');
                }
                entry.target.classList.replace('home-wait', 'home-enter');
            }
        }, { threshold: .25 });

        function prepare(element, delay) {
            if (!element) return;
            element.style.setProperty('--delay', delay + 'ms');
            element.classList.add('home-wait');
        }
        function prepareProduct(card, column) {
            prepare(card.querySelector(':scope > .image, :scope > .im'), column * 190);
            prepare(card.querySelector(':scope > .text, :scope > .im + div'), column * 190 + 150);
        }
        const productPage = document.querySelector('[data-product-scroll]');
        const homePage = document.querySelector('.section-hero .home-hero');
        if (productPage || homePage || document.querySelector('.business-examples, .company-about .about-approach')) {
            const blocks = productPage
                ? '[data-product-scroll] ~ :is(.section-advantages, .section-catalog, .section-soon)'
                : homePage ? '.section-advantages' : '.business-examples, .company-about .about-approach';
            document.querySelectorAll(blocks).forEach(block => {
                const approach = block.matches('.about-approach');
                const grid = approach ? block : block.querySelector('.items.grid');
                if (!grid) return;
                block.classList.add('product-reveal');
                const title = block.querySelector('.head-title, .business-examples > .flex');
                if (title) {
                    prepare(title, 0);
                    observer.observe(title);
                }
                const slider = grid.closest('.slider.desktop-deny') && matchMedia('(max-width: 768px)').matches;
                const strip = block.matches('.section-soon, .business-examples') && grid.scrollWidth > grid.clientWidth;
                grid.querySelectorAll(approach ? ':scope > article' : '.item:not(.slick-cloned)').forEach((card, index) => {
                    if (slider && index > 0) return;
                    if (strip && card.getBoundingClientRect().left >= grid.getBoundingClientRect().right) return;
                    prepareProduct(card, 0);
                    observer.observe(card);
                });
            });
            if (!homePage) return;
        }
        const catalog = document.querySelector('.section-catalog #catalog-products');
        if (catalog) {
            const selector = '.catalog.grid > .item';
            function watch(card) {
                prepareProduct(card, 0);
                observer.observe(card);
            }
            catalog.querySelectorAll(selector).forEach(watch);
            // Filters replace the grid, pagination appends individual items.
            new MutationObserver(changes => {
                for (const change of changes) {
                    for (const node of change.removedNodes) {
                        if (node.nodeType !== 1) continue;
                        observer.unobserve(node);
                        node.querySelectorAll(selector).forEach(card => observer.unobserve(card));
                    }
                    for (const node of change.addedNodes) {
                        if (node.nodeType !== 1) continue;
                        if (node.matches(selector)) watch(node);
                        else node.querySelectorAll(selector).forEach(watch);
                    }
                }
            }).observe(catalog, {childList: true, subtree: true});
            return;
        }
        if (!document.body.classList.contains('has-hero')) return;
        document.querySelectorAll('.section-hero #mainFinder, .section-catalog:is(.mb-grid, .mb-slider) .block-head').forEach(element => {
            prepare(element, 0);
            observer.observe(element);
        });
        document.querySelectorAll('.section-catalog:is(.mb-grid, .mb-slider) .catalog, .section-collection .grid').forEach(group => {
            const products = group.classList.contains('catalog');
            const cards = group.querySelectorAll('.item:not(.slick-cloned .item, .slick-cloned)');
            if (!cards.length) return;
            // Mobile product strips scroll natively. Leave offscreen cards ready for a swipe.
            const strip = products && group.closest('.mb-slider') && group.scrollWidth > group.clientWidth
                && !group.classList.contains('slick-initialized');
            const visibleCount = strip
                ? Math.ceil(group.clientWidth / cards[0].offsetWidth)
                : JSON.parse(group.closest('.slider')?.dataset.settings || '{}').slidesToShow;
            cards.forEach((card, index) => {
                if (products && index >= visibleCount) return;
                if (products) prepareProduct(card, index);
                else {
                    prepare(card.querySelector('.im'), index * 320);
                    prepare(card.querySelector('.flex-column'), index * 320 + 400);
                }
                observer.observe(card);
            });
        });
    }

    function startHero(hero) {
        const slides = Array.from(hero.querySelectorAll('.home-slide'));
        let current = 0;
        let timer;
        let cleanup;

        function schedule(entrance = 0) {
            clearTimeout(timer);
            if (slides.length < 2 || reduced.matches || document.hidden ||
                (hover.matches && hero.matches(':hover')) || hero.querySelector(':focus-visible')) return;
            timer = setTimeout(() => change(1), entrance + 5000);
        }

        function change(direction) {
            const last = slides[current];
            current = (current + direction + slides.length) % slides.length;
            clearTimeout(cleanup);
            hero.querySelector('.is-leaving')?.classList.remove('is-leaving');
            hero.classList.add('has-switched');
            last.inert = true;
            last.classList.remove('is-active');
            if (!reduced.matches) {
                last.classList.add('is-leaving');
                cleanup = setTimeout(() => last.classList.remove('is-leaving'), 800);
            }
            slides[current].inert = false;
            slides[current].classList.add('is-active');
            schedule(560 + 190 + 1150);
        }

        if (slides.length > 1) {
            if (typeof window.initHotareas === 'function') {
                hero.querySelectorAll('.hotarea').forEach(button => button.hidden = false);
                window.initHotareas(window.jQuery(hero), null, change);
            }
            let start;
            hero.addEventListener('touchstart', event => {
                start = event.touches.length === 1 ? event.touches[0] : null;
                clearTimeout(timer);
            }, { passive: true });
            hero.addEventListener('touchend', event => {
                const end = event.changedTouches[0];
                const dx = start ? end.clientX - start.clientX : 0;
                if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(end.clientY - start.clientY)) {
                    change(dx < 0 ? 1 : -1);
                } else schedule();
                start = null;
            }, { passive: true });
            hero.addEventListener('touchcancel', () => schedule());
            hero.addEventListener('mouseenter', () => schedule());
            hero.addEventListener('mouseleave', () => schedule());
            hero.addEventListener('focusin', () => clearTimeout(timer));
            hero.addEventListener('focusout', () => requestAnimationFrame(() => schedule()));
            document.addEventListener('visibilitychange', () => schedule());
            for (const preference of [reduced, hover]) {
                preference.addEventListener('change', () => schedule());
            }
            schedule(200 + 190 + 1150);
        }
    }

    function bindBannerScroll(hero) {
        const catalog = !!hero.closest('.catalog-hero');
        const photos = hero.querySelectorAll('.home-photo');
        const copies = hero.querySelectorAll(catalog ? '.text h1' : '.home-copy');
        const tags = catalog ? null : document.getElementById('finderOptions');
        let frame;

        function parallax() {
            frame = null;
            const enabled = hover.matches && !reduced.matches;
            const distance = catalog ? -hero.getBoundingClientRect().top : scrollY;
            const y = enabled ? Math.max(0, Math.min(distance, hero.offsetHeight)) : 0;
            // Count only the distance scrolled past the bottom of the Finder row.
            const textY = tags && y ? Math.max(0, Math.min(y, innerHeight - tags.getBoundingClientRect().bottom)) : y;
            const fade = Math.min(240, document.documentElement.clientWidth / 8);
            photos.forEach(photo => photo.style.translate = '0 ' + y * .3 + 'px');
            copies.forEach(copy => {
                copy.style.translate = '0 ' + textY * -.1 + 'px';
                copy.style.opacity = Math.max(0, 1 - textY / fade);
            });
        }
        function requestFrame() {
            if (!frame) frame = requestAnimationFrame(parallax);
        }
        function syncMotion() {
            window.removeEventListener('scroll', requestFrame);
            if (!reduced.matches && hover.matches) {
                window.addEventListener('scroll', requestFrame, { passive: true });
            }
            requestFrame();
        }
        for (const preference of [reduced, hover]) {
            preference.addEventListener('change', syncMotion);
        }
        window.addEventListener('resize', requestFrame);
        syncMotion();
    }

    function init() {
        const hero = document.querySelector('.home-hero');
        if (hero) startHero(hero);
        document.querySelectorAll('.home-hero, .catalog-hero .block').forEach(bindBannerScroll);
        revealSections();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
