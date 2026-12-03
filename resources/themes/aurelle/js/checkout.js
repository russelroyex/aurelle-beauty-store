/* Aurelle — checkout: choosing delivery and payment updates the summary from the server's
   totals (no rounding here); changing the country reloads the page for that country's rates and
   states, keeping what was typed; the Glow points switch saves itself; a saved address fills
   the form. */
import { $, $$, send, toast } from './core.js';

const box = $('[data-checkout]');
const KEEP = 'aurelle.checkout';

if (box) {
    const form = $('[data-checkout-form]', box);
    const totals = JSON.parse(box.dataset.totals || '{}');
    const quarters = JSON.parse(box.dataset.quarters || '{}');
    const rateInput = $('[data-rate-input]', form), payInput = $('[data-pay-input]', form);

    // What the shopper typed comes back after a reload (country change, points switch).
    try {
        const kept = JSON.parse(sessionStorage.getItem(KEEP) || 'null');
        sessionStorage.removeItem(KEEP);
        if (kept) Object.entries(kept).forEach(([k, v]) => { const el = form.elements[k]; if (el && el.type !== 'hidden' && el.name !== 'country' && !el.value) el.value = v; });
    } catch (err) { /* private mode */ }
    const keep = () => {
        try { sessionStorage.setItem(KEEP, JSON.stringify(Object.fromEntries([...new FormData(form)].filter(([k]) => !['_token', 'country'].includes(k))))); } catch (err) { /* private mode */ }
    };

    const radio = (sel, on) => $$(sel, form).forEach((b) => {
        const yes = b === on;
        b.setAttribute('aria-checked', String(yes));
        b.style.borderColor = yes ? '#222634' : '#E1E8F2';
        b.style.background = yes ? '#EEF2F8' : '#F7F9FC';
        const dot = b.querySelector('.checkout__span-26'); if (dot) dot.style.background = yes ? '#222634' : 'transparent';
    });

    const draw = () => {
        const t = totals[rateInput.value]?.[payInput.value];
        if (t) {
            $$('[data-sum]', box).forEach((el) => { el.textContent = t[el.dataset.sum] ?? ''; });
            const fee = $('[data-fee-row]', box); if (fee) fee.hidden = !t.fee;
        }
        const pay = $('[data-pay="' + payInput.value + '"]', form);
        const button = $('[data-place-button]', form);
        const total = t?.total ?? '';
        button.textContent = ['paypal', 'tabby', 'stripe'].includes(payInput.value)
            ? box.dataset.continue.replace('#', pay?.dataset.payName ?? '').replace('%', total)
            : box.dataset.place.replace('%', total);
        $$('[data-pay-info]', form).forEach((el) => { el.hidden = el.dataset.payInfo !== payInput.value; });
        const tabby = $('[data-tabby-note]', form); if (tabby && quarters[rateInput.value]) tabby.textContent = tabby.dataset.tabbyNote.replace('%', quarters[rateInput.value]);
    };

    $$('[data-rate]', form).forEach((b) => b.addEventListener('click', () => { rateInput.value = b.dataset.rate; radio('[data-rate]', b); draw(); }));
    $$('[data-pay]', form).forEach((b) => b.addEventListener('click', () => { payInput.value = b.dataset.pay; radio('[data-pay]', b); draw(); }));
    draw();

    // Another country: its rates, states and payment methods.
    $('[data-country]', form)?.addEventListener('change', (e) => {
        keep();
        const url = new URL(location.href); url.searchParams.set('country', e.target.value);
        location.href = url.toString();
    });

    // A saved address fills the fields (a different country reloads for its rates).
    $('[data-saved-address]', form)?.addEventListener('change', (e) => {
        if (!e.target.value) return;
        const a = JSON.parse(e.target.value);
        const [first, ...rest] = (a.name || '').split(' ');
        const set = { first_name: first, last_name: rest.join(' '), phone: a.phone, address_line: a.address_line, building: a.building, city: a.city, postcode: a.postcode, region: a.region, emirate: a.emirate };
        Object.entries(set).forEach(([k, v]) => { if (form.elements[k] && v) form.elements[k].value = v; });
        if (a.country && form.elements.country.value !== a.country) { form.elements.country.value = a.country; form.elements.country.dispatchEvent(new Event('change')); }
    });

    // Glow points: saved on the bag, then the page shows the new totals.
    $('[data-points]', box)?.addEventListener('change', async (e) => {
        e.target.disabled = true;
        try { await send(box.dataset.pointsUrl, { points: e.target.checked ? e.target.dataset.points : 0 }); keep(); location.reload(); } catch (err) { toast(err.message); e.target.disabled = false; e.target.checked = !e.target.checked; }
    });

    // One click only: the button waits while the order is placed.
    form.addEventListener('submit', () => { const b = $('[data-place-button]', form); setTimeout(() => { b.disabled = true; b.setAttribute('aria-busy', 'true'); }, 0); });
}
