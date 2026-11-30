(() => {
    const authFrame = window.frameElement;
    if (authFrame?.hasAttribute('data-auth-frame')) {
        document.documentElement.classList.add('auth-embedded');
        return;
    }
    const dialog = document.querySelector('#auth-modal');
    if (!dialog) return;

    const frame = dialog.querySelector('iframe');
    const photo = dialog.querySelector('.auth-modal-photo');
    const status = dialog.querySelector('[role=status]');
    const close = dialog.querySelector('.auth-modal-close');
    const authUrl = new URL(dialog.dataset.authUrl, location.origin);
    const paths = {login: '', registration: 'registration/', recovery: 'forgot-password/'};
    const isAuthRoute = url => url.origin === authUrl.origin && url.pathname.startsWith(authUrl.pathname);
    const embeddedUrl = url => {
        url.searchParams.set('auth_frame', '1');
        return url.href;
    };
    let opener;
    let returnUrl;
    const wiredDocuments = new WeakSet();

    function busy(value) {
        dialog.setAttribute('aria-busy', String(value));
        status.hidden = !value;
    }

    function syncHeadingSize() {
        frame.contentDocument?.documentElement?.style.setProperty('--auth-heading-size', getComputedStyle(dialog).fontSize);
    }

    window.addEventListener('resize', () => {
        if (dialog.open) syncHeadingSize();
    });

    document.addEventListener('click', event => {
        const link = event.target.closest('a[data-auth-open]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
        event.preventDefault();
        const url = new URL(link.href);
        const mode = link.dataset.authOpen || 'login';
        openAuth(mode, isAuthRoute(url) ? null : link.href, link);
    });

    function openAuth(mode, target, trigger) {
        if (dialog.open || !Object.hasOwn(paths, mode)) return;
        returnUrl = target;
        opener = trigger;
        dialog.dataset.mode = mode === 'registration' ? 'registration' : 'login';
        busy(true);
        dialog.showModal();
        if (!photo.hasAttribute('src')) photo.src = photo.dataset.authPhotoUrl;
        frame.src = embeddedUrl(new URL(paths[mode], authUrl));
    }

    if (dialog.dataset.autoMode) {
        const homeUrl = new URL(location.href);
        homeUrl.searchParams.delete('account_return');
        homeUrl.searchParams.delete('auth_popup');
        homeUrl.searchParams.delete('basket_panel');
        history.replaceState(history.state, '', homeUrl);
        openAuth(dialog.dataset.autoMode, dialog.dataset.accountReturn);
    }

    frame.addEventListener('load', () => {
        if (!dialog.open) return;
        const doc = frame.contentDocument;
        if (!doc || doc.URL === 'about:blank') {
            if (!doc) busy(false);
            return;
        }
        const url = new URL(doc.URL);
        if (url.origin !== location.origin) return;
        if (!url.pathname.startsWith(authUrl.pathname)) {
            if (url.pathname.startsWith('/personal/')) {
                const target = returnUrl || url.href;
                dialog.close();
                location.assign(target);
            } else {
                busy(false);
            }
            return;
        }

        const main = doc.querySelector('main');
        if (!main) {
            busy(false);
            return;
        }
        doc.documentElement.classList.add('auth-embedded');
        const page = url.pathname.slice(authUrl.pathname.length);
        const register = page.startsWith('registration/');
        dialog.dataset.mode = register ? 'registration' : 'login';
        main.classList.add('auth-embedded-content');
        syncHeadingSize();
        main.dataset.authMode = register ? 'registration' : page ? 'recovery' : 'login';
        if (!main.querySelector('.auth-embedded-heading')) {
            if (!page) {
                for (const node of [...main.childNodes]) {
                    if (node.nodeType === 3 || node.nodeName === 'BR') node.remove();
                }
            }
            const title = doc.createElement('h1');
            const existing = main.querySelector('h1');
            title.className = 'display page auth-embedded-heading';
            title.textContent = register ? 'Новый профиль' : page ? existing?.textContent.trim() || 'Восстановление доступа' : 'Вход на сайт';
            if (existing) existing.replaceWith(title);
            else main.prepend(title);

            const links = doc.createElement('div');
            links.className = 'auth-modal-links';
            const action = doc.createElement('a');
            action.className = 'link-slide underline';
            action.href = embeddedUrl(new URL(page ? paths.login : paths.registration, authUrl));
            const caption = doc.createElement('span');
            caption.textContent = page ? 'Войти' : 'Зарегистрироваться в один клик';
            if (!page || register) {
                const prompt = doc.createElement('span');
                prompt.textContent = register ? 'Уже есть аккаунт?' : 'Нет аккаунта?';
                links.append(prompt);
            }
            action.append(caption);
            links.append(action);
            main.append(links);
        }
        main.querySelectorAll('#avtorization-form, #avtorization-form2, form.bf').forEach(form => { form.target = '_self'; });
        main.querySelectorAll('input[name="USER_LOGIN"], input[name="USER_PASSWORD"]').forEach(input => { input.required = true; });
        main.querySelectorAll('input[type="password"]').forEach(input => {
            if (input.parentElement.classList.contains('auth-password-field')) return;
            const wrapper = doc.createElement('span');
            wrapper.className = 'auth-password-field';
            const toggle = doc.createElement('button');
            toggle.type = 'button';
            toggle.setAttribute('aria-label', 'Показать пароль');
            toggle.setAttribute('aria-pressed', 'false');
            const icon = doc.createElement('img');
            icon.src = new URL('password.svg', close.querySelector('img').src).href;
            icon.alt = '';
            toggle.append(icon);
            input.before(wrapper);
            wrapper.append(input, toggle);
            toggle.addEventListener('click', () => {
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(visible));
                toggle.setAttribute('aria-label', visible ? 'Скрыть пароль' : 'Показать пароль');
            });
        });
        main.querySelectorAll('form input:not([type]), form input:is([type="text"], [type="email"], [type="tel"], [type="password"])').forEach(input => {
            input.classList.add('auth-field-input');
            const field = input.closest('.form-group, div.form-control');
            if (!field || field.matches('.captcha-row, .register-captcha')) return;
            field.classList.add('auth-field');
            const label = input.labels?.[0] || field.querySelector('label:not(.error)');
            label?.classList.add('auth-field-label');
        });
        main.querySelectorAll('form :is(input, button)[type="submit"]').forEach(button => {
            button.classList.remove('btn', 'btn-default', 'bold', 'short', 'vbig_btn', 'wides');
            button.classList.add('button', 'beige', 'l', 'auth-submit');
        });
        main.querySelectorAll('a[href]').forEach(link => {
            const target = new URL(link.href, doc.URL);
            if (isAuthRoute(target)) link.href = embeddedUrl(target);
        });
        main.querySelectorAll('a.forgot, .licence_block a').forEach(link => {
            link.classList.add('link-slide', 'underline');
        });
        main.querySelectorAll('.alert-danger').forEach(error => error.setAttribute('role', 'alert'));
        busy(false);
        if (wiredDocuments.has(doc)) return;
        wiredDocuments.add(doc);
        doc.addEventListener('keydown', event => {
            if (event.key === 'Escape') dialog.close();
        });
        doc.addEventListener('click', event => {
            const tab = event.target.closest('a[data-toggle="tab"][href^="#"]');
            if (!tab) return;
            const tabs = tab.closest('.nav-tabs');
            const panel = doc.getElementById(tab.hash.slice(1));
            if (!tabs || !panel) return;
            event.preventDefault();
            tabs.querySelectorAll('li').forEach(item => item.classList.toggle('active', item.contains(tab)));
            Array.from(panel.parentElement.children).forEach(item => item.classList.toggle('active', item === panel));
        });
        doc.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            const form = event.target;
            if (form.getAttribute('aria-busy') === 'true') {
                event.preventDefault();
                return;
            }
            form.setAttribute('aria-busy', 'true');
        });
    });

    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        frame.removeAttribute('src');
        opener?.focus();
    });
})();
