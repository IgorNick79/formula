document.addEventListener('DOMContentLoaded', () => {
    const advantages = document.querySelector('[data-vacancy-advantages]');
    if (!advantages) return;
    const track = advantages.querySelector('.vacancy-benefits');
    const cards = [...track.children];
    const dots = [...advantages.querySelectorAll('.vacancy-benefit-dots button')];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const position = index => cards[index].offsetLeft - cards[0].offsetLeft;
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => track.scrollTo({
            left: position(index),
            behavior: reducedMotion.matches ? 'instant' : 'smooth',
        }));
    });
    track.addEventListener('scroll', () => {
        const index = cards.reduce((nearest, card, candidate) =>
            Math.abs(track.scrollLeft - position(candidate)) < Math.abs(track.scrollLeft - position(nearest)) ? candidate : nearest, 0);
        dots.forEach((dot, candidate) => dot.setAttribute('aria-pressed', String(candidate === index)));
    }, {passive: true});
});
