/* Aurelle — bag drawer, adding to the bag, the wishlist heart, quick view. */
import { $, $$, B, send, getHtml, toast, panel } from './core.js';

const drawer = () => $('[data-cart-drawer]');
const scrim = () => $('[data-cart-scrim]');

export function setCount(count) {
    $$('[data-cart-count]').forEach((el) => { el.textContent = count; });
    $$('[data-cart-tab]').forEach((el) => { el.lastChild.textContent = el.lastChild.textContent.replace(/\(\d+\)/, '(' + count + ')'); });
}

async function refreshDrawer() {
    const html = await getHtml(B().dataset.drawerUrl);
    drawer().innerHTML = html;
    const sub = $('[data-cart-sub]');
    const total = drawer().querySelector('.sidebar__div-344 span:last-child');
    if (sub && total) sub.textContent = total.textContent;
    const count = drawer().querySelector('.sidebar__span-316')?.textContent.replace(/\D/g, '');
    if (count !== undefined) setCount(count);
}

export async function openCart() {
    if (!drawer()) { location.href = B().dataset.cartUrl; return; }
    panel(drawer(), scrim(), true);
    try { await refreshDrawer(); } catch (e) { toast(e.message); }
}

export function closeCart() { panel(drawer(), scrim(), false); }

document.addEventListener('click', async (e) => {
    const t = e.target.closest('[data-open-cart],[data-close-cart],[data-qty-url],[data-remove-url],[data-add],[data-wish],[data-quick],[data-close-quick]');
    if (!t) return;
    if (t.matches('[data-open-cart]')) { e.preventDefault(); $('[data-toast-box]').hidden = true; openCart(); return; }
    if (t.matches('[data-close-cart]')) { closeCart(); return; }
    if (t.matches('[data-close-quick]')) { closeQuick(); return; }
    e.preventDefault();
    try {
        if (t.matches('[data-qty-url]')) { await send(t.dataset.qtyUrl, { quantity: t.dataset.qty }, 'PATCH'); await refreshDrawer(); return; }
        if (t.matches('[data-remove-url]')) { await send(t.dataset.removeUrl, {}, 'DELETE'); await refreshDrawer(); return; }
        if (t.matches('[data-add]')) { await addToBag(t.dataset.add, t.dataset.qtyFrom ? +($(t.dataset.qtyFrom)?.value || 1) : 1, t); if (t.hasAttribute('data-then-close')) closeQuick(); return; }
        if (t.matches('[data-wish]')) { await toggleWish(t); return; }
        if (t.matches('[data-quick]')) { await openQuick(t.dataset.quick); }
    } catch (err) { toast(err.message); }
});

// Coupon form inside the drawer: sent in the background, then the drawer is drawn again.
document.addEventListener('submit', async (e) => {
    const form = e.target.closest('[data-drawer-form]');
    if (!form) return;
    e.preventDefault();
    const err = $('[data-drawer-error]', drawer());
    try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (res.status === 422) { const j = await res.json(); throw new Error(Object.values(j.errors || {}).flat()[0] || j.message); }
        await refreshDrawer();
    } catch (ex) { if (err) { err.hidden = false; err.textContent = ex.message; } }
});

/** Add one variant (a product card's or the product page's) and open the drawer like the design. */
export async function addToBag(variantId, quantity = 1, button = null) {
    if (button) button.disabled = true;
    try {
        const json = await send(B().dataset.addUrl, { variant_id: variantId, quantity });
        setCount(json.count);
        toast(json.message || B().dataset.msgAdded, true);
    } finally {
        if (button) button.disabled = false;
    }
}

async function toggleWish(button) {
    const json = await send(button.dataset.wish, {});
    const on = !!json.saved;
    $$('[data-wish="' + button.dataset.wish + '"]').forEach((b) => {
        const svg = b.querySelector('svg');
        if (svg) { svg.style.fill = on ? '#D98C9A' : 'none'; svg.style.stroke = on ? '#D98C9A' : '#222634'; }
        b.setAttribute('aria-pressed', String(on));
        if (b.dataset.wishLabelOn) b.lastChild.textContent = on ? b.dataset.wishLabelOn : b.dataset.wishLabelOff;
    });
    $$('[data-wish-count]').forEach((el) => { el.textContent = json.count ?? el.textContent; });
    if (json.message) toast(json.message);
}

async function openQuick(url) {
    const box = $('[data-quick-box]');
    box.innerHTML = await getHtml(url);
    panel(box, null, true);
}
function closeQuick() { panel($('[data-quick-box]'), null, false); }
document.addEventListener('click', (e) => { const box = $('[data-quick-box]'); if (box && !box.hidden && e.target === box) closeQuick(); });
document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    closeCart(); closeQuick();
    $$('[data-nav-panel],[data-nav-scrim],[data-msearch],[data-msearch-scrim]').forEach((el) => { el.hidden = true; });
    document.documentElement.style.overflow = '';
});
