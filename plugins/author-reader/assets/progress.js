(() => {
    'use strict';
    const cfg = window.authorReader;
    const controls = document.querySelector('[data-reader-controls]');
    const prose = document.querySelector('.chapter-prose');
    if (!cfg || !controls || !prose) return;
    const checkbox = controls.querySelector('[data-reader-enabled]');
    const resume = controls.querySelector('[data-reader-resume]');
    const mark = controls.querySelector('[data-reader-mark]');
    const status = controls.querySelector('[data-reader-status]');
    const paras = [...prose.querySelectorAll('p')];
    const pref = 'author-reader-enabled-' + (cfg.account || 'guest');
    const key = 'author-reader-progress-' + cfg.chapter;
    const storage = {
        get(k) { try { return localStorage.getItem(k); } catch (_) { return null; } },
        set(k, v) { try { localStorage.setItem(k, v); return true; } catch (_) { return false; } },
        remove(k) { try { localStorage.removeItem(k); } catch (_) {} }
    };
    let enabled = storage.get(pref) === '1';
    let saved = null, dirty = false, pendingSeconds = 0, saving = false, queued = false;
    let lastActivity = 0, lastTick = performance.now();
    const headers = {'Content-Type':'application/json', 'X-WP-Nonce':cfg.nonce};
    function snapshot() {
        const marker = window.innerHeight * 0.35;
        const bounds = prose.getBoundingClientRect();
        const position = Math.round(10000 * Math.min(1, Math.max(0, (marker - bounds.top) / Math.max(bounds.height, 1))));
        let paragraph = 0;
        for (let i = 0; i < paras.length; i++) {
            if (paras[i].getBoundingClientRect().top > marker) break;
            paragraph = i + 1;
        }
        return {position, paragraph};
    }
    function syncUI() {
        checkbox.checked = enabled;
        mark.hidden = !enabled;
        resume.hidden = !saved || !saved.position;
    }
    function jump() {
        if (!saved) return;
        const rect = prose.getBoundingClientRect();
        const target = rect.top + window.scrollY + rect.height * (saved.position / 10000) - window.innerHeight * 0.35;
        window.scrollTo({top: Math.max(0, target), behavior: 'auto'});
    }
    async function save(manual = false, unload = false) {
        if (!enabled || (!dirty && !pendingSeconds && !manual)) return;
        if (saving) { if (manual) queued = true; return; }
        const seconds = Math.min(30, Math.floor(pendingSeconds));
        const payload = {...snapshot(), active_seconds: seconds, mark_read: manual};
        dirty = false;
        pendingSeconds -= seconds;
        if (!cfg.account) {
            const next = {...payload, read_at: manual ? new Date().toISOString() : (saved && saved.read_at) || null};
            if (storage.set(key, JSON.stringify(next))) {
                saved = next;
                status.textContent = manual ? cfg.labels.read : cfg.labels.local;
                syncUI();
            } else status.textContent = cfg.labels.failed;
            return;
        }
        saving = true;
        try {
            const response = await fetch(cfg.endpoint, {method:'POST', credentials:'same-origin', headers,
                body: JSON.stringify(payload), keepalive: unload, cache:'no-store'});
            if (!response.ok) throw Error('save');
            const data = await response.json();
            saved = data.progress;
            if (enabled) {
                status.textContent = manual ? cfg.labels.read : cfg.labels.saved;
                syncUI();
            }
        } catch (_) {
            dirty = true;
            if (enabled) status.textContent = cfg.labels.failed;
        } finally {
            saving = false;
            if (queued && enabled) { queued = false; void save(true); }
        }
    }
    function activity() {
        lastActivity = performance.now();
    }
    window.addEventListener('scroll', () => {
        if (!enabled || document.hidden) return;
        const rect = prose.getBoundingClientRect();
        if (rect.bottom > 0 && rect.top < window.innerHeight) {
            activity(); dirty = true;
        }
    }, {passive:true});
    for (const type of ['pointerdown','keydown','touchstart']) {
        window.addEventListener(type, activity, {passive:true});
    }
    const tick = () => {
        const now = performance.now();
        const rect = prose.getBoundingClientRect();
        if (enabled && !document.hidden && now - lastActivity < 90000 && lastActivity &&
            rect.bottom > 0 && rect.top < window.innerHeight) {
            pendingSeconds += Math.min(2, (now - lastTick) / 1000);
        }
        lastTick = now;
    };
    setInterval(tick, 1000);
    setInterval(() => { void save(); }, 15000);
    document.addEventListener('visibilitychange', () => {
        lastTick = performance.now();
        if (document.hidden) { void save(false, true); lastActivity = 0; }
    });
    window.addEventListener('pagehide', () => { void save(false, true); });
    checkbox.addEventListener('change', () => {
        enabled = checkbox.checked;
        if (enabled) {
            storage.set(pref, '1'); activity();
        } else {
            storage.remove(pref);
            if (!cfg.account) { storage.remove(key); saved = null; }
            dirty = false; pendingSeconds = 0;
            status.textContent = cfg.labels.disabled;
        }
        syncUI();
    });
    resume.addEventListener('click', jump);
    mark.addEventListener('click', () => { if (enabled) void save(true); });
    async function start() {
        if (cfg.account) {
            try {
                const response = await fetch(cfg.endpoint, {credentials:'same-origin', headers, cache:'no-store'});
                if (!response.ok) throw Error('load');
                saved = (await response.json()).progress;
            } catch (_) { status.textContent = cfg.labels.failed; }
        } else {
            try { saved = JSON.parse(storage.get(key) || 'null'); } catch (_) {}
        }
        syncUI();
        controls.hidden = false;
        if (saved && new URLSearchParams(location.search).get('resume') === '1') jump();
    }
    void start();
})();
