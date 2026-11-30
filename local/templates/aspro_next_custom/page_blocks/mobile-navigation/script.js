(() => {
    const dialog = document.querySelector('#mobile-navigation');
    const trigger = document.querySelector('.mb-main .burger');
    if (!dialog || !trigger) return;

    const mobile = window.matchMedia('(max-width: 999px)');
    const scroller = dialog.querySelector('.mobile-navigation-scroll');
    const panels = [...dialog.querySelectorAll('[data-mobile-panel]')];
    let previous;
    let rootScroll = 0;

    function showLevel(level) {
        if (level !== 'root') rootScroll = scroller.scrollTop;
        panels.forEach(panel => { panel.hidden = panel.dataset.mobilePanel !== level; });
        scroller.scrollTop = level === 'root' ? rootScroll : 0;
    }

    trigger.addEventListener('click', () => {
        if (!mobile.matches || dialog.open) return;
        rootScroll = 0;
        previous = null;
        showLevel('root');
        trigger.setAttribute('aria-expanded', 'true');
        dialog.returnValue = '';
        dialog.showModal();
    });

    // Close first so existing search, authorization and cart handlers can open their UI.
    // Existing links retain their normal navigation when a pop-up is unavailable.
    dialog.addEventListener('click', event => {
        if (event.target.closest('[data-mobile-launch]')) dialog.close('handoff');
    }, true);

    dialog.addEventListener('click', event => {
        if (event.target.closest('[data-mobile-close]')) {
            dialog.close();
            return;
        }

        const button = event.target.closest('[data-mobile-level]');
        if (!button) return;
        const level = button.dataset.mobileLevel;
        if (level !== 'root') previous = button;
        showLevel(level);
        if (level === 'root') previous?.focus({preventScroll: true});
        else dialog.querySelector('[data-mobile-panel]:not([hidden]) .mobile-navigation-back')?.focus();
    });

    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        trigger.setAttribute('aria-expanded', 'false');
        if (dialog.returnValue !== 'handoff' && mobile.matches)
            trigger.focus({preventScroll: true});
    });

    mobile.addEventListener('change', event => {
        if (!event.matches && dialog.open) dialog.close();
    });
})();
