document.addEventListener('DOMContentLoaded', function () {
    const section = document.querySelector('[data-product-scroll]');
    const bar = document.querySelector('[data-product-buy-bar]');
    const header = document.querySelector('.header');
    if (!section || !bar || !header) return;

    const mobile = window.matchMedia('(max-width: 768px)');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const gallery = section.querySelector('.product-images');
    const actions = section.querySelector('.buy .counter_wrapp');
    const priceBlock = section.querySelector('.product-block .price-l');
    const sizes = Array.from(section.querySelectorAll('.product-block .sizes button[data-offer-id]'));
    const buyButton = bar.querySelector('[data-product-buy]');
    const sizeButton = bar.querySelector('.product-buy-bar__size');
    const sheet = document.getElementById('product-size-sheet');
    let activeAction = null;
    let observer;
    let headerBottom = 0;
    let frame = 0;
    let lastProgress;

    function updateGallery() {
        if (reduceMotion.matches) return;
        const progress = Math.max(0, Math.min(window.scrollY / 500, 1));
        if (progress === lastProgress) return;
        lastProgress = progress;
        gallery.style.setProperty('--product-photo-scale', 1 + 0.08 * progress);
        gallery.style.setProperty('--product-photo-shade', 0.15 * progress);
    }

    function onScroll() {
        if (!mobile.matches || frame) return;
        frame = requestAnimationFrame(function () {
            frame = 0;
            if (!mobile.matches) return;
            checkBarPosition();
            updateGallery();
        });
    }

    function setBarVisible(visible) {
        if (bar.classList.contains('is-visible') === visible) return;
        if (!visible && sheet?.open) sheet.close();
        bar.classList.toggle('is-visible', visible);
        bar.inert = !visible;
        bar.setAttribute('aria-hidden', String(!visible));
    }

    function checkBarPosition() {
        setBarVisible(Boolean(mobile.matches && activeAction
            && activeAction.getBoundingClientRect().bottom <= headerBottom));
    }

    function observeAction() {
        observer?.disconnect();
        if (activeAction && mobile.matches) {
            observer = new IntersectionObserver(function (entries) {
                if (entries.some(entry => entry.target === activeAction)) checkBarPosition();
            }, { rootMargin: `-${headerBottom}px 0px 0px 0px`, threshold: [0, 0.001] });
            observer.observe(activeAction);
        }
        checkBarPosition();
    }

    function updateHeader() {
        if (!mobile.matches) return;
        headerBottom = Math.max(0, Math.round(header.getBoundingClientRect().bottom));
        document.documentElement.style.setProperty('--product-header-height', `${headerBottom}px`);
        observeAction();
    }

    function syncControls() {
        if (!mobile.matches) return;

        const size = sizes.find(button => button.classList.contains('active'));
        const nextAction = Array.from(actions.querySelectorAll('.to-cart, .in-cart'))
            .find(button => button.getClientRects().length && getComputedStyle(button).visibility === 'visible');
        const price = (size?.dataset.price
            || (priceBlock.querySelector('.discount .values_wrapper, .price:not(.strike) .values_wrapper') || priceBlock)
                .textContent).trim();
        if (sizeButton) {
            sizeButton.querySelector('[data-current-size]').textContent = size?.textContent.trim() || '';
            sizeButton.disabled = !size || typeof sheet.showModal !== 'function';
        }
        buyButton.textContent = nextAction?.classList.contains('in-cart')
            ? 'В корзине'
            : price ? `Купить за ${price}` : 'Положить в корзину';
        const dots = nextAction?.querySelector('.cart-dots');
        buyButton.classList.toggle('cart-loading', !!dots);
        if (dots) {
            buyButton.append(dots.cloneNode(true));
            buyButton.setAttribute('aria-busy', 'true');
        } else {
            buyButton.removeAttribute('aria-busy');
        }
        buyButton.disabled = !!dots || !nextAction || nextAction.classList.contains('clicked');

        if (nextAction !== activeAction) {
            activeAction = nextAction || null;
            observeAction();
        }
    }

    function updateMode() {
        if (!mobile.matches) {
            observer?.disconnect();
            activeAction = null;
            setBarVisible(false);
            document.documentElement.style.removeProperty('--product-header-height');
            return;
        }
        updateHeader();
        syncControls();
        onScroll();
    }

    if (sheet && sizeButton) {
        sizeButton.addEventListener('click', function () {
            const options = sheet.querySelector('.product-size-sheet__options');
            options.replaceChildren(...sizes.map(function (source) {
                const option = document.createElement('button');
                const label = document.createElement('span');
                const price = document.createElement('span');
                const selected = source.classList.contains('active');

                option.type = 'button';
                option.className = 'product-size-sheet__option';
                option.disabled = source.disabled;
                option.setAttribute('aria-pressed', String(selected));
                label.className = 'product-size-sheet__tile data size';
                label.textContent = source.textContent.trim();
                price.className = 'data price-s';
                price.textContent = source.dataset.price;
                option.append(label, price);
                option.addEventListener('click', function () {
                    source.click();
                    syncControls();
                    sheet.close();
                });
                return option;
            }));
            sheet.showModal();
            sizeButton.setAttribute('aria-expanded', 'true');
            options.querySelector('[aria-pressed="true"]')?.focus({ preventScroll: true });
        });
        sheet.addEventListener('close', function () {
            sizeButton.setAttribute('aria-expanded', 'false');
        });
        sheet.addEventListener('click', function (event) {
            if (event.target !== sheet) return;
            const bounds = sheet.getBoundingClientRect();
            if (event.clientY < bounds.top) sheet.close();
        });
    }

    buyButton.addEventListener('click', function () {
        activeAction?.click();
    });

    const controls = new MutationObserver(syncControls);
    controls.observe(actions, { subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'hidden', 'style'] });
    controls.observe(priceBlock, { subtree: true, childList: true, characterData: true });
    new ResizeObserver(updateHeader).observe(header);
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('pageshow', updateMode);
    mobile.addEventListener('change', updateMode);
    reduceMotion.addEventListener('change', onScroll);
    updateMode();
});
