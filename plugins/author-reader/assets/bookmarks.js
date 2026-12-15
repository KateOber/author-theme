(() => {
    'use strict';
    const cfg = window.arBookmarks;
    if (!cfg) return;
    document.querySelectorAll('[data-ar-bookmark]').forEach(button => {
        const row = button.closest('[data-bookmark-row]');
        const panel = button.closest('[data-bookmark-panel], [data-reader-controls]');
        const status = panel?.querySelector('[data-bookmark-status]');
        if (!status) return;
        button.hidden = false;
        button.addEventListener('click', async () => {
            if (button.hasAttribute('aria-busy')) return;
            const saved = !row && button.getAttribute('aria-pressed') !== 'true';
            button.setAttribute('aria-busy', 'true');
            status.textContent = '';
            try {
                const response = await fetch(button.dataset.arBookmark, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'X-WP-Nonce': cfg.nonce, 'Content-Type': 'application/json' },
                    body: JSON.stringify({ saved })
                });
                if (!response.ok || (await response.json()).saved !== saved) throw new Error();
                if (row) {
                    const target = row.nextElementSibling || row.previousElementSibling;
                    const focused = document.activeElement === button;
                    row.remove();
                    if (!panel.querySelector('[data-bookmark-row]')) {
                        panel.querySelector('[data-bookmark-empty]').hidden = false;
                    }
                    if (focused) (target?.querySelector('a') || panel.querySelector('h2')).focus();
                } else {
                    button.setAttribute('aria-pressed', String(saved));
                }
                status.textContent = saved ? cfg.saved : cfg.removed;
            } catch {
                status.textContent = cfg.failed;
            } finally {
                button.removeAttribute('aria-busy');
            }
        });
    });
})();
