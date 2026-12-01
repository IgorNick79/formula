(() => {
    if (window.frameElement?.hasAttribute('data-personal-password-frame')) {
        document.documentElement.classList.add('personal-password-embedded');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('[data-personal-password] form');
        if (!form) return;
        if (!window.frameElement?.hasAttribute('data-personal-password-frame')) {
            form.querySelector('[data-personal-recovery]').dataset.authOpen = 'recovery';
        }

        const password = form.elements.USER_PASSWORD;
        const confirmation = form.elements.USER_CONFIRM_PASSWORD;
        const submit = form.elements.change_account_password;
        const current = form.elements.USER_CURRENT_PASSWORD;
        const meter = form.querySelector('[data-password-strength]');
        const strengthLabel = form.querySelector('[data-password-strength-label]');
        const minLength = Number(form.dataset.passwordMinLength);
        const email = form.dataset.passwordEmail.toLowerCase();
        const validate = (event) => {
            const value = password.value;
            const length = Array.from(value).length;
            const hasLetters = /\p{L}/u.test(value);
            const hasDigits = /\p{Nd}/u.test(value);
            const rules = {length: length >= minLength, characters: hasLetters && hasDigits, email: Boolean(value) && value.toLowerCase() !== email};
            const strength = !value ? 0 : !rules.email ? 1
                : rules.length && rules.characters ? (length >= minLength + 4 || /[^\p{L}\p{Nd}\s]/u.test(value) ? 4 : 3)
                : rules.length || rules.characters ? 2 : 1;
            meter.dataset.passwordStrength = String(strength);
            strengthLabel.textContent = ['Надёжность пароля', 'Надёжность: низкая', 'Надёжность: средняя', 'Надёжность: высокая', 'Надёжность: очень высокая'][strength];
            for (const [rule, passed] of Object.entries(rules)) {
                form.querySelector('[data-password-rule="' + rule + '"]').dataset.passed = String(passed);
            }
            const checks = [
                [current, current.value ? '' : 'Введите текущий пароль.'],
                [password, !rules.length ? 'Введите не менее ' + minLength + ' символов.'
                    : !rules.characters ? 'Добавьте буквы и цифры.'
                    : !rules.email ? 'Пароль не должен совпадать с e-mail.' : ''],
                [confirmation, !confirmation.value ? 'Повторите новый пароль.'
                    : confirmation.value !== value ? 'Пароли не совпадают.' : ''],
            ];
            for (const [field, message] of checks) {
                field.setCustomValidity(message);
                const error = document.getElementById(field.id + '-error');
                if (!event || (event.target !== field && (field !== confirmation || !confirmation.value))) continue;
                const show = Boolean(message) && (event.type === 'focusout' || !error.hidden || field === confirmation && Boolean(confirmation.value));
                error.textContent = show ? message : '';
                error.hidden = !show;
                if (show) field.setAttribute('aria-invalid', 'true');
                else field.removeAttribute('aria-invalid');
            }
            submit.disabled = !form.matches(':valid');
        };
        form.addEventListener('input', validate);
        form.addEventListener('focusout', validate);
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
