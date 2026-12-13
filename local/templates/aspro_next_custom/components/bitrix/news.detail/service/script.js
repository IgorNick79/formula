(function () {
    'use strict';

    function init() {
        const service = document.querySelector('.service-detail');
        const businessServices = document.querySelector('.business-services');
        if (!service && !businessServices) return;

        const portfolio = service?.querySelector('.section-promo');
        // Slots follow the Figma stacking order and are shared by all service collages.
        const slots = [
            ['.collage-top .img-right .img', 0.30],
            ['.collage-bottom .img-left .img', 0.30],
            ['.collage-bottom .img-right .img', 0.60],
            ['.collage-top .img-right .img2', 0.45],
            ['.collage-bottom .img-left .img2', 0.65],
            ['.collage-top .img-left .img', 0.30],
            ['.collage-top .img-left .img2', 0.60]
        ];
        const photos = slots.flatMap(([slot, speed], index) => {
            const element = portfolio?.querySelector(slot);
            return element ? [{element, speed, delay: (index % 3) * 320, shift: null}] : [];
        });

        if ('IntersectionObserver' in window) {
            const reveal = new IntersectionObserver(entries => {
                for (const entry of entries) {
                    if (entry.intersectionRatio < 0.25) continue;
                    entry.target.classList.add('service-reveal-visible');
                    reveal.unobserve(entry.target);
                }
            }, {threshold: 0.25});

            function observe(element, delay = 0, narrowDelay = delay) {
                element.style.setProperty('--service-reveal-delay', delay + 'ms');
                element.style.setProperty('--service-reveal-narrow-delay', narrowDelay + 'ms');
                element.classList.add('service-reveal');
                reveal.observe(element);
            }

            service?.querySelectorAll(
                '.section-head h1, .section-step .block-head, .section-promo .block .text, ' +
                '.section-reviews .slider > .heading, .section-faq .head-title, .section-help .first > .heading'
            ).forEach(element => observe(element));
            if (businessServices) observe(businessServices.querySelector('h2'));
            for (const section of document.querySelectorAll('.service-detail .section-step, .business-services')) {
                section.querySelectorAll('.items > .item').forEach((card, index) => {
                    observe(card, index * 220, (index % 3) * 220);
                });
            }
            for (const {element, delay} of photos) {
                const image = element.querySelector('img');
                if (image) observe(image, delay);
            }
        }

        if (!photos.length) return;

        const enabled = matchMedia('(min-width: 701px) and (prefers-reduced-motion: no-preference)');
        let frame = 0;
        let last = 0;

        function request() {
            if (enabled.matches && !frame) frame = requestAnimationFrame(update);
        }

        function update(now) {
            frame = 0;
            const elapsed = last ? now - last : 16.7;
            const smoothing = 1 - Math.pow(0.95, elapsed / 16.7);
            const height = window.innerHeight;
            const anchor = 0.35 * height;
            let moving = false;

            // Read every photo before writing the new translations.
            const offsets = photos.map(({element, speed, shift}) => {
                const rect = element.getBoundingClientRect();
                const center = rect.top + rect.height / 2 - (shift ?? 0);
                const progress = Math.min(1, Math.max(0, (center - anchor) / (height - anchor + rect.height / 2)));
                const target = progress * 40 * speed;
                const next = shift === null ? target : shift + (target - shift) * smoothing;
                if (Math.abs(target - next) <= 0.05) return target;
                moving = true;
                return next;
            });
            photos.forEach((photo, index) => {
                const shift = offsets[index];
                if (shift === photo.shift) return;
                photo.shift = shift;
                photo.element.style.setProperty('--service-photo-shift', shift + 'px');
            });

            last = moving ? now : 0;
            if (moving) request();
        }

        window.addEventListener('scroll', request, {passive: true});
        window.addEventListener('resize', request);
        enabled.addEventListener('change', () => {
            if (enabled.matches) {
                request();
                return;
            }
            cancelAnimationFrame(frame);
            frame = 0;
            last = 0;
            for (const photo of photos) {
                photo.shift = null;
                photo.element.style.removeProperty('--service-photo-shift');
            }
        });
        if ('ResizeObserver' in window) new ResizeObserver(request).observe(portfolio);
        request();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, {once: true});
    } else {
        init();
    }
})();
