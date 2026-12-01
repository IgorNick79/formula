(() => {
    const loyalty = document.querySelector('[data-loyalty-history]');
    if (loyalty) {
        loyalty.addEventListener('click', async event => {
            const toggle = event.target.closest('[data-loyalty-history-toggle]');
            if (!toggle || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (loyalty.hasAttribute('aria-busy')) return;
            loyalty.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(toggle.href);
                if (!response.ok) throw new Error('Unable to load bonus history');
                const documentFromResponse = new DOMParser().parseFromString(await response.text(), 'text/html');
                const updated = documentFromResponse.querySelector('[data-loyalty-history]');
                if (!updated) throw new Error('Bonus history is unavailable');
                loyalty.replaceChildren(...updated.children);
                window.history.replaceState(window.history.state, '', toggle.href);
                loyalty.querySelector('[data-loyalty-history-toggle]')?.focus({preventScroll: true});
            } catch (_) {
                window.location.assign(toggle.href);
            } finally {
                loyalty.removeAttribute('aria-busy');
            }
        });
    }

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
        for (const field of [name, email]) {
            const error = document.getElementById(field.getAttribute('aria-describedby'));
            const validate = () => {
                error.textContent = field.validity.valueMissing
                    ? (field === email ? 'Введите e-mail.' : 'Введите имя.')
                    : field.validity.typeMismatch ? 'Проверьте адрес e-mail.' : field.validationMessage;
                error.hidden = field.validity.valid;
                if (error.hidden) field.removeAttribute('aria-invalid');
                else field.setAttribute('aria-invalid', 'true');
            };
            field.addEventListener('blur', validate);
            field.addEventListener('input', () => { if (!error.hidden) validate(); });
            field.addEventListener('invalid', event => { event.preventDefault(); validate(); field.focus(); });
        }
        updateSave();
    }

    const dialog = document.querySelector('[data-personal-password-dialog]');
    const opener = document.querySelector('[data-personal-password-open]');
    if (!dialog || !opener || !dialog.showModal) return;

    const frame = dialog.querySelector('iframe');
    let recover = false;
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
        if (recover) {
            recover = false;
            document.querySelector('[data-personal-recovery-trigger]').click();
        }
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
        documentInFrame.addEventListener('click', event => {
            if (!event.target.closest('[data-personal-recovery]') || event.defaultPrevented) return;
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            recover = true;
            close();
        });
    });
})();
