const navbar = document.querySelector('[data-app-navbar]');

if (navbar) {
    const syncNavbarScroll = () => {
        navbar.classList.toggle('is-scrolled', window.scrollY > 4);
    };

    syncNavbarScroll();
    window.addEventListener('scroll', syncNavbarScroll, { passive: true });
}

document.querySelectorAll('[data-avatar-img]').forEach((img) => {
    const showFallback = () => {
        img.classList.add('is-hidden');
        const fallback = img.parentElement?.querySelector('[data-avatar-fallback]') ?? null;
        fallback?.classList.remove('is-hidden');
    };

    img.addEventListener('error', showFallback);

    if (img instanceof HTMLImageElement && img.complete && img.naturalWidth === 0) {
        showFallback();
    }
});
