const tabs = document.querySelector('[data-mobile-tabs]');

if (tabs) {
    const links = [...tabs.querySelectorAll('[data-tab]')];
    const lens = tabs.querySelector('.mobile-tab-lens');
    const pageTab = links.findIndex(link => link.hasAttribute('aria-current'));
    const phone = matchMedia('(max-width: 767px)');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const motionKey = 'yourbarang:tab-motion';
    let lensMotion;
    let gesture;
    let dragFrame = 0;
    let suppressClick = false;

    function takeMotion() {
        try {
            const incoming = sessionStorage.getItem(motionKey);
            sessionStorage.removeItem(motionKey);
            return incoming ? JSON.parse(incoming) : null;
        } catch {
            return null;
        }
    }

    function settleLens(from) {
        if (from === pageTab || typeof lens.animate !== 'function' || reduced.matches) return;
        const direction = Math.sign(pageTab - from);
        lensMotion?.cancel();
        lensMotion = lens.animate([
            { transform: 'translateX(' + (from * 100) + '%) scaleX(.96)' },
            { transform: 'translateX(' + ((pageTab + direction * .045) * 100) + '%) scaleX(1.045)', offset: .7 },
            { transform: 'translateX(' + (pageTab * 100) + '%) scaleX(1)' },
        ], { duration: 290, easing: 'cubic-bezier(.18,.8,.22,1)' });
    }

    function rememberMotion(href, from) {
        const destination = new URL(href);
        if (destination.pathname === location.pathname) return;
        try {
            sessionStorage.setItem(motionKey, JSON.stringify({
                from,
                path: destination.pathname,
                time: Date.now(),
            }));
        } catch {
            // Navigation still works when storage is disabled.
        }
    }

    // The destination is always selected by the page. The lens can indicate a preview.
    const incoming = takeMotion();
    if (phone.matches && incoming?.path === location.pathname && Date.now() - incoming.time < 3000 &&
        Number.isFinite(incoming.from) && incoming.from >= 0 && incoming.from < links.length) {
        settleLens(incoming.from);
    }

    tabs.addEventListener('click', event => {
        if (suppressClick) {
            event.preventDefault();
            suppressClick = false;
            return;
        }
        const link = event.target.closest('[data-tab]');
        if (!link || reduced.matches || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        rememberMotion(link.href, pageTab);
    });

    tabs.addEventListener('pointerdown', event => {
        if (event.isPrimary) suppressClick = false;
        if (!phone.matches || reduced.matches || !event.isPrimary || event.pointerType !== 'touch' ||
            !event.target.closest('[aria-current="page"]')) return;

        gesture = {
            id: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            tabWidth: links[pageTab].getBoundingClientRect().width,
            position: pageTab,
            dragging: false,
        };
        tabs.setAttribute('data-lens-pressed', '');
    });

    tabs.addEventListener('pointermove', event => {
        if (gesture?.id !== event.pointerId) return;
        const dx = event.clientX - gesture.x;
        const dy = event.clientY - gesture.y;
        if (!gesture.dragging) {
            if (Math.max(Math.abs(dx), Math.abs(dy)) < 8) return;
            if (Math.abs(dy) >= Math.abs(dx)) {
                finishDrag(event, false);
                return;
            }
            gesture.dragging = true;
            lensMotion?.cancel();
            // Touch already captures the pointer on the original link. Moving that
            // capture to the nav would cancel the gesture when the link loses it.
            tabs.setAttribute('data-lens-dragging', '');
        }
        const limit = links.length - 1;
        gesture.position = Math.max(0, Math.min(limit, pageTab + dx / gesture.tabWidth));
        if (!dragFrame) {
            dragFrame = requestAnimationFrame(() => {
                dragFrame = 0;
                if (gesture?.dragging) tabs.style.setProperty('--tab-preview', gesture.position);
            });
        }
    });

    function finishDrag(event, commit) {
        if (gesture?.id !== event.pointerId) return;
        const { dragging, x, tabWidth } = gesture;
        const position = commit && dragging
            ? Math.max(0, Math.min(links.length - 1, pageTab + (event.clientX - x) / tabWidth))
            : gesture.position;
        gesture = undefined;
        cancelAnimationFrame(dragFrame);
        dragFrame = 0;
        tabs.removeAttribute('data-lens-pressed');
        tabs.removeAttribute('data-lens-dragging');
        tabs.style.removeProperty('--tab-preview');
        if (!dragging) return;

        suppressClick = commit;
        const next = Math.round(position);
        if (commit && next !== pageTab) {
            const href = links[next].href;
            rememberMotion(href, position);
            // Keep the lens under the finger while the next document loads.
            tabs.style.setProperty('--tab-preview', position);
            location.assign(href);
        } else {
            settleLens(position);
        }
    }

    tabs.addEventListener('pointerup', event => finishDrag(event, true));
    tabs.addEventListener('pointercancel', event => finishDrag(event, false));
    tabs.addEventListener('lostpointercapture', event => finishDrag(event, false));
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            tabs.style.removeProperty('--tab-preview');
            suppressClick = false;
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
