(() => {
    const prose = document.querySelector('.chapter-prose');
    const original = document.querySelector('#chapter-discussion');
    if (!prose || !original) return;

    const { chapterUrl, linkLabel, countLabel } = original.dataset;
    const toggle = document.querySelector('.chapter-discussion-toggle');
    const touch = matchMedia('(hover: none), (pointer: coarse)');
    const paragraphs = new Map();
    const links = new Map();
    const guestKey = 'author-theme-chapter-guest';

    function setupGuest(section) {
        const form = section.querySelector('#commentform');
        const start = section.querySelector('[data-guest-start]');
        const reset = section.querySelector('[data-guest-reset]');
        const note = section.querySelector('[data-guest-note]');
        const author = form?.elements.namedItem('author');
        const email = form?.elements.namedItem('email');
        if (!start || !reset || !note || !author || !email) return;
        function show(guest) {
            form.hidden = false;
            start.hidden = true;
            note.hidden = Boolean(guest);
            reset.hidden = !guest;
            [author, email].forEach(field => {
                if (guest) field.value = guest[field.name];
                const wrapper = field.closest('p');
                if (wrapper) wrapper.hidden = Boolean(guest);
            });
        }
        let guest;
        try { guest = JSON.parse(sessionStorage.getItem(guestKey)); } catch {}
        if (guest?.author && guest?.email) show(guest);
        else { form.hidden = true; start.hidden = false; }
        start.addEventListener('click', () => { show(null); author.focus(); });
        reset.addEventListener('click', () => {
            try { sessionStorage.removeItem(guestKey); } catch {}
            show(null);
            author.focus();
        });
        form.addEventListener('submit', () => {
            if (!author.value.trim() || !email.value.trim()) return;
            try {
                sessionStorage.setItem(guestKey, JSON.stringify({ author: author.value, email: email.value }));
            } catch {}
        });
    }

    function setControls(show) {
        prose.classList.toggle('show-comment-controls', show);
        if (toggle) toggle.setAttribute('aria-pressed', String(show));
    }
    setControls(touch.matches);
    if (toggle) {
        toggle.hidden = false;
        toggle.addEventListener('click', () => setControls(!prose.classList.contains('show-comment-controls')));
    }

    // Keep the native links as a fallback if the overlay cannot open.
    prose.querySelectorAll('[data-chapter-paragraph]').forEach(paragraph => {
        if (!paragraph.textContent.trim()) return;
        const number = paragraph.dataset.chapterParagraph;
        const link = document.createElement('a');
        const url = new URL(chapterUrl);
        url.searchParams.set('paragraph', number);
        url.hash = 'chapter-discussion';
        link.href = url;
        link.className = 'chapter-paragraph-discussion';
        paragraphs.set(number, paragraph);
        links.set(number, link);
        paragraph.append(link);
        setCount(number, paragraph.dataset.chapterCommentCount || '');
    });
    function setCount(number, count) {
        const link = links.get(number);
        if (!link) return;
        link.textContent = count || '';
        link.classList.toggle('has-comments', Boolean(count));
        link.setAttribute('aria-label', count
            ? countLabel.replace('%1$s', number).replace('%2$s', count)
            : linkLabel.replace('%s', number));
    }

    setupGuest(original);
    if (!('HTMLDialogElement' in window) || typeof HTMLDialogElement.prototype.showModal !== 'function') {
        const selected = original.dataset.paragraph;
        if (paragraphs.has(selected)) {
            paragraphs.get(selected).after(original);
            links.get(selected).setAttribute('aria-current', 'true');
        }
        return;
    }

    const dialog = document.createElement('dialog');
    dialog.className = 'chapter-discussion-drawer';
    dialog.setAttribute('aria-labelledby', 'chapter-drawer-heading');
    dialog.innerHTML = '<header class="chapter-drawer-header"><button type="button" class="chapter-drawer-close"></button><h2 id="chapter-drawer-heading"></h2></header><div class="chapter-drawer-body"><blockquote class="chapter-drawer-quote"></blockquote><p class="chapter-drawer-status" role="status" aria-live="polite"></p><div class="chapter-drawer-thread"></div></div>';
    document.body.append(dialog);
    const closeButton = dialog.querySelector('.chapter-drawer-close');
    const heading = dialog.querySelector('#chapter-drawer-heading');
    const quote = dialog.querySelector('.chapter-drawer-quote');
    const status = dialog.querySelector('.chapter-drawer-status');
    const thread = dialog.querySelector('.chapter-drawer-thread');
    const drawerBody = dialog.querySelector('.chapter-drawer-body');
    closeButton.textContent = original.dataset.closeLabel || 'Back';
    heading.textContent = original.dataset.drawerLabel || 'Paragraph discussion';
    const strings = {
        loading: original.dataset.loadingLabel || 'Loading comments…',
        error: original.dataset.errorLabel || 'Could not load the discussion. Please try again.',
        sending: original.dataset.sendingLabel || 'Posting comment…',
        submitError: original.dataset.submitErrorLabel || 'Could not post the comment. Please try again.',
        openPage: original.dataset.openPageLabel || 'Open discussion as a page',
        reply: original.dataset.replyLabel || 'Replying to comment',
        cancel: original.dataset.cancelLabel || 'Cancel reply'
    };
    const anchor = document.createComment('chapter-discussion-position');
    original.before(anchor);
    let active = null;
    let requestId = 0;
    let savedScroll = 0;
    let savedScrollRestoration = 'auto';
    let previousFocus = null;
    let fetchController = null;
    let sent = false;

    function getNumber() {
        const value = new URL(location.href).searchParams.get('paragraph');
        return paragraphs.has(value) ? value : null;
    }
    function urlFor(number) {
        return links.get(number).href;
    }
    function lock() {
        savedScroll = window.scrollY;
        if ('scrollRestoration' in history) {
            savedScrollRestoration = history.scrollRestoration;
            history.scrollRestoration = 'manual';
        }
        document.body.style.setProperty('--chapter-scroll-offset', '-' + savedScroll + 'px');
        document.documentElement.classList.add('chapter-drawer-open');
    }
    function unlock() {
        document.documentElement.classList.remove('chapter-drawer-open');
        document.body.style.removeProperty('--chapter-scroll-offset');
        window.scrollTo(0, savedScroll);
        if ('scrollRestoration' in history) history.scrollRestoration = savedScrollRestoration;
    }
    function showError(number) {
        status.textContent = strings.error;
        const fallback = document.createElement('a');
        fallback.href = urlFor(number);
        fallback.textContent = strings.openPage;
        // A fresh page with discussion_page=1 bypasses the overlay.
        const url = new URL(urlFor(number));
        url.searchParams.set('discussion_page', '1');
        fallback.href = url;
        status.append(' ', fallback);
    }
    function setSelected(number) {
        if (active) {
            paragraphs.get(active)?.classList.remove('chapter-paragraph-selected');
            links.get(active)?.removeAttribute('aria-current');
        }
        active = number;
        if (number) {
            paragraphs.get(number).classList.add('chapter-paragraph-selected');
            links.get(number).setAttribute('aria-current', 'true');
        }
    }
    function mountSection(section) {
        const imported = document.importNode(section, true);
        thread.replaceChildren(imported);
        status.textContent = '';
        setupGuest(imported);
        return imported;
    }
    function parsePage(html, number) {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const section = doc.querySelector('#chapter-discussion');
        if (!section || section.dataset.paragraph !== number) throw new Error('Unexpected discussion response');
        const p = doc.querySelector('[data-chapter-paragraph="' + number + '"]');
        return { section, count: p?.dataset.chapterCommentCount || '' };
    }
    async function open(number, push = true) {
        if (!paragraphs.has(number)) return;
        if (active === number && dialog.open) return;
        const id = ++requestId;
        fetchController?.abort();
        fetchController = new AbortController();
        sent = false;
        if (!dialog.open) {
            previousFocus = document.activeElement;
            original.remove();
            lock();
            dialog.showModal();
        }
        setSelected(number);
        const copy = paragraphs.get(number).cloneNode(true);
        copy.querySelector('.chapter-paragraph-discussion')?.remove();
        quote.textContent = copy.textContent.trim();
        thread.replaceChildren();
        status.textContent = strings.loading;
        drawerBody.scrollTop = 0;
        closeButton.focus();
        if (push) history.pushState({ authorChapterDrawer: true }, '', urlFor(number));
        try {
            const response = await fetch(urlFor(number), { credentials: 'same-origin', cache: 'no-store', signal: fetchController.signal });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const result = parsePage(await response.text(), number);
            if (id !== requestId) return;
            setCount(number, result.count);
            mountSection(result.section);
        } catch (error) {
            if (error.name !== 'AbortError' && id === requestId) showError(number);
        }
    }
    function dismiss() {
        if (!dialog.open) return;
        ++requestId;
        fetchController?.abort();
        sent = false;
        dialog.close();
        thread.replaceChildren();
        setSelected(null);
        anchor.after(original);
        unlock();
        if (previousFocus instanceof HTMLElement) previousFocus.focus({ preventScroll: true });
    }
    function close() {
        if (history.state?.authorChapterDrawer) history.back();
        else {
            history.replaceState(history.state, '', chapterUrl);
            dismiss();
        }
    }
    closeButton.addEventListener('click', close);
    dialog.addEventListener('cancel', event => { event.preventDefault(); close(); });
    dialog.addEventListener('click', event => { if (event.target === dialog) close(); });
    window.addEventListener('popstate', () => {
        const number = getNumber();
        if (number) open(number, false);
        else dismiss();
    });

    prose.addEventListener('click', event => {
        const target = event.target;
        if (!(target instanceof Element) || event.defaultPrevented) return;
        const link = target.closest('.chapter-paragraph-discussion');
        if (link) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
            event.preventDefault();
            open(link.closest('[data-chapter-paragraph]').dataset.chapterParagraph);
            return;
        }
        const selection = window.getSelection();
        const tapped = event.pointerType === 'touch' || (!event.pointerType && (touch.matches || navigator.maxTouchPoints > 0));
        if (!tapped || target.closest('a,button,input,textarea,label') || (selection && !selection.isCollapsed)) return;
        const paragraph = target.closest('[data-chapter-paragraph]');
        if (paragraph) open(paragraph.dataset.chapterParagraph);
    });

    // Use WordPress' native comment submission and moderation, but render its response in place.
    thread.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.id !== 'commentform' || !active) return;
        event.preventDefault();
        if (sent) return;
        sent = true;
        const number = active;
        const id = requestId;
        const submit = form.querySelector('[type="submit"]');
        if (submit) submit.disabled = true;
        status.textContent = strings.sending;
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const result = parsePage(await response.text(), number);
            if (id !== requestId) return;
            setCount(number, result.count);
            mountSection(result.section);
            // Refresh the normal chapter discussion on the next visit; this drawer preserves scroll.
        } catch {
            if (id === requestId) status.textContent = strings.submitError;
        } finally {
            if (id === requestId) { sent = false; if (submit) submit.disabled = false; }
        }
    });
    // Core reply links can point at elements outside the drawer; keep reply targets local.
    thread.addEventListener('click', event => {
        const target = event.target instanceof Element ? event.target : null;
        const reply = target?.closest('.comment-reply-link[data-commentid]');
        const cancel = target?.closest('#cancel-comment-reply-link');
        if (!reply && !cancel) return;
        const form = thread.querySelector('#commentform');
        const parent = form?.elements.namedItem('comment_parent');
        if (!parent) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        parent.value = reply ? reply.dataset.commentid : '0';
        const cancelLink = thread.querySelector('#cancel-comment-reply-link');
        if (cancelLink) cancelLink.style.display = reply ? 'inline' : 'none';
        status.textContent = reply ? strings.reply : '';
        if (reply) {
            thread.querySelector('[data-guest-start]:not([hidden])')?.click();
            form.querySelector('textarea')?.focus();
        }
    }, true);

    const initial = getNumber();
    const fallbackPage = new URL(location.href).searchParams.has('discussion_page');
    if (initial && !fallbackPage) {
        paragraphs.get(initial).scrollIntoView({ block: 'center' });
        open(initial, false);
    }
    if (initial && fallbackPage) {
        paragraphs.get(initial)?.after(original);
        links.get(initial)?.setAttribute('aria-current', 'true');
    }
})();
