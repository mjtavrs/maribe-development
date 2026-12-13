const visibilityObserver = typeof IntersectionObserver === 'function'
    ? new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('skeleton-visible');
            visibilityObserver.unobserve(entry.target);
        });
    }, { rootMargin: '200px' })
    : null;

export function trackImageLoading(image, container, onError) {
    if (!image || !container) return;
    let settled = false;

    container.classList.add('skeleton-surface', 'is-image-loading');
    container.classList.remove('is-image-loaded', 'is-image-error');
    if (visibilityObserver) visibilityObserver.observe(container);
    else container.classList.add('skeleton-visible');

    const markLoaded = () => {
        if (settled) return;
        settled = true;
        visibilityObserver?.unobserve(container);
        container.classList.remove('skeleton-visible');
        container.classList.remove('is-image-loading');
        container.classList.add('is-image-loaded');
    };

    const markFailed = () => {
        if (settled) return;
        settled = true;
        visibilityObserver?.unobserve(container);
        container.classList.remove('skeleton-visible');
        container.classList.remove('is-image-loading');
        container.classList.add('is-image-error');
        if (typeof onError === 'function') onError();
    };

    image.addEventListener('load', markLoaded, { once: true });
    image.addEventListener('error', markFailed, { once: true });

    if (image.complete) {
        queueMicrotask(() => image.naturalWidth > 0 ? markLoaded() : markFailed());
    }
}
