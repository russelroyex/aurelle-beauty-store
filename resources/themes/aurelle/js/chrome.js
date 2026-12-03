/* Aurelle — the design's header and footer behaviour: rotating announcements, scrolled header,
   the hover pill under the menu, mega menus, account menu, language and currency, phone menu,
   live search (desktop dropdown and phone panel), footer tooltips. */
import { $, $$, H, B, panel, send } from './core.js';

// Announcements: one at a time, the arrows step through, rotating every 5 s like the design.
(() => {
    const items = $$('[data-ann]');
    if (items.length < 2) return;
    let i = 0;
    const show = (n) => { i = (n + items.length) % items.length; items.forEach((el, k) => { el.hidden = k !== i; }); };
    $('[data-ann-prev]')?.addEventListener('click', () => show(i - 1));
    $('[data-ann-next]')?.addEventListener('click', () => show(i + 1));
    setInterval(() => show(i + 1), 5000);
})();

// Header after scrolling, the reading progress bars and "back to top".
(() => {
    const top = $('[data-to-top]');
    const bars = $$('[data-progress]');
    const onScroll = () => {
        const y = window.scrollY;
        H.classList.toggle('is-scrolled', y > 40);
        if (top) top.hidden = y < 600;
        const se = document.scrollingElement || H;
        const max = se.scrollHeight - innerHeight;
        const p = max > 0 ? Math.min(1, y / max) : 0;
        bars.forEach((bar) => { bar.classList.contains('layout__div-13') ? (bar.style.width = (p * 100) + '%') : (bar.style.transform = 'scaleX(' + p.toFixed(4) + ')'); });
    };
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    top?.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));
})();

// Menu bar: the pill that follows the pointer, and the mega panels.
(() => {
    const nav = $('[data-nav]');
    if (!nav) return;
    const ind = $('[data-nav-ind]', nav);
    const header = $('[data-header]');
    let open = null;
    let closeTimer;
    const panels = $$('[data-mega-panel]');
    const setMega = (key) => {
        open = key;
        panels.forEach((p) => { p.hidden = p.dataset.megaPanel !== String(key); });
        $$('[data-mega]', nav).forEach((a) => { a.setAttribute('aria-expanded', String(a.dataset.mega === String(key))); const chev = $('svg', a); if (chev) chev.style.transform = a.dataset.mega === String(key) ? 'rotate(180deg)' : ''; });
    };
    $$('.header__button-82', nav).forEach((a) => {
        a.addEventListener('mouseenter', () => {
            clearTimeout(closeTimer);
            Object.assign(ind.style, { left: a.offsetLeft + 'px', top: a.offsetTop + 'px', width: a.offsetWidth + 'px', height: a.offsetHeight + 'px', opacity: '1' });
            setMega(a.dataset.mega ?? null);
        });
        a.addEventListener('focus', () => setMega(a.dataset.mega ?? null));
    });
    nav.addEventListener('mouseleave', () => { if (open === null) ind.style.opacity = '0'; });
    header?.addEventListener('mouseleave', () => { closeTimer = setTimeout(() => { setMega(null); ind.style.opacity = '0'; }, 120); });
    header?.addEventListener('mouseenter', () => clearTimeout(closeTimer));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setMega(null); });
})();

// Account menu.
(() => {
    const toggle = $('[data-user-toggle]');
    const drop = $('[data-user-drop]');
    if (!toggle || !drop) return;
    const set = (on) => { drop.hidden = !on; toggle.setAttribute('aria-expanded', String(on)); };
    toggle.addEventListener('click', (e) => { e.stopPropagation(); set(drop.hidden); });
    document.addEventListener('click', (e) => { if (!drop.contains(e.target)) set(false); });
    $('[data-user-menu]')?.addEventListener('mouseleave', () => set(false));
})();

// Language (a link per language) and currency (POST /currency, then reload).
$$('[data-language]').forEach((s) => s.addEventListener('change', () => { location.href = s.value; }));
$$('[data-currency]').forEach((s) => s.addEventListener('change', async () => {
    try { await send(B().dataset.currencyUrl ?? '/currency', { currency: s.value }); } catch (e) { /* the page reloads either way */ }
    location.reload();
}));

// Phone menu.
(() => {
    const el = $('[data-nav-panel]');
    const scrim = $('[data-nav-scrim]');
    $$('[data-open-nav]').forEach((b) => b.addEventListener('click', () => panel(el, scrim, true)));
    [scrim, ...$$('[data-close-nav]')].forEach((b) => b?.addEventListener('click', () => panel(el, scrim, false)));
})();

// Footer social tooltips.
$$('[data-tip]').forEach((tip) => {
    const text = $('[data-tip-text]', tip);
    tip.addEventListener('mouseenter', () => { text.hidden = false; });
    tip.addEventListener('mouseleave', () => { text.hidden = true; });
});

// Live search: the desktop dropdown and the phone search panel share one behaviour.
(() => {
    const url = B().dataset.suggestUrl;
    const searchUrl = B().dataset.searchUrl;
    const panelEl = $('[data-msearch]');
    const scrim = $('[data-msearch-scrim]');
    const openPanel = (on) => panel(panelEl, scrim, on);
    // Phones open the search panel; on desktop the header's search box takes the focus.
    $$('[data-open-search]').forEach((b) => b.addEventListener('click', (e) => {
        e.preventDefault();
        if (matchMedia('(min-width: 900px)').matches) {
            const input = $$('[data-search-input]').find((i) => i.offsetParent !== null);
            if (input) { input.focus(); scrollTo({ top: 0, behavior: 'smooth' }); return; }
        }
        openPanel(true);
    }));
    [scrim, ...$$('[data-close-search]')].forEach((b) => b?.addEventListener('click', () => openPanel(false)));

    $$('[data-search-box]').forEach((box) => {
        const input = $('[data-search-input]', box);
        const drop = $('[data-search-drop]', box);   // desktop only; the phone panel is always open
        const empty = $('[data-search-empty]', box);
        const results = $('[data-search-results]', box);
        const list = $('[data-search-list]', box);
        const none = $('[data-search-none]', box);
        const count = $('[data-search-count]', box);
        const all = $('[data-search-all]', box);
        const row = $('[data-search-row]', box);
        const clear = $('[data-search-clear]', box);
        const isPhone = !drop;
        let timer;
        let last = '';
        const go = (q) => { location.href = searchUrl + '?q=' + encodeURIComponent(q); };
        const render = (data) => {
            list.replaceChildren();
            (data.results || []).slice(0, 5).forEach((p) => {
                const a = row.content.firstElementChild.cloneNode(true);
                a.href = p.url;
                const spans = a.querySelectorAll('span');
                spans[0].style.backgroundImage = p.image ? 'url(' + p.image + ')' : 'linear-gradient(160deg,#F6E3EC,#E6EEF8)';
                spans[2].textContent = isPhone ? [p.brand, p.category].filter(Boolean).join(' · ') : (p.brand || '');
                spans[3].textContent = p.name;
                spans[4].textContent = p.price || '';
                list.append(a);
            });
            const n = (data.results || []).length;
            count.textContent = n ? (B().dataset.msgProducts ?? '').replace(':count', data.total ?? n) || (data.total ?? n) : (B().dataset.msgSuggestions ?? '');
            none.hidden = n > 0;
            none.textContent = (B().dataset.msgNoMatches ?? '').replace(':q', data.term);
            all.hidden = n === 0;
            all.href = data.all_url || (searchUrl + '?q=' + encodeURIComponent(data.term));
        };
        const lookup = async (q) => {
            const has = q.trim().length > 0;
            empty.hidden = has;
            results.hidden = !has;
            if (clear) clear.hidden = !has;
            if (!has || !url || q === last) return;
            last = q;
            try {
                const res = await fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                render(await res.json());
            } catch (e) { /* keep the last results */ }
        };
        input?.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => lookup(input.value), 180); });
        input?.addEventListener('keydown', (e) => { if (e.key === 'Enter' && input.value.trim()) go(input.value.trim()); if (e.key === 'Escape' && drop) { drop.hidden = true; input.blur(); } });
        input?.addEventListener('focus', () => { if (drop) drop.hidden = false; });
        input?.addEventListener('blur', () => { if (drop) setTimeout(() => { drop.hidden = true; }, 160); });
        clear?.addEventListener('mousedown', (e) => { e.preventDefault(); input.value = ''; lookup(''); });
        $$('[data-search-term]', box).forEach((b) => b.addEventListener('mousedown', (e) => { e.preventDefault(); input.value = b.dataset.searchTerm; lookup(input.value); input.focus(); }));
        $$('[data-search-term]', box).forEach((b) => b.addEventListener('click', () => { input.value = b.dataset.searchTerm; lookup(input.value); }));
    });

    // ⌘K / Ctrl+K focuses the desktop search, as the design's key hint says.
    document.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            const input = $('.header__input-9');
            if (input && input.offsetParent) { e.preventDefault(); input.focus(); }
            else { e.preventDefault(); openPanel(true); }
        }
    });
})();
