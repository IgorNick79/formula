(() => {
    const dialog = document.querySelector('#feedback-dialog');
    const content = dialog.querySelector('[data-feedback-content]');
    const title = dialog.querySelector('#feedback-title');
    const description = dialog.querySelector('[data-feedback-description]');
    const callbackDescription = [...description.childNodes].map(node => node.cloneNode(true));
    let trigger;
    let load;

    async function request(url, options = {}) {
        const response = await fetch(url, { ...options, credentials: 'same-origin' });
        if (!response.ok && response.status !== 422) throw new Error('Feedback request failed');
        return new DOMParser().parseFromString(await response.text(), 'text/html');
    }

    function message(text, error = false) {
        const node = document.createElement('p');
        node.dataset.feedbackStatus = '';
        node.setAttribute('role', error ? 'alert' : 'status');
        node.textContent = text;
        return node;
    }

    document.addEventListener('click', async event => {
        const opener = event.target.closest('[data-popup="callback"], .vacancy-page [data-popup="resume"]');
        if (opener) {
            event.preventDefault();
            if (dialog.open) return;
            trigger = opener;
            const resume = opener.dataset.popup === 'resume';
            const url = new URL(dialog.dataset.feedbackUrl, location.origin);
            url.searchParams.set('kind', resume ? 'resume' : 'callback');
            dialog.dataset.feedbackKind = resume ? 'resume' : 'callback';
            title.textContent = resume ? 'Отклик на вакансию' : 'Заказ звонка';
            if (resume) {
                description.replaceChildren('Будем рады познакомиться!', document.createElement('br'),
                    'Расскажите немного о себе и своём опыте.');
            } else {
                description.replaceChildren(...callbackDescription.map(node => node.cloneNode(true)));
            }
            dialog.showModal();
            content.replaceChildren(message('Загрузка…'));
            load?.abort();
            const controller = new AbortController();
            load = controller;
            try {
                const page = await request(url, { signal: controller.signal });
                if (controller.signal.aborted) return;
                const form = page.querySelector('[data-feedback-form], [data-feedback-status]');
                if (!form) throw new Error('Form missing');
                const vacancy = form.querySelector('[data-feedback-vacancy]');
                if (vacancy && opener.dataset.vacancyTitle) vacancy.value = opener.dataset.vacancyTitle;
                content.replaceChildren(form);
                if (!resume) content.querySelector('input:not([type=hidden])')?.focus({preventScroll: true});
            } catch (error) {
                if (!controller.signal.aborted) content.replaceChildren(message('Не удалось загрузить форму. Повторите попытку.', true));
            }
        } else if (dialog.open && (event.target === dialog || event.target.closest('[data-feedback-close]'))) {
            dialog.close();
        }
    });
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        load?.abort();
        trigger?.focus();
    });

    document.querySelectorAll('[data-feedback-inline]').forEach(container => {
        container.append(message('Загрузка…'));
        request(container.dataset.feedbackInline).then(page => {
            const form = page.querySelector('[data-feedback-form], [data-feedback-status]');
            if (!form) throw new Error('Form missing');
            container.replaceChildren(form);
        }).catch(() => container.replaceChildren(message('Не удалось загрузить форму. Обновите страницу.', true)));
    });

    if (dialog.hasAttribute('data-contact-form')) {
        const stub = document.querySelector('.section-help form[action="#"]');
        if (stub) {
            stub.id = 'feedback-contact';
            const submit = stub.querySelector('[type=submit]');
            submit.disabled = true;
            stub.addEventListener('submit', event => event.preventDefault());
            request('/local/ajax/feedback.php?kind=contacts').then(page => {
                const form = page.querySelector('[data-feedback-form], [data-feedback-status]');
                if (!form) throw new Error('Contact form missing');
                form.id = stub.id;
                stub.replaceWith(form);
                if (location.hash === '#feedback-contact') form.scrollIntoView();
            }).catch(() => stub.append(message('Не удалось загрузить форму. Обновите страницу.', true)));
        }
    }

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('[data-feedback-form]')) return;
        event.preventDefault();
        if (form.getAttribute('aria-busy') === 'true') return;

        const body = new FormData(form);
        const submit = form.querySelector('[type=submit]');
        const currentStatus = form.querySelector('[data-feedback-status]');
        const pending = message('Отправляем…');
        if (currentStatus) currentStatus.replaceWith(pending);
        else form.append(pending);
        form.setAttribute('aria-busy', 'true');
        submit.disabled = true;
        try {
            const page = await request(form.action, { method: 'POST', body });
            const status = page.querySelector('[data-feedback-status]');
            if (!status || status.hidden) throw new Error('Missing form result');
            if (status.hasAttribute('data-feedback-success')) {
                form.replaceWith(status);
            } else {
                const freshCaptcha = page.querySelector('[name=captcha_sid]');
                const captcha = form.querySelector('[name=captcha_sid]');
                if (freshCaptcha && captcha) captcha.parentElement.replaceWith(freshCaptcha.parentElement);
                pending.replaceWith(status);
            }
        } catch {
            pending.replaceWith(message('Не удалось отправить форму. Повторите попытку.', true));
        } finally {
            form.removeAttribute('aria-busy');
            submit.disabled = false;
        }
    });
})();
