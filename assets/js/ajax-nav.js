// Dolphin CRM - "No page refreshes" navigation (Project 2 requirement).
//
// Every same-site page link and every POST form is sent with fetch() and the
// result is swapped into the current page, so the browser never does a full
// reload while moving around the app. The address bar and Back/Forward
// buttons still work (History API).
//
// Rules for the other modules:
//  - A script that has already run on this tab is NOT run again after a swap
//    (so document-level listeners are never registered twice), unless its tag
//    has the attribute  data-ajax-rerun  (used by dashboard.js, which needs to
//    set itself up again on every visit).
//  - After each swap a "DOMContentLoaded" event is dispatched so modules that
//    start themselves on page load (add_note.js) start as usual.
//  - A link or form can opt out with  data-no-ajax.
//  - Handlers that call preventDefault() first (add_contact.js, add_note.js,
//    contact_details.js) are left alone: this file listens on window, after
//    the document-level listeners have run.
(function () {
    if (window.__dolphinAjaxNav) return;
    window.__dolphinAjaxNav = true;

    var ranScripts = null;   // absolute URLs of scripts already executed in this tab
    var navToken = 0;        // lets a newer navigation cancel an older one

    function seed() {
        if (ranScripts) return;
        ranScripts = new Set();
        document.querySelectorAll('script[src]').forEach(function (s) { ranScripts.add(s.src); });
    }

    function isPageLink(url) {
        return url.origin === location.origin &&
            /\.php$/.test(url.pathname) &&
            !/\/api\//.test(url.pathname) &&
            !/\/logout\.php$/.test(url.pathname);
    }

    function waitForLink(link) {
        return new Promise(function (resolve) {
            var done = false;
            function finish() { if (!done) { done = true; resolve(); } }
            link.addEventListener('load', finish);
            link.addEventListener('error', finish);
            setTimeout(finish, 4000); // never block navigation on a slow stylesheet
        });
    }

    function loadScript(src) {
        return new Promise(function (resolve) {
            var s = document.createElement('script');
            s.async = false;
            s.onload = s.onerror = function () { resolve(); };
            s.src = src;
            document.body.appendChild(s);
        });
    }

    function runInline(code) {
        var s = document.createElement('script');
        s.text = code;
        document.body.appendChild(s);
    }

    async function render(doc, finalUrl) {
        // 1. Stylesheets: add the new page's, wait for them, drop the old page's afterwards.
        var oldLinks = Array.prototype.slice.call(document.head.querySelectorAll('link[rel~="stylesheet"]'));
        var have = new Set(oldLinks.map(function (l) { return l.href; }));
        var want = new Set();
        var waits = [];
        doc.head.querySelectorAll('link[rel~="stylesheet"]').forEach(function (l) {
            var href = new URL(l.getAttribute('href'), finalUrl).href;
            want.add(href);
            if (!have.has(href)) {
                var link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = href;
                waits.push(waitForLink(link));
                document.head.appendChild(link);
            }
        });
        await Promise.all(waits);

        // 2. Title, inline <style> blocks, <body> attributes and content.
        document.title = doc.title;
        document.head.querySelectorAll('style').forEach(function (s) { s.remove(); });
        doc.head.querySelectorAll('style').forEach(function (s) {
            document.head.appendChild(document.importNode(s, true));
        });

        var nb = doc.body;
        var scripts = [];
        nb.querySelectorAll('script').forEach(function (s) {
            scripts.push({
                src: s.getAttribute('src') ? new URL(s.getAttribute('src'), finalUrl).href : null,
                text: s.textContent,
                rerun: s.hasAttribute('data-ajax-rerun')
            });
            s.remove();
        });
        document.body.className = nb.className;
        var frag = document.createDocumentFragment();
        Array.prototype.slice.call(nb.childNodes).forEach(function (node) {
            frag.appendChild(document.importNode(node, true));
        });
        document.body.replaceChildren(frag);

        oldLinks.forEach(function (l) { if (!want.has(l.href)) l.remove(); });

        // 3. Scripts, in order. Already-run scripts are skipped (see header).
        for (var i = 0; i < scripts.length; i++) {
            var d = scripts[i];
            if (d.src) {
                if (ranScripts.has(d.src) && !d.rerun) continue;
                ranScripts.add(d.src);
                await loadScript(d.src);
            } else if (d.text.trim()) {
                runInline(d.text);
            }
        }

        // 4. Start modules that normally start on page load, then show the top of the page.
        document.dispatchEvent(new Event('DOMContentLoaded', { bubbles: true }));
        window.scrollTo(0, 0);
    }

    async function go(href, opt) {
        seed();
        var token = ++navToken;
        document.documentElement.setAttribute('aria-busy', 'true');
        try {
            var res = await fetch(href, {
                method: opt.method || 'GET',
                body: opt.body,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!/text\/html/i.test(res.headers.get('content-type') || '')) throw new Error('Not a page');
            var html = await res.text();
            if (token !== navToken) return;

            var doc = new DOMParser().parseFromString(html, 'text/html');
            if (opt.push !== false && res.url !== location.href) {
                history.pushState({ ajax: true }, '', res.url); // before render, so relative URLs resolve correctly
            }
            await render(doc, res.url);
        } catch (err) {
            // Could not do it the AJAX way: fall back to a normal browser request.
            if (opt.form) {
                HTMLFormElement.prototype.submit.call(opt.form);
            } else if (token === navToken) {
                location.assign(href);
            }
        } finally {
            if (token === navToken) document.documentElement.removeAttribute('aria-busy');
        }
    }

    // Links
    window.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a) return;
        if ((a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-no-ajax')) return;
        var url = new URL(a.href, location.href);
        if (!isPageLink(url)) return;
        if (url.hash && url.pathname === location.pathname && url.search === location.search) return;
        e.preventDefault();
        go(url.href, { push: true });
    });

    // POST forms (login, logout, new user, ...)
    window.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-ajax')) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
        var url = new URL(form.action, location.href);
        if (url.origin !== location.origin) return;
        e.preventDefault();

        var data = new FormData(form, e.submitter || undefined);
        var buttons = form.querySelectorAll('button, input[type="submit"]');
        buttons.forEach(function (b) { b.disabled = true; });
        go(url.href, { method: 'POST', body: data, push: true, form: form }).then(function () {
            if (form.isConnected) buttons.forEach(function (b) { b.disabled = false; });
        });
    });

    // Back / Forward buttons
    window.addEventListener('popstate', function () {
        go(location.href, { push: false });
    });
})();
