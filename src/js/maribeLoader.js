(function initializeMaribeLoader() {
    const DISPLAY_DELAY = 150;
    const FADE_DURATION = 200;
    const CYCLE_DURATION = 1000;
    const PIECE_ORDER = [12, 10, 15, 14, 11, 9, 5, 6, 13, 7, 3, 4, 8, 1, 2];
    const EASING = 'cubic-bezier(.4,0,.2,1)';

    let showTimer = null;
    let hideTimer = null;
    let animations = [];
    let activeContext = null;

    function getElements() {
        return {
            overlay: document.getElementById('maribeLoader'),
            content: document.getElementById('smoothOpening'),
            status: document.getElementById('maribeLoaderStatus')
        };
    }

    function prefersReducedMotion() {
        return document.body?.dataset.a11yMotion === 'reduced'
            || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    }

    function stopAnimations() {
        animations.forEach(animation => animation.cancel());
        animations = [];
    }

    function startAnimations(overlay) {
        stopAnimations();
        const pieces = Array.from(overlay.querySelectorAll('.maribe-loader__piece'));
        const canAnimate = !prefersReducedMotion()
            && pieces.every(piece => typeof piece.animate === 'function');

        overlay.dataset.motion = canAnimate ? 'animated' : 'static';
        if (!canAnimate) return;

        animations = pieces.map((piece, index) => {
            const rank = PIECE_ORDER.indexOf(index + 1);
            const start = .055 + rank * .024;
            const peak = start + .13;
            const fadeStart = .46 + rank * .014;
            const fadeEnd = .76 + rank * .014;

            return piece.animate([
                { opacity: .18, offset: 0 },
                { opacity: .18, offset: start, easing: EASING },
                { opacity: 1, offset: peak },
                { opacity: 1, offset: fadeStart, easing: EASING },
                { opacity: .18, offset: fadeEnd },
                { opacity: .18, offset: 1 }
            ], {
                duration: CYCLE_DURATION,
                iterations: Infinity,
                fill: 'both'
            });
        });
    }

    function activate(context) {
        const { overlay, content, status } = getElements();
        if (!overlay || activeContext !== context) return;

        activeContext = context;
        overlay.dataset.active = 'true';
        overlay.setAttribute('aria-hidden', 'false');
        content?.setAttribute('aria-busy', 'true');
        if (content) content.inert = true;

        if (status) {
            status.textContent = context === 'form'
                ? overlay.dataset.formMessage || ''
                : overlay.dataset.projectMessage || '';
        }

        startAnimations(overlay);
    }

    function show(context) {
        if (context !== 'form' && context !== 'project') return;

        window.clearTimeout(showTimer);
        window.clearTimeout(hideTimer);
        activeContext = context;
        showTimer = window.setTimeout(() => activate(context), DISPLAY_DELAY);
    }

    function hide() {
        const { overlay, content, status } = getElements();
        window.clearTimeout(showTimer);
        window.clearTimeout(hideTimer);
        showTimer = null;
        activeContext = null;
        stopAnimations();

        if (content) {
            content.inert = false;
            content.removeAttribute('aria-busy');
        }

        if (!overlay) return;
        overlay.dataset.active = 'false';
        overlay.dataset.motion = 'static';
        overlay.setAttribute('aria-hidden', 'true');
        if (status) status.textContent = '';

        hideTimer = window.setTimeout(() => {
            overlay.dataset.active = 'false';
        }, FADE_DURATION);
    }

    window.MaribeLoader = Object.freeze({ show, hide });
    window.addEventListener('pageshow', hide);
})();
