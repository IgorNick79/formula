document.addEventListener('DOMContentLoaded', () => {
    const about = document.querySelector('.company-about');
    if (!about) return;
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

    const nav = about.querySelector('.about-nav');
    const header = document.querySelector('.header');
    if (header) {
        const syncHeaderHeight = () => about.style.setProperty('--about-header-height', header.offsetHeight + 'px');
        syncHeaderHeight();
        new ResizeObserver(syncHeaderHeight).observe(header);
    }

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
