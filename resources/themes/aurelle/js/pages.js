/* Aurelle — page behaviour outside the homepage: the Shop screen (filter drawer on phones, sort
   and price that apply themselves, grid or list view, "Load more"). Product, bag and checkout
   pages have their own files. */
import { $, $$, B, toast, panel, send } from './core.js';
import { refreshFx } from './fx.js';

/* ---------- Filters drawer (phones) ---------- */
const filters = () => $('[data-filters]');
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-open-filters]')) { const f = filters(); if (f) { f.style.display = 'flex'; panel(f, $('[data-filters-scrim]'), true); } }
    if (e.target.closest('[data-close-filters],[data-filters-scrim]')) { const f = filters(); if (f) { panel(f, $('[data-filters-scrim]'), false); f.hidden = false; f.style.display = ''; } }
});

/* ---------- Sort and price apply as soon as they change ---------- */
$$('form[data-auto-submit]').forEach((form) => form.addEventListener('change', () => form.submit()));
$$('input[type=range][data-price-label]').forEach((input) => {
    const label = input.form?.querySelector('label');
    input.addEventListener('input', () => {
        if (label) label.textContent = input.dataset.priceLabel.replace('%', input.dataset.pricePattern.replace('#', Number(input.value).toFixed(2)));
    });
});

/* ---------- Grid or list (remembered on this device) ---------- */
function setView(view) {
    const grid = $('[data-grid]'), list = $('[data-list]');
    if (!grid || !list) return;
    grid.hidden = view === 'list'; list.hidden = view !== 'list';
    $$('[data-view]').forEach((b) => {
        const on = b.dataset.view === view;
        b.setAttribute('aria-pressed', String(on));
        b.style.background = on ? '#222634' : 'transparent'; b.style.color = on ? '#F5F8FC' : '#222634';
    });
    try { localStorage.setItem('aurelle.view', view); } catch (err) { /* private mode */ }
}
$$('[data-view]').forEach((b) => b.addEventListener('click', () => setView(b.dataset.view)));
try { if (localStorage.getItem('aurelle.view') === 'list') setView('list'); } catch (err) { /* private mode */ }

/* ---------- Load more: the next page's cards are added below ---------- */
document.addEventListener('click', async (e) => {
    const more = e.target.closest('[data-more]');
    if (!more) return;
    e.preventDefault();
    more.setAttribute('aria-busy', 'true');
    try {
        const res = await fetch(more.dataset.more, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        ['[data-grid]', '[data-list]'].forEach((sel) => { const to = $(sel), from = doc.querySelector(sel); if (to && from) to.append(...from.children); });
        const shown = $('[data-grid]').children.length, total = +more.dataset.total;
        const text = $('[data-shown-text]');
        if (text) text.textContent = text.dataset.shownText.replace('#', shown.toLocaleString(document.documentElement.lang));
        const bar = $('[data-shown-bar]'); if (bar) bar.style.width = Math.round((shown / Math.max(1, total)) * 100) + '%';
        const next = doc.querySelector('[data-more]');
        if (next) { more.dataset.more = next.dataset.more; more.href = next.dataset.more; } else more.remove();
        refreshFx();
    } catch (err) { toast(B().dataset.msgError); } finally { more.removeAttribute('aria-busy'); }
});

/* ---------- Bag page ---------- */
// Gift wrapping saves itself when ticked.
$$('[data-submit-on-change]').forEach((el) => el.addEventListener('change', () => el.form.submit()));
// Move to wishlist: save the product, then take the line out of the bag.
document.addEventListener('submit', async (e) => {
    const form = e.target.closest('[data-move-to-wish]');
    if (!form) return;
    e.preventDefault();
    try {
        const json = await send(form.action, {});
        if (!json.saved) await send(form.action, {});   // it was saved already: put it back on
        await send(form.dataset.remove, {}, 'DELETE');
        location.reload();
    } catch (err) { toast(err.message); }
});

/* ---------- Forms that ask first, and address forms that follow the country ---------- */
document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-confirm]');
    if (form && !confirm(form.dataset.confirm)) e.preventDefault();
});
$$('[data-country-reload]').forEach((select) => select.addEventListener('change', () => {
    const url = new URL(location.href); url.searchParams.set('country', select.value); location.href = url.toString();
}));

/* ---------- FAQ: category pills and answers that open ---------- */
$$('[data-faq]').forEach((box) => {
    $$('[data-faq-cat]', box).forEach((b) => b.addEventListener('click', () => {
        $$('[data-faq-cat]', box).forEach((x) => {
            const on = x === b;
            x.setAttribute('aria-selected', String(on));
            x.style.borderColor = on ? '#222634' : '#E1E8F2'; x.style.background = on ? '#222634' : '#FFFFFF'; x.style.color = on ? '#FFFFFF' : '#222634';
            const ic = x.firstElementChild; ic.style.background = on ? '#F2B8C3' : '#F2F5FA'; ic.style.color = on ? '#222634' : '#B5606F';
        });
        $$('[data-faq-pane]', box).forEach((p) => { p.hidden = p.dataset.faqPane !== b.dataset.faqCat; });
    }));
    $$('[data-faq-q]', box).forEach((q) => q.addEventListener('click', () => {
        const open = q.getAttribute('aria-expanded') !== 'true';
        q.setAttribute('aria-expanded', String(open));
        const item = q.parentElement, sign = q.lastElementChild;
        item.style.borderColor = open ? '#D98C9A' : '#E1E8F2';
        sign.style.background = open ? '#B5606F' : '#F2F5FA'; sign.style.color = open ? '#FFFFFF' : '#222634'; sign.style.transform = 'rotate(' + (open ? 45 : 0) + 'deg)';
        q.nextElementSibling.style.gridTemplateRows = open ? '1fr' : '0fr';
    }));
});

/* ---------- Brand directory letters ---------- */
$$('[data-letters]').forEach((box) => $$('[data-letter]', box).forEach((b) => b.addEventListener('click', () => {
    $$('[data-letter]', box).forEach((x) => {
        const on = x === b;
        x.setAttribute('aria-pressed', String(on));
        x.style.borderColor = on ? '#222634' : '#E1E8F2'; x.style.background = on ? '#222634' : '#FFFFFF'; x.style.color = on ? '#FFFFFF' : '#222634';
    });
    $$('[data-letter-of]', box).forEach((c) => { c.hidden = b.dataset.letter !== 'all' && c.dataset.letterOf !== b.dataset.letter; });
})));
