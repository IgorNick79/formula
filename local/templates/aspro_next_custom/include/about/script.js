document.addEventListener('DOMContentLoaded', () => {
    const about = document.querySelector('.company-about');
    if (!about) return;
    const mobile = window.matchMedia('(max-width: 767px)');
    const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth';
    const scrollers = new Map();
    about.querySelectorAll('[data-about-step]').forEach(button => {
        const track = document.getElementById(button.getAttribute('aria-controls'));
        if (!scrollers.has(track)) scrollers.set(track, []);
        scrollers.get(track).push(button);
        button.addEventListener('click', () => {
            const step = track.children[1].offsetLeft - track.children[0].offsetLeft;
            track.scrollBy({left: Number(button.dataset.aboutStep) * step, behavior});
        });
    });
    for (const [track, buttons] of scrollers) {
        const update = () => buttons.forEach(button => {
            button.disabled = Number(button.dataset.aboutStep) < 0
                ? track.scrollLeft < 1 : track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
        });
        track.addEventListener('scroll', update, {passive: true});
        window.addEventListener('resize', update);
        update();
    }
    const timeline = document.getElementById('about-timeline');
    const years = [...timeline.children];
    const updateTimeline = () => {
        const first = years[0].offsetLeft;
        const nearest = years.reduce((closest, year) => Math.abs(year.offsetLeft - first - timeline.scrollLeft)
            < Math.abs(closest.offsetLeft - first - timeline.scrollLeft) ? year : closest);
        years.forEach(year => year.toggleAttribute('data-current', year === nearest));
    };
    timeline.addEventListener('scroll', updateTimeline, {passive: true});
    updateTimeline();

    const reviews = about.querySelector('[data-about-reviews]');
    const dots = [...reviews.querySelectorAll('[data-about-review-select]')];
    const select = index => {
        reviews.dataset.active = index;
        dots.forEach((dot, candidate) => dot.setAttribute('aria-pressed', String(candidate === index)));
    };
    const selectDefault = () => select(mobile.matches ? 1 : 0);
    selectDefault();
    mobile.addEventListener('change', selectDefault);
    dots.forEach((dot, index) => dot.addEventListener('click', () => select(index)));
    reviews.querySelectorAll('[data-about-review-step]').forEach(button => {
        button.addEventListener('click', () => select((Number(reviews.dataset.active) + Number(button.dataset.aboutReviewStep) + dots.length) % dots.length));
    });

    const nav = about.querySelector('.about-nav');
    const syncNavigation = () => {
        const hash = window.location.hash || '#about-us';
        nav.querySelectorAll('a[href^="#"]').forEach(link => {
            if (link.hash === hash) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    };
    window.addEventListener('hashchange', syncNavigation);
    syncNavigation();
});
