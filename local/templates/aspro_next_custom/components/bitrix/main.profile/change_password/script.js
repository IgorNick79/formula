(() => {
    if (window.frameElement?.hasAttribute('data-personal-password-frame')) {
        document.documentElement.classList.add('personal-password-embedded');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('[data-personal-password] form');
        if (!form) return;

        const password = form.elements.USER_PASSWORD;
        const confirmation = form.elements.USER_CONFIRM_PASSWORD;
        const validate = () => {
            confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'Пароли не совпадают.' : '');
        };
        password.addEventListener('input', validate);
        confirmation.addEventListener('input', validate);

        form.querySelectorAll('.personal-password-toggle').forEach(button => {
            const input = button.previousElementSibling;
            button.hidden = false;
            button.addEventListener('click', () => {
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(visible));
                button.setAttribute('aria-label', visible ? 'Скрыть пароль' : 'Показать пароль');
            });
        });
    });
})();
