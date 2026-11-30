(() => {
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
