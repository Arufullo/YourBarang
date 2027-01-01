const parseChat = html => new DOMParser().parseFromString(html, 'text/html');

async function chatRequest(url, options = {}) {
    return fetch(url, {
        cache: 'no-store',
        signal: typeof AbortSignal.timeout === 'function' ? AbortSignal.timeout(8000) : undefined,
        ...options,
        headers: { Accept: 'application/json', ...options.headers },
    });
}

function pollChat(header, apply, unavailable, failed = () => {}, {
    url = location.href,
    interval = 3000,
    read = async response => parseChat(await response.text()),
} = {}) {
    let timer;
    let current;
    let stopped = false;

    function refresh() {
        if (stopped || document.hidden) return;
        if (current) return current;
        clearTimeout(timer);
        current = (async () => {
            const response = await chatRequest(url, { headers: header ? { [header]: '1' } : {} });
            if ([401, 403, 404, 419].includes(response.status) || response.redirected) {
                stopped = true;
                unavailable();
                return;
            }
            if (!response.ok) throw new Error('Could not update chat');
            apply(await read(response));
        })().catch(failed).finally(() => {
            current = null;
            if (!stopped) timer = setTimeout(refresh, interval);
        });
        return current;
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else refresh();
    });
    timer = setTimeout(refresh, interval);
    return refresh;
}

const chat = document.querySelector('[data-live-chat]');
if (chat) {
    const log = chat.querySelector('[data-chat-log]');
    const jump = chat.querySelector('[data-chat-jump]');
    const form = chat.querySelector('[data-chat-form]');
    const field = form.querySelector('textarea');
    const submit = form.querySelector('button[type="submit"], button');
    const status = chat.querySelector('[data-chat-status]');
    const connection = chat.querySelector('[data-chat-connection]');
    let closed = false;

    const acknowledge = typeof IntersectionObserver === 'function' ? new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting || entry.intersectionRatio < 0.75 || document.hidden) continue;
            acknowledge.unobserve(entry.target);
            markRead(entry.target);
        }
    }, { threshold: 0.75 }) : null;
    function watchUnread() {
        acknowledge?.disconnect();
        log.querySelectorAll('[data-chat-read]').forEach(readForm => acknowledge?.observe(readForm));
    }

    const isNearEnd = () => log.scrollHeight - log.scrollTop - log.clientHeight < 48;
    const scrollToEnd = () => {
        log.scrollTop = log.scrollHeight;
        jump.hidden = true;
    };
    scrollToEnd();
    jump.addEventListener('click', () => {
        scrollToEnd();
        log.focus({ preventScroll: true });
    });
    log.addEventListener('scroll', () => {
        if (isNearEnd()) jump.hidden = true;
    }, { passive: true });

    function closeChat() {
        closed = true;
        acknowledge?.disconnect();
        jump.hidden = true;
        log.replaceChildren();
        field.readOnly = true;
        submit.disabled = true;
        connection.textContent = 'Percakapan tidak tersedia. Muat ulang halaman untuk mencoba lagi.';
    }

    const refresh = pollChat('X-Chat-Timeline', page => {
        if (closed) return;
        const next = page.querySelector('[data-chat-revision]');
        if (!next) throw new Error('Missing chat timeline');
        connection.textContent = '';
        if (next.dataset.chatRevision === log.firstElementChild?.dataset.chatRevision) return;
        if (log.contains(document.activeElement) && document.activeElement.matches('a, button')) return;

        const nearBottom = isNearEnd();
        const newMessage = next.dataset.chatLatest !== log.firstElementChild?.dataset.chatLatest;
        const previousPosition = log.scrollTop;
        log.replaceChildren(next);
        if (nearBottom) scrollToEnd();
        else {
            log.scrollTop = previousPosition;
            if (newMessage) jump.hidden = false;
        }
        watchUnread();
    }, closeChat, () => {
        if (!closed) connection.textContent = 'Gagal memperbarui pesan. Mencoba lagi…';
    });

    watchUnread();
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && !closed) watchUnread();
    });
    field.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || event.shiftKey || event.isComposing || !matchMedia('(pointer: fine)').matches) return;
        event.preventDefault();
        if (!event.repeat && !closed && !submit.disabled) form.requestSubmit();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (closed || submit.disabled) return;
        if (!field.value.trim()) {
            status.textContent = 'Tulis pesan sebelum mengirim.';
            return;
        }

        const data = new FormData(form);
        submit.disabled = true;
        field.readOnly = true;
        status.textContent = 'Mengirim…';
        try {
            const response = await chatRequest(form.action, { method: 'POST', body: data });
            if ([401, 403, 404, 419].includes(response.status) || response.redirected) {
                closeChat();
                status.textContent = '';
                return;
            }
            if (response.status === 422) {
                status.textContent = 'Pesan wajib diisi dengan maksimal 1000 karakter.';
                return;
            }
            if (response.status !== 201) throw new Error('Could not send message');
            field.value = '';
            status.textContent = 'Pesan terkirim.';
            await refresh();
            scrollToEnd();
        } catch {
            status.textContent = 'Pengiriman belum terkonfirmasi. Cek riwayat sebelum mencoba lagi.';
        } finally {
            if (!closed) {
                submit.disabled = false;
                field.readOnly = false;
                if (document.activeElement === document.body || form.contains(document.activeElement)) {
                    field.focus({ preventScroll: true });
                }
            }
        }
    });

    async function markRead(readForm, manual = false) {
        const button = readForm.querySelector('button');
        if (closed || button.disabled) return;
        button.disabled = true;
        try {
            const response = await chatRequest(readForm.action, { method: 'POST', body: new FormData(readForm) });
            if ([401, 403, 404, 419].includes(response.status) || response.redirected) {
                closeChat();
                return;
            }
            if (response.status !== 204) throw new Error('Could not mark the message read');
            if (manual) {
                log.focus({ preventScroll: true });
                await refresh();
            } else if (!readForm.contains(document.activeElement)) {
                readForm.remove();
            }
        } catch {
            if (manual) status.textContent = 'Pesan belum ditandai dibaca. Coba lagi.';
        } finally {
            button.disabled = false;
        }
    }

    log.addEventListener('submit', event => {
        const readForm = event.target.closest('[data-chat-read]');
        if (!readForm) return;
        event.preventDefault();
        markRead(readForm, true);
    });
}

const bell = document.querySelector('[data-notification-bell]');
function updateNotificationBell(count) {
    const readAll = document.querySelector('[data-notification-read-all]');
    if (readAll) readAll.hidden = count === 0;
    const label = count > 0 ? 'Notifikasi, ' + count + ' belum dibaca' : 'Notifikasi';
    if (bell.getAttribute('aria-label') === label) return;
    bell.setAttribute('aria-label', label);
    bell.querySelector('[data-notification-indicator]').hidden = count === 0;
    document.querySelector('[data-notification-announcement]').textContent = count > 0 ? label : 'Semua notifikasi sudah dibaca';
}

const notificationPanel = document.querySelector('[data-notification-panel]');
if (notificationPanel) {
    const content = notificationPanel.querySelector('[data-notification-content]');
    const status = notificationPanel.querySelector('[data-notification-status]');
    let busy = false;

    async function refreshPreview() {
        const response = await chatRequest(notificationPanel.dataset.notificationPanel);
        if (!response.ok || response.redirected) throw new Error('Could not load notification preview');
        const preview = parseChat(await response.text()).querySelector('[data-notification-preview]');
        if (!preview) throw new Error('Missing notification preview');
        content.replaceChildren(preview);
        updateNotificationBell(Number(preview.dataset.notificationPreview));
    }

    notificationPanel.addEventListener('toggle', async () => {
        if (!notificationPanel.open || busy) return;
        busy = true;
        content.replaceChildren();
        status.textContent = 'Memuat notifikasi…';
        try {
            await refreshPreview();
            status.textContent = '';
        } catch {
            status.textContent = 'Notifikasi gagal dimuat. Tutup dan buka kembali untuk mencoba lagi.';
        } finally {
            busy = false;
        }
    });

    notificationPanel.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;
        busy = true;
        const button = event.submitter;
        if (button) button.disabled = true;
        status.textContent = '';
        try {
            const response = await chatRequest(event.target.action, { method: 'POST', body: new FormData(event.target) });
            if (response.status !== 204) throw new Error('Could not mark notification read');
            if (notificationPanel.open && (!button || document.activeElement === button || document.activeElement === document.body)) {
                notificationPanel.querySelector('h2').focus({ preventScroll: true });
            }
            await refreshPreview();
        } catch {
            status.textContent = 'Daftar gagal diperbarui. Buka ulang untuk melihat status terbaru.';
        } finally {
            if (button) button.disabled = false;
            busy = false;
        }
    });
}

const inbox = document.querySelector('[data-live-inbox]');
if (inbox) {
    const replace = (current, next) => {
        if (current.innerHTML !== next.innerHTML && !current.contains(document.activeElement)) {
            current.replaceChildren(...next.childNodes);
        }
    };
    const badge = (selector, count) => {
        const element = document.querySelector(selector);
        element.hidden = Number(count) === 0;
        element.textContent = count + ' baru';
        const link = element.closest('a');
        const label = link.hash === '#pesan' ? 'Pesan' : 'Notifikasi';
        link.setAttribute('aria-label', element.hidden ? label : label + ', ' + element.textContent);
    };
    const notifications = document.querySelector('[data-inbox-notifications]');
    pollChat('X-Chat-Inbox', page => {
        const nextInbox = page.querySelector('[data-live-inbox]');
        const nextNotifications = page.querySelector('[data-inbox-notifications]');
        if (!nextInbox || !nextNotifications) throw new Error('Missing activity inbox');

        replace(inbox, nextInbox);
        replace(notifications, nextNotifications);
        document.querySelector('[data-inbox-total]').textContent = nextInbox.dataset.inboxTotal;
        badge('[data-inbox-message-badge]', nextInbox.dataset.inboxUnread);
        badge('[data-inbox-notification-badge]', nextNotifications.dataset.inboxUnread);
        updateNotificationBell(Number(nextNotifications.dataset.inboxUnread));
    }, () => {
        inbox.textContent = 'Pesan tidak tersedia. Muat ulang halaman untuk masuk kembali.';
        notifications.replaceChildren();
        badge('[data-inbox-message-badge]', '0');
        badge('[data-inbox-notification-badge]', '0');
        updateNotificationBell(0);
    });
} else if (bell) {
    pollChat(null, data => updateNotificationBell(data.count), () => updateNotificationBell(0), undefined, {
        url: bell.dataset.notificationBell,
        interval: 10000,
        read: response => response.json(),
    });
}
