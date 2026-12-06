import '@uswds/uswds';

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.querySelectorAll('[data-carousel]').forEach((carousel) => {
    const slides = [...carousel.querySelectorAll('[data-slide]')];
    const dots = [...carousel.querySelectorAll('[data-goto-slide]')];
    const pauseButton = carousel.querySelector('[data-carousel-pause]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const interval = 7000;
    let current = 0;
    let timer = null;
    let pausedByUser = reducedMotion;

    if (slides.length < 2) {
        slides[0]?.querySelector('video')?.play().catch(() => {});
        return;
    }

    const show = (index) => {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            const active = i === current;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            slide.querySelectorAll('a, button').forEach((el) => { el.tabIndex = active ? 0 : -1; });
            const video = slide.querySelector('video');
            if (video) {
                if (active) {
                    video.preload = 'auto';
                    video.play().catch(() => {});
                } else {
                    video.pause();
                }
            }
        });
        dots.forEach((dot, i) => {
            dot.classList.toggle('is-active', i === current);
            dot.setAttribute('aria-selected', i === current ? 'true' : 'false');
        });
        restartProgress();
    };

    const restartProgress = () => {
        carousel.classList.remove('is-running');
        void carousel.offsetWidth;
        if (!pausedByUser) carousel.classList.add('is-running');
    };

    const stop = () => {
        clearInterval(timer);
        timer = null;
    };

    const start = () => {
        stop();
        if (pausedByUser) return;
        timer = setInterval(() => show(current + 1), interval);
        restartProgress();
    };

    carousel.querySelector('[data-carousel-next]').addEventListener('click', () => { show(current + 1); start(); });
    carousel.querySelector('[data-carousel-prev]').addEventListener('click', () => { show(current - 1); start(); });
    dots.forEach((dot) => dot.addEventListener('click', () => { show(Number(dot.dataset.gotoSlide)); start(); }));

    pauseButton.addEventListener('click', () => {
        pausedByUser = !pausedByUser;
        carousel.classList.toggle('is-paused', pausedByUser);
        pauseButton.setAttribute('aria-label', pausedByUser ? 'Play slideshow' : 'Pause slideshow');
        if (pausedByUser) {
            stop();
            carousel.classList.remove('is-running');
        } else {
            start();
        }
    });

    carousel.addEventListener('mouseenter', () => { stop(); carousel.classList.add('is-hovered'); });
    carousel.addEventListener('mouseleave', () => { carousel.classList.remove('is-hovered'); start(); });
    carousel.addEventListener('focusin', stop);
    carousel.addEventListener('focusout', start);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

    carousel.classList.toggle('is-paused', pausedByUser);
    show(0);
    start();
});

const siteNav = document.querySelector('[data-site-nav]');
if (siteNav) {
    const toggle = siteNav.querySelector('[data-nav-toggle]');
    const onScroll = () => siteNav.classList.toggle('is-scrolled', window.scrollY > 40);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    toggle.addEventListener('click', () => {
        const open = !siteNav.classList.contains('is-open');
        siteNav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    siteNav.querySelectorAll('.site-nav__menu a').forEach((link) => link.addEventListener('click', () => {
        siteNav.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
    }));
}
