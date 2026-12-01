(() => {
    const navigation = document.querySelector('.personal-settings-nav');
    if (navigation) {
        const mobile = window.matchMedia('(max-width: 767px)');
        const syncNavigation = () => { navigation.open = !mobile.matches; };
        mobile.addEventListener('change', syncNavigation);
        syncNavigation();
    }

    const form = document.querySelector('[data-personal-settings-form]');
    if (form) {
        const name = form.elements.NAME;
        const email = form.elements.EMAIL;
        const save = form.elements.save;
        const edit = form.querySelector('[data-personal-email-edit]');
        const hasError = Boolean(document.querySelector('.personal-settings-feedback[role="alert"]'));
        const updateSave = () => {
            save.disabled = !hasError && name.value === name.defaultValue && email.value === email.defaultValue;
        };
        email.readOnly = !hasError && email.value !== '';
        edit.hidden = !email.readOnly;
        edit.addEventListener('click', () => {
            email.readOnly = false;
            edit.hidden = true;
            email.focus();
        });
        form.addEventListener('input', updateSave);
        updateSave();
    }

    const dialog = document.querySelector('[data-personal-password-dialog]');
    const opener = document.querySelector('[data-personal-password-open]');
    if (!dialog || !opener || !dialog.showModal) return;

    const frame = dialog.querySelector('iframe');
    const close = () => dialog.close();
    opener.addEventListener('click', event => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        frame.src = opener.href;
        dialog.showModal();
    });
    dialog.querySelector('.personal-password-close').addEventListener('click', close);
    dialog.addEventListener('close', () => {
        frame.removeAttribute('src');
        opener.focus();
    });
    frame.addEventListener('load', () => {
        const documentInFrame = frame.contentDocument;
        if (!dialog.open || !documentInFrame || documentInFrame.URL === 'about:blank') return;
        const route = new URL(documentInFrame.URL).pathname;
        if (route !== new URL(opener.href).pathname) {
            window.location.assign(documentInFrame.URL);
            return;
        }
        documentInFrame.addEventListener('keydown', event => {
            if (event.key === 'Escape') close();
        });
    });
})();
