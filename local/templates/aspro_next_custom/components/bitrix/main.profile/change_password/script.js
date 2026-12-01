(() => {
    if (window.frameElement?.hasAttribute('data-personal-password-frame')) {
        document.documentElement.classList.add('personal-password-embedded');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('[data-personal-password] form');
        if (!form) return;

        const password = form.elements.USER_PASSWORD;
        const confirmation = form.elements.USER_CONFIRM_PASSWORD;
        const submit = form.elements.change_account_password;
        const mismatch = document.getElementById('settings-password-mismatch');
        const validate = () => {
            const different = Boolean(confirmation.value) && confirmation.value !== password.value;
            mismatch.hidden = !different;
            confirmation.setCustomValidity(different ? mismatch.textContent.trim() : '');
            submit.disabled = !form.checkValidity();
        };
        form.addEventListener('input', validate);
        validate();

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
