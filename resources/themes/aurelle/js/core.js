/* Aurelle — small helpers shared by the theme's scripts (no framework; Alpine is not used on
   Aurelle pages). */
export const H = document.documentElement;
export const B = () => document.body;
export const $ = (s, r) => (r || document).querySelector(s);
export const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
export const rtl = () => H.dir === 'rtl';
const csrf = () => $('meta[name="csrf-token"]')?.content ?? '';

/** POST (or PATCH/DELETE via _method) and read JSON; throws with the first validation message. */
export async function send(url, data = {}, method = 'POST') {
    const body = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData)) Object.entries(data).forEach(([k, v]) => Array.isArray(v) ? v.forEach((x) => body.append(k + '[]', x)) : body.append(k, v));
    if (method !== 'POST') body.append('_method', method);
    const res = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' }, body, credentials: 'same-origin' });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) {
        const errors = json.errors ? Object.values(json.errors).flat() : [];
        throw new Error(errors[0] ?? json.message ?? B().dataset.msgError ?? '');
    }
    return json;
}

export async function getHtml(url) {
    const res = await fetch(url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
    if (!res.ok) throw new Error(B().dataset.msgError ?? '');
    return res.text();
}

/* ---------- Toast (the design's sidebar__div-355) ---------- */
let toastTimer;
export function toast(message, withBag = false) {
    const box = $('[data-toast-box]');
    if (!box || !message) return;
    $('[data-toast-text]', box).textContent = message;
    $('[data-open-cart]', box).hidden = !withBag;
    box.hidden = false;
    box.removeAttribute('data-fx');
    box.style.animation = 'aurPop .38s cubic-bezier(.2,.7,.2,1) both';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { box.hidden = true; }, 3200);
}

/** Lock the page behind a drawer or popup. */
export function lock(on) {
    H.style.overflow = on ? 'hidden' : '';
}

/** Open/close a panel and its scrim; Escape and the scrim close it. */
export function panel(el, scrim, open) {
    if (!el) return;
    el.hidden = !open;
    if (scrim) scrim.hidden = !open;
    lock(open);
    if (open) {
        el.style.animation = '';
        const focusable = el.querySelector('input, button, a, select');
        focusable?.focus({ preventScroll: true });
    }
}
