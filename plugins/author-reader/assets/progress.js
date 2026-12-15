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
    const depth = controls.querySelector('[data-reader-depth]');
    const percent = controls.querySelector('[data-reader-percent]');
    const floating = controls.querySelector('[data-reader-floating]');
    const floatingPercent = controls.querySelector('[data-reader-floating-percent]');
    const floatingFill = controls.querySelector('[data-reader-floating-fill]');
    if (!checkbox || !resume || !mark || !status || !depth || !percent) return;
    const paragraphs = [...prose.querySelectorAll('p')].filter(p => !p.closest('.chapter-comments'));
    const pref = 'author-reader-enabled-' + (cfg.account || 'guest');
    const key = 'author-reader-progress-' + cfg.chapter;
    const storage = {
        get(k) { try { return localStorage.getItem(k); } catch (_) { return null; } },
        set(k, v) { try { localStorage.setItem(k, v); return true; } catch (_) { return false; } },
        remove(k) { try { localStorage.removeItem(k); } catch (_) {} }
    };
    let enabled = storage.get(pref) === '1', ready = !cfg.account;
    let saved = null, sample = null, dirty = false, pending = 0, saving = false, queued = false;
    let lastActivity = 0, lastTick = performance.now(), frame = 0, saveTimer = 0, bootstrapping = true;
    const headers = {'Content-Type':'application/json', 'X-WP-Nonce':cfg.nonce};
    const clamp = v => Math.min(1, Math.max(0, v));
    const inDrawer = () => document.documentElement.classList.contains('chapter-drawer-open');
    function snapshot() {
        const bounds = prose.getBoundingClientRect();
        const h = Math.max(1, bounds.height);
        const marker = window.innerHeight * 0.35;
        const position = Math.round(10000 * clamp((marker - bounds.top) / h));
        let paragraph = 0;
        for (let i = 0; i < paragraphs.length; i++) {
            if (paragraphs[i].getBoundingClientRect().top > marker) break;
            paragraph = i + 1;
        }
        const visibleDepth = Math.round(100 * clamp((window.innerHeight - bounds.top) / h));
        const visible = bounds.bottom > 0 && bounds.top < window.innerHeight;
        return {position, paragraph, visibleDepth, visible};
    }
    function render(track = false) {
        if (inDrawer()) return;
        const current = snapshot();
        const displayed = current.visibleDepth + '%';
        depth.value = current.visibleDepth;
        percent.textContent = displayed;
        if (floating && floatingPercent && floatingFill) {
            floating.hidden = !current.visible || controls.getBoundingClientRect().bottom >= 0;
            floatingPercent.textContent = displayed;
            floatingFill.style.width = displayed;
        }
        if (track && ready && enabled && !bootstrapping) {
            // Preserve the last prose position even when scrolling past the end into comments.
            if (current.visible || (sample && current.visibleDepth === 100)) {
                sample = current;
                dirty = true;
                lastActivity = performance.now();
            }
        }
    }
    function syncUI() {
        checkbox.checked = enabled;
        checkbox.disabled = !ready;
        mark.disabled = !ready || !enabled || saving;
        resume.hidden = !saved || !saved.position;
        resume.disabled = !ready;
    }
    function jump() {
        if (!saved) return;
        const rect = prose.getBoundingClientRect();
        const target = rect.top + window.scrollY + rect.height * clamp(saved.position / 10000) - window.innerHeight * .35;
        window.scrollTo({top: Math.max(0, target), behavior: 'instant'});
        render();
    }
    async function readResponse(response) {
        if (!response.ok) {
            const err = new Error('request failed');
            err.status = response.status;
            throw err;
        }
        return response.json();
    }
    function showError(error) {
        status.textContent = error && [401,403].includes(error.status) ? cfg.labels.session : cfg.labels.failed;
    }
    async function save(manual = false, unload = false) {
        if (!ready || !enabled || (!dirty && pending < 1 && !manual)) return;
        if (saving) { if (manual) queued = true; return; }
        const current = manual ? snapshot() : sample;
        if (!current) return;
        const seconds = Math.min(30, Math.floor(pending));
        const payload = {position: current.position, paragraph: current.paragraph, active_seconds: seconds, mark_read: manual};
        dirty = false;
        pending -= seconds;
        if (!cfg.account) {
            const next = {...payload, active_seconds: (saved?.active_seconds || 0) + seconds, read_at: manual ? new Date().toISOString() : saved?.read_at || null};
            if (storage.set(key, JSON.stringify(next))) {
                saved = next;
                status.textContent = manual ? cfg.labels.read : cfg.labels.local;
                syncUI();
            } else {
                dirty = true;
                status.textContent = cfg.labels.storage;
            }
            return;
        }
        saving = true;
        status.textContent = cfg.labels.saving;
        syncUI();
        try {
            const response = await fetch(cfg.endpoint, {method:'POST', credentials:'same-origin', headers,
                body: JSON.stringify(payload), keepalive: unload, cache:'no-store'});
            saved = (await readResponse(response)).progress;
            if (enabled) status.textContent = manual ? cfg.labels.read : cfg.labels.saved;
        } catch (error) {
            dirty = true;
            if (enabled) showError(error);
        } finally {
            saving = false;
            syncUI();
            if (queued && enabled) { queued = false; void save(true); }
        }
    }
    function onScroll() {
        if (document.hidden || inDrawer()) return;
        if (!frame) frame = requestAnimationFrame(() => { frame = 0; render(true); });
        if (enabled && ready) {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => { void save(); }, 900);
        }
    }
    window.addEventListener('scroll', onScroll, {passive:true});
    window.addEventListener('resize', () => render(), {passive:true});
    for (const type of ['pointerdown','keydown','touchstart']) {
        window.addEventListener(type, () => { lastActivity = performance.now(); }, {passive:true});
    }
    setInterval(() => {
        const now = performance.now();
        const rect = prose.getBoundingClientRect();
        if (ready && enabled && !document.hidden && !inDrawer() && lastActivity && now - lastActivity < 90000 &&
            rect.bottom > 0 && rect.top < window.innerHeight) {
            if (!sample) sample = snapshot();
            pending += Math.min(2, (now - lastTick) / 1000);
        }
        lastTick = now;
    }, 1000);
    setInterval(() => { void save(); }, 15000);
    document.addEventListener('visibilitychange', () => {
        lastTick = performance.now();
        if (document.hidden) { void save(false, true); lastActivity = 0; }
        else render();
    });
    window.addEventListener('pagehide', () => { void save(false, true); });
    checkbox.addEventListener('change', () => {
        enabled = checkbox.checked;
        if (enabled) {
            if (!storage.set(pref, '1') && !cfg.account) {
                enabled = false;
                status.textContent = cfg.labels.storage;
            } else {
                status.textContent = cfg.labels.enabled;
                lastActivity = performance.now();
                const current = snapshot();
                if (current.visible && !saved) { sample = current; dirty = true; void save(); }
            }
        } else {
            storage.remove(pref);
            if (!cfg.account) { storage.remove(key); saved = null; }
            dirty = false; pending = 0; sample = null;
            clearTimeout(saveTimer);
            status.textContent = cfg.labels.disabled;
        }
        syncUI();
    });
    resume.addEventListener('click', jump);
    mark.addEventListener('click', () => { if (enabled) void save(true); });
    async function start() {
        controls.hidden = false;
        render();
        syncUI();
        if (cfg.account) {
            status.textContent = cfg.labels.loading;
            try {
                const response = await fetch(cfg.endpoint, {credentials:'same-origin', headers, cache:'no-store'});
                saved = (await readResponse(response)).progress;
                ready = true;
            } catch (error) {
                showError(error);
            }
        } else {
            try { saved = JSON.parse(storage.get(key) || 'null'); } catch (_) {}
        }
        if (ready) status.textContent = enabled ? cfg.labels.enabled : cfg.labels.disabled;
        syncUI();
        if (saved && new URLSearchParams(location.search).get('resume') === '1') jump();
        bootstrapping = false;
        render();
    }
    void start();
})();
