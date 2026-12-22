(() => {
    const dialog = document.querySelector('#mobile-navigation');
    const trigger = document.querySelector('.mb-main .burger');
    if (!dialog || !trigger) return;

    const mobile = matchMedia('(max-width: 999px)');
    const motion = matchMedia('(max-width: 767px) and (prefers-reduced-motion: no-preference)');
    const root = dialog.querySelector('[data-mobile-panel="root"]');
    const panels = [...dialog.querySelectorAll('section[data-mobile-panel]')];
    let current, opener, timer;
    let busy = false;

    dialog.addEventListener('error', event => {
        const image = event.target;
        if (!(image instanceof HTMLImageElement)) return;
        const alternate = image.dataset.alternate;
        if (alternate && alternate !== image.getAttribute('src')) {
            delete image.dataset.alternate;
            image.src = alternate;
        } else if (image.closest('.mobile-product')) {
            image.closest('.mobile-product').hidden = true;
        } else {
            image.hidden = true;
        }
    }, true);

    function afterMotion(ms, finish) {
        clearTimeout(timer);
        busy = true;
        const done = () => {
            busy = false;
            finish();
        };
        if (motion.matches) timer = setTimeout(done, ms);
        else done();
    }

    function expanded(open) {
        trigger.setAttribute('aria-expanded', String(open));
        trigger.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
    }

    function reset() {
        clearTimeout(timer);
        busy = false;
        current = opener = null;
        dialog.classList.remove('is-open', 'is-ready', 'has-sub');
        root.inert = false;
        panels.forEach(panel => {
            panel.hidden = panel.inert = true;
            panel.classList.remove('is-current');
        });
        expanded(false);
    }

    trigger.addEventListener('click', () => {
        if (!mobile.matches || dialog.open) return;
        dialog.showModal();
        root.scrollTop = 0;
        root.querySelector('.mobile-navigation-list :is(a,button)')?.focus({preventScroll: true});
        expanded(true);
        // Commit the starting positions before transitioning out of display:none.
        dialog.getBoundingClientRect();
        dialog.classList.add('is-open');
        afterMotion(1150, () => dialog.classList.add('is-ready'));
    });

    function push(button) {
        const panel = panels.find(item => item.dataset.mobilePanel === button.dataset.mobileLevel);
        if (!panel || current) return;
        current = panel;
        opener = button;
        panel.hidden = panel.inert = false;
        panel.scrollTop = 0;
        panel.getBoundingClientRect();
        root.inert = true;
        panel.classList.add('is-current');
        dialog.classList.add('has-sub');
        history.pushState({...history.state, mobileMenu: panel.id}, '');
        afterMotion(600, () => panel.querySelector('.mobile-navigation-back').focus({preventScroll: true}));
    }

    function pop() {
        const panel = current;
        if (!panel) return;
        current = null;
        panel.inert = true;
        panel.classList.remove('is-current');
        root.inert = false;
        dialog.classList.remove('has-sub');
        afterMotion(600, () => {
            panel.hidden = true;
            opener?.focus({preventScroll: true});
        });
    }

    function close(mode = 'dismiss') {
        if (!dialog.classList.contains('is-open')) return;
        const hasEntry = current && history.state?.mobileMenu === current.id;
        if (hasEntry && mode !== 'navigate') history.back();
        dialog.classList.remove('is-open', 'is-ready');
        expanded(false);
        const finish = () => {
            dialog.close();
            reset();
            if (mode === 'dismiss' && mobile.matches) trigger.focus({preventScroll: true});
        };
        if (mode === 'handoff') finish();
        else afterMotion(600, finish);
    }

    dialog.addEventListener('click', event => {
        if (event.target.closest('[data-mobile-close]')) {
            close();
            return;
        }
        if (busy) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        const button = event.target.closest('[data-mobile-level]');
        if (button) {
            if (button.dataset.mobileLevel !== 'root') push(button);
            else if (current && history.state?.mobileMenu === current.id) {
                busy = true;
                history.back();
            } else pop();
            return;
        }
        // Release the native modal before the cart, search or feedback takes focus.
        if (event.target.closest('[data-mobile-launch]')) {
            close('handoff');
            return;
        }
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        // A submenu occupies a temporary history entry. Reuse it for the destination.
        if (current && history.state?.mobileMenu === current.id && !link.target && link.origin === location.origin) {
            event.preventDefault();
            close('navigate');
            location.replace(link.href);
        } else {
            close('navigate');
        }
    }, true);

    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        close();
    });
    window.addEventListener('popstate', () => {
        if (dialog.classList.contains('is-open') && current) pop();
    });
    window.addEventListener('pagehide', () => {
        if (dialog.open) {
            dialog.close();
            reset();
        }
    });
    mobile.addEventListener('change', () => {
        if (!mobile.matches && dialog.open) close('handoff');
    });
})();
