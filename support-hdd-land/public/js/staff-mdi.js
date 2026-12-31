(function () {
    'use strict';

    var MAX_TABS = 12;
    var STORE_PREFIX = 'staff_mdi_tabs_v1:';
    var LEGACY_STORE_KEY = 'staff_mdi_tabs_v1';

    function inFrame() {
        try { return window !== window.top; } catch (e) { return true; }
    }

    function isDesktop() {
        return document.documentElement.getAttribute('data-ui-mode') === 'desktop';
    }

    function userId() {
        return document.documentElement.getAttribute('data-user-id') || '';
    }

    function storeKey() {
        return STORE_PREFIX + (userId() || 'anon');
    }

    function sameOrigin(url) {
        try {
            return new URL(url, location.href).origin === location.origin;
        } catch (e) {
            return false;
        }
    }

    function normalizeUrl(url) {
        var u = new URL(url, location.href);
        u.hash = '';
        return u.pathname + u.search;
    }

    function optionTitle(el, fallback) {
        if (!el) return fallback || 'پنجره';
        var label = el.querySelector('.win-popup-label, .sc-dock-lbl, strong');
        var text = (label && label.textContent) || el.getAttribute('title') || el.textContent || '';
        text = String(text).replace(/\s+/g, ' ').trim();
        return text || fallback || 'پنجره';
    }

    function isIgnorableLink(a, ev) {
        if (!a || !a.getAttribute('href')) return true;
        if (ev && (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey)) return true;
        if (a.target && a.target !== '' && a.target !== '_self') return true;
        if (a.hasAttribute('download')) return true;
        var href = a.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) return true;
        if (!sameOrigin(a.href)) return true;
        if (a.closest('form')) return true;
        return false;
    }

    function isOptionLink(a) {
        if (!a) return false;
        return !!(
            a.closest('.win-menubar') ||
            a.closest('.sc-dock') ||
            a.closest('.sc-dock-mobile-strip') ||
            a.closest('.staff-drawer') ||
            a.closest('.win-app-caption') ||
            a.closest('.shortcut-desk')
        );
    }

    function clearStoredTabs() {
        try {
            sessionStorage.removeItem(storeKey());
            sessionStorage.removeItem(LEGACY_STORE_KEY);
        } catch (e) {}
    }

    if (inFrame()) {
        document.addEventListener('click', function (e) {
            var a = e.target.closest('a[href]');
            if (isIgnorableLink(a, e) || !isOptionLink(a)) return;
            e.preventDefault();
            try {
                window.top.postMessage({
                    type: 'staff-mdi-open',
                    url: a.href,
                    title: optionTitle(a, document.title)
                }, location.origin);
            } catch (err) {}
        }, true);
        return;
    }

    var tabsEl = document.querySelector('[data-mdi-tabs]');
    var workspace = document.querySelector('[data-mdi-workspace]');
    var home = document.querySelector('[data-mdi-home]');
    var stage = document.querySelector('[data-mdi-stage]');
    if (!tabsEl || !workspace || !home || !stage) return;

    var tabs = [];
    var activeId = null;
    var seq = 1;

    function pageTitle() {
        var win = home.querySelector('.win-titlebar > div');
        var cap = document.querySelector('.page-caption');
        var text = (win && win.textContent) || (cap && cap.textContent) || document.title || 'پنجره';
        return String(text).replace(/\s+/g, ' ').trim() || 'پنجره';
    }

    function persist() {
        try {
            var active = null;
            for (var i = 0; i < tabs.length; i++) {
                if (tabs[i].id === activeId) active = tabs[i];
            }
            sessionStorage.setItem(storeKey(), JSON.stringify({
                userId: userId(),
                homeUrl: normalizeUrl(location.href),
                tabs: tabs.map(function (t) { return { url: t.url, title: t.title, home: !!t.home }; }),
                activeUrl: active ? active.url : null
            }));
            sessionStorage.removeItem(LEGACY_STORE_KEY);
        } catch (e) {}
    }

    function readStore() {
        try {
            var raw = sessionStorage.getItem(storeKey());
            if (!raw) return null;
            var parsed = JSON.parse(raw);
            if (!parsed || (parsed.userId && userId() && String(parsed.userId) !== String(userId()))) {
                clearStoredTabs();
                return null;
            }
            return parsed;
        } catch (e) {
            return null;
        }
    }

    function findByUrl(url) {
        var key = normalizeUrl(url);
        for (var i = 0; i < tabs.length; i++) {
            if (normalizeUrl(tabs[i].url) === key) return tabs[i];
        }
        return null;
    }

    function renderTabs() {
        tabsEl.innerHTML = '';
        tabs.forEach(function (tab) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mdi-tab' + (tab.id === activeId ? ' is-on' : '');
            btn.setAttribute('data-mdi-tab', tab.id);
            btn.title = tab.title;

            var label = document.createElement('span');
            label.className = 'mdi-tab-label';
            label.textContent = tab.title;
            btn.appendChild(label);

            var close = document.createElement('span');
            close.className = 'mdi-tab-close';
            close.setAttribute('data-mdi-close', tab.id);
            close.setAttribute('title', 'بستن');
            close.textContent = '×';
            btn.appendChild(close);

            tabsEl.appendChild(btn);
        });
        tabsEl.hidden = tabs.length === 0;
        workspace.classList.toggle('mdi-on', tabs.length > 0);
    }

    function showTab(id) {
        var tab = null;
        for (var i = 0; i < tabs.length; i++) {
            if (tabs[i].id === id) tab = tabs[i];
        }
        if (!tab) return;
        activeId = id;
        var showingHome = !!tab.home;
        home.hidden = !showingHome;
        stage.hidden = showingHome;
        workspace.classList.toggle('is-iframe', !showingHome);
        tabs.forEach(function (t) {
            if (t.frame) t.frame.hidden = t.id !== id;
        });
        if (!showingHome) loadFrame(tab);
        renderTabs();
        persist();
        var cap = document.querySelector('.page-caption');
        if (cap) cap.textContent = tab.title;
    }

    function makeFrame(tab) {
        var frame = document.createElement('iframe');
        frame.className = 'mdi-frame';
        frame.setAttribute('data-mdi-frame', tab.id);
        frame.setAttribute('title', tab.title);
        frame.setAttribute('data-src', tab.url);
        frame.hidden = true;
        frame.addEventListener('load', function () {
            var loaded = frame.getAttribute('src') || '';
            if (!loaded || loaded === 'about:blank') return;
            try {
                var href = '';
                try {
                    href = frame.contentWindow ? String(frame.contentWindow.location.href || '') : '';
                } catch (e) {
                    href = '';
                }
                if (!href || href.indexOf('about:') === 0) return;
                var doc = frame.contentDocument;
                if (!doc) return;
                var cap = doc.querySelector('.page-caption, .win-titlebar > div');
                var title = (cap && cap.textContent) || doc.title || tab.title;
                title = String(title).replace(/\s+/g, ' ').trim();
                if (title) {
                    tab.title = title;
                    frame.setAttribute('title', title);
                    if (activeId === tab.id) {
                        var pageCap = document.querySelector('.page-caption');
                        if (pageCap) pageCap.textContent = title;
                    }
                    renderTabs();
                    persist();
                }
                tab.url = normalizeUrl(href);
                frame.setAttribute('data-src', tab.url);
            } catch (e) {}
        });
        stage.appendChild(frame);
        tab.frame = frame;
        return frame;
    }

    function loadFrame(tab) {
        if (!tab || !tab.frame) return;
        if (tab.frame.getAttribute('src')) return;
        var src = tab.frame.getAttribute('data-src') || tab.url;
        if (src) tab.frame.src = src;
    }

    function openTab(url, title, activate) {
        if (!isDesktop()) {
            location.href = url;
            return null;
        }
        var existing = findByUrl(url);
        if (existing) {
            if (activate !== false) showTab(existing.id);
            return existing;
        }
        if (tabs.length >= MAX_TABS) {
            alert('حداکثر ' + MAX_TABS + ' پنجره همزمان می‌توانید باز کنید. یکی را ببندید.');
            return null;
        }
        var tab = {
            id: 't' + (seq++),
            url: normalizeUrl(url),
            title: title || 'پنجره',
            home: false,
            frame: null
        };
        makeFrame(tab);
        tabs.push(tab);
        if (activate !== false) showTab(tab.id);
        else {
            renderTabs();
            persist();
        }
        return tab;
    }

    function fallbackUrl() {
        var dash = document.querySelector('a.win-menu-btn.link[href], a.win-popup-item[href]');
        return dash ? dash.href : (location.origin + '/dashboard');
    }

    function closeTab(id) {
        var idx = -1;
        for (var i = 0; i < tabs.length; i++) {
            if (tabs[i].id === id) idx = i;
        }
        if (idx < 0) return;
        var tab = tabs[idx];
        if (tabs.length === 1) {
            var fallback = fallbackUrl();
            clearStoredTabs();
            if (normalizeUrl(fallback) !== normalizeUrl(location.href) && normalizeUrl(fallback) !== normalizeUrl(tab.url)) {
                location.href = fallback;
                return;
            }
            if (tab.frame && tab.frame.parentNode) tab.frame.parentNode.removeChild(tab.frame);
            tabs = [];
            activeId = null;
            home.hidden = false;
            stage.hidden = true;
            workspace.classList.remove('mdi-on', 'is-iframe');
            renderTabs();
            return;
        }
        if (tab.frame && tab.frame.parentNode) tab.frame.parentNode.removeChild(tab.frame);
        tabs.splice(idx, 1);
        if (tab.home) {
            var nextHome = tabs[idx] || tabs[idx - 1] || tabs[0];
            persist();
            location.href = nextHome.url;
            return;
        }
        if (activeId === id) {
            var focus = tabs[Math.max(0, idx - 1)] || tabs[0];
            showTab(focus.id);
        } else {
            renderTabs();
            persist();
        }
    }

    function boot() {
        if (!isDesktop()) return;

        var homeTab = {
            id: 'home',
            url: normalizeUrl(location.href),
            title: pageTitle(),
            home: true,
            frame: null
        };
        tabs = [homeTab];
        activeId = homeTab.id;

        var stored = readStore();
        if (stored && Array.isArray(stored.tabs)) {
            stored.tabs.forEach(function (row) {
                if (!row || !row.url) return;
                if (normalizeUrl(row.url) === homeTab.url) {
                    if (row.title) homeTab.title = row.title;
                    return;
                }
                openTab(row.url, row.title || 'پنجره', false);
            });
        }

        renderTabs();
        showTab(homeTab.id);

        // Reload of the same shell page may restore the last active tab.
        // A real navigation to a new URL must keep that page visible.
        if (stored && stored.activeUrl && stored.homeUrl && normalizeUrl(stored.homeUrl) === homeTab.url) {
            var restore = findByUrl(stored.activeUrl);
            if (restore) showTab(restore.id);
        }
    }

    tabsEl.addEventListener('click', function (e) {
        var close = e.target.closest('[data-mdi-close]');
        if (close) {
            e.preventDefault();
            e.stopPropagation();
            closeTab(close.getAttribute('data-mdi-close'));
            return;
        }
        var btn = e.target.closest('[data-mdi-tab]');
        if (btn) showTab(btn.getAttribute('data-mdi-tab'));
    });

    document.addEventListener('click', function (e) {
        if (!isDesktop()) return;
        var a = e.target.closest('a[href]');
        if (isIgnorableLink(a, e) || !isOptionLink(a)) return;
        if (a.closest('.win-logout-form')) return;
        e.preventDefault();
        openTab(a.href, optionTitle(a, 'پنجره'), true);
        var bar = document.getElementById('win-menubar');
        if (bar) {
            bar.querySelectorAll('[data-menu-group].is-open').forEach(function (g) {
                g.classList.remove('is-open');
            });
        }
        var drawer = document.getElementById('staff-drawer');
        if (drawer && !drawer.hidden) {
            drawer.hidden = true;
            document.body.style.overflow = '';
        }
    }, true);

    document.querySelectorAll('form.win-logout-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            clearStoredTabs();
        });
    });

    window.addEventListener('message', function (e) {
        if (e.origin !== location.origin) return;
        var data = e.data || {};
        if (data.type === 'staff-mdi-open' && data.url) {
            openTab(data.url, data.title || 'پنجره', true);
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
