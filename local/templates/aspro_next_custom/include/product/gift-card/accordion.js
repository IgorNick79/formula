document.addEventListener('click', function (event) {
    const button = event.target.closest('.gift-certificate-accordion__item > button');
    if (!button) return;

    const expanded = button.getAttribute('aria-expanded') === 'true';
    const panel = document.getElementById(button.getAttribute('aria-controls'));
    button.setAttribute('aria-expanded', String(!expanded));
    panel.inert = expanded;
});
