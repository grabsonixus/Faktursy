(() => {
    const bellBtn = document.getElementById('notif-bell-btn');
    const dropdown = document.getElementById('notif-dropdown');
    const badge = document.getElementById('notif-badge');

    if (bellBtn && dropdown) {
        bellBtn.addEventListener('click', async (event) => {
            event.stopPropagation();
            const isHidden = dropdown.classList.contains('hidden');
            dropdown.classList.toggle('hidden');

            if (isHidden) {
                dropdown.innerHTML = '<div class="p-4 text-xs text-slate-500">Ładowanie powiadomień...</div>';
                try {
                    const res = await fetch('/notifications/dropdown', { credentials: 'same-origin' });
                    if (res.ok) {
                        dropdown.innerHTML = await res.text();
                    }
                } catch {
                    dropdown.innerHTML = '<div class="p-4 text-xs text-red-600">Nie udało się pobrać powiadomień.</div>';
                }
            }
        });

        document.addEventListener('click', (event) => {
            if (!dropdown.contains(event.target) && !bellBtn.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        });
    }

    // Okresowe sprawdzanie nowych powiadomień (dzwonek + opcjonalne powiadomienia przeglądarkowe)
    const LAST_NOTIF_KEY = 'faktursy_last_browser_notif_id';
    const pollUnread = async () => {
        try {
            const res = await fetch('/api/notifications/unread', { credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();

            if (badge) {
                if (data.unread_count > 0) {
                    badge.textContent = String(data.unread_count > 99 ? '99+' : data.unread_count);
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }

            if (
                data.inapp_enabled &&
                data.latest_unread &&
                'Notification' in window &&
                Notification.permission === 'granted'
            ) {
                const lastShownId = Number(localStorage.getItem(LAST_NOTIF_KEY) || '0');
                if (data.latest_unread.id > lastShownId) {
                    localStorage.setItem(LAST_NOTIF_KEY, String(data.latest_unread.id));
                    const n = new Notification(data.latest_unread.title, {
                        body: data.latest_unread.message,
                    });
                    n.onclick = () => {
                        window.focus();
                        window.location.href = '/notifications/' + data.latest_unread.id + '/open';
                    };
                }
            }
        } catch {
            // ignoruj tymczasowy błąd sieci
        }
    };

    if (bellBtn) {
        setInterval(pollUnread, 60000);
    }

    // Panel boczny podglądu PDF
    const pdfDrawer = document.getElementById('pdf-drawer');
    const pdfFrame = document.getElementById('pdf-drawer-frame');
    const pdfTitle = document.getElementById('pdf-drawer-title');
    const pdfDownload = document.getElementById('pdf-drawer-download');
    const pdfCloseBtns = document.querySelectorAll('[data-close-pdf-drawer]');

    window.openPdfDrawer = (url, title) => {
        if (!pdfDrawer || !pdfFrame) {
            window.open(url, '_blank', 'noopener');
            return;
        }
        pdfFrame.src = url;
        if (pdfTitle) pdfTitle.textContent = title || 'Podgląd faktury PDF';
        if (pdfDownload) pdfDownload.href = url + (url.includes('?') ? '&' : '?') + 'download=1';
        pdfDrawer.classList.remove('hidden');
    };

    pdfCloseBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (pdfDrawer) pdfDrawer.classList.add('hidden');
            if (pdfFrame) pdfFrame.src = 'about:blank';
        });
    });

    // Przycisk zgody na powiadomienia przeglądarkowe (w Ustawieniach)
    const browserNotifBtn = document.getElementById('enable-browser-notifications');
    const browserNotifStatus = document.getElementById('browser-notifications-status');
    const updateBrowserNotifLabel = () => {
        if (!browserNotifStatus) return;
        if (!('Notification' in window)) {
            browserNotifStatus.textContent = 'Ta przeglądarka nie obsługuje powiadomień systemowych.';
            return;
        }
        if (Notification.permission === 'granted') {
            browserNotifStatus.textContent = 'Włączone w tej przeglądarce.';
        } else if (Notification.permission === 'denied') {
            browserNotifStatus.textContent = 'Zablokowane w ustawieniach przeglądarki.';
        } else {
            browserNotifStatus.textContent = 'Nie udzielono jeszcze zgody.';
        }
    };

    updateBrowserNotifLabel();
    if (browserNotifBtn && 'Notification' in window) {
        browserNotifBtn.addEventListener('click', async () => {
            await Notification.requestPermission();
            updateBrowserNotifLabel();
        });
    }
})();
