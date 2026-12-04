const tabs = document.querySelector('[data-mobile-tabs]');

if (tabs) {
    const links = [...tabs.querySelectorAll('[data-tab]')];
    const lens = tabs.querySelector('.mobile-tab-lens');
    const pageTab = links.findIndex(link => link.hasAttribute('aria-current'));
    const phone = matchMedia('(max-width: 767px)');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const motionKey = 'yourbarang:tab-motion';

    function takeMotion() {
        try {
            const incoming = sessionStorage.getItem(motionKey);
            sessionStorage.removeItem(motionKey);
            return incoming ? JSON.parse(incoming) : null;
        } catch {
            return null;
        }
    }

    // Let the server determine the selected tab. Animate only the visual lens.
    const incoming = takeMotion();
    if (typeof lens.animate === 'function' && phone.matches && !reduced.matches && incoming?.path === location.pathname &&
        Date.now() - incoming.time < 3000 && Number.isInteger(incoming.from) &&
        links[incoming.from] && incoming.from !== pageTab) {
        const direction = Math.sign(pageTab - incoming.from);
        lens.animate([
            { transform: 'translateX(' + (incoming.from * 100) + '%) scaleX(.91)' },
            { transform: 'translateX(' + ((pageTab + direction * .045) * 100) + '%) scaleX(1.045)', offset: .7 },
            { transform: 'translateX(' + (pageTab * 100) + '%) scaleX(1)' },
        ], { duration: 290, easing: 'cubic-bezier(.18,.8,.22,1)' });
    }

    tabs.addEventListener('click', event => {
        const link = event.target.closest('[data-tab]');
        if (!link || reduced.matches || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const destination = new URL(link.href);
        if (destination.pathname === location.pathname) return;
        try {
            sessionStorage.setItem(motionKey, JSON.stringify({
                from: pageTab,
                path: destination.pathname,
                time: Date.now(),
            }));
        } catch {
            // Navigation still works when storage is disabled.
        }
    });

    const viewport = window.visualViewport;
    if (viewport) {
        const root = document.documentElement;
        let frame = 0;
        let previousHeight = null;

        function moveForKeyboard() {
            if (frame) return;
            frame = requestAnimationFrame(() => {
                frame = 0;
                const editing = document.activeElement?.matches(
                    'textarea, input:is([type="text"], [type="search"], [type="password"], [type="email"], [type="number"], [type="tel"], [type="url"], :not([type])), [contenteditable="true"]'
                );
                const keyboardOpen = phone.matches && editing && viewport.scale === 1 &&
                    window.innerHeight - viewport.height > 115;
                root.classList.toggle('keyboard-open', keyboardOpen);
                if (keyboardOpen && previousHeight !== viewport.height) {
                    root.style.setProperty('--visible-height', viewport.height + 'px');
                } else if (!keyboardOpen && previousHeight !== null) {
                    root.style.removeProperty('--visible-height');
                }
                previousHeight = keyboardOpen ? viewport.height : null;
            });
        }

        viewport.addEventListener('resize', moveForKeyboard);
        document.addEventListener('focusin', moveForKeyboard);
        document.addEventListener('focusout', moveForKeyboard);
        window.addEventListener('pageshow', moveForKeyboard);
    }
}
