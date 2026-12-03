/* Aurelle — the product page: gallery and hover zoom, choices (shade, size) that pick the
   variant, quantity, buy now, the accordion and "Frequently bought together". Also any
   [data-toggle="#id"] button that shows or hides a block (the review form). */
import { $, $$, B, send, toast } from './core.js';
import { addToBag, setCount } from './bag.js';

const page = $('[data-product]');

if (page) {
    const config = JSON.parse(page.dataset.product);
    const zoom = $('[data-zoom]', page);

    /* Gallery */
    $$('[data-thumb]', page).forEach((t) => t.addEventListener('click', () => {
        zoom.style.backgroundImage = t.dataset.thumb;
        $$('[data-thumb]', page).forEach((x) => { x.style.borderColor = x === t ? '#222634' : 'transparent'; });
    }));
    if (zoom && matchMedia('(pointer:fine)').matches) {
        zoom.addEventListener('mousemove', (e) => {
            const r = zoom.getBoundingClientRect();
            zoom.style.backgroundSize = '220%';
            zoom.style.backgroundPosition = ((e.clientX - r.left) / r.width * 100).toFixed(1) + '% ' + ((e.clientY - r.top) / r.height * 100).toFixed(1) + '%';
        });
        zoom.addEventListener('mouseleave', () => { zoom.style.backgroundSize = ''; zoom.style.backgroundPosition = ''; });
    }

    /* Quantity */
    let qty = 1;
    const qtyBox = $('[data-qty]', page), qtyValue = $('[data-qty-value]', page);
    let current = config.variants.find((v) => v.id === config.selected) || config.variants[0];
    const addLabel = () => page.dataset.addLabel.replace('%', current.price + (qty > 1 ? ' × ' + qty : ''));
    $$('[data-qty-step]', page).forEach((b) => b.addEventListener('click', () => {
        qty = Math.max(1, Math.min(99, qty + +b.dataset.qtyStep));
        qtyBox.textContent = qty; qtyValue.value = qty;
        const main = $('.product-detail__button-35[data-add-main]', page); if (main) main.textContent = addLabel();
    }));

    /* Choices: the ticked value in each group picks the variant */
    const choose = () => {
        const picked = $$('[data-option-group]', page).map((g) => +($('[aria-checked="true"]', g)?.dataset.value || 0));
        const v = config.variants.find((x) => picked.every((id) => x.values.includes(id)));
        if (!v) return;
        current = v;
        $$('[data-price]').forEach((el) => { el.textContent = v.price; });
        const cmp = $('[data-compare]', page), save = $('[data-save]', page);
        cmp.hidden = save.hidden = !v.compare;
        if (v.compare) { cmp.textContent = v.compare; save.textContent = save.dataset.saveLabel.replace('%', v.save + '%'); }
        $('[data-stock-text]', page).textContent = v.available ? page.dataset.msgIn : page.dataset.msgOut;
        $('[data-stock] span', page).style.background = v.available ? '' : '#C0392B';
        $$('[data-add-main]').forEach((b) => { b.dataset.add = v.id; });
        const main = $('.product-detail__button-35[data-add-main]', page); if (main) main.textContent = addLabel();
        $('[data-buy-box]', page).hidden = $('[data-buy-now]', page).hidden = !v.available;
        const sticky = $('[data-sticky-buy]'); if (sticky) sticky.hidden = !v.available;
        const notify = $('[data-notify]', page); if (notify) { notify.hidden = v.available; $('[data-notify-variant]', notify).value = v.id; }
        if (v.image !== null) $$('[data-thumb]', page)[v.image]?.click();
        const url = new URL(location.href); url.searchParams.set('variant', v.id); history.replaceState(null, '', url);
    };
    $$('[data-option]', page).forEach((b) => b.addEventListener('click', () => {
        $$('[data-option="' + b.dataset.option + '"]', page).forEach((x) => {
            const on = x === b;
            x.setAttribute('aria-checked', String(on));
            x.style.borderColor = on ? '#222634' : '#E1E8F2'; x.style.background = on ? '#F5F8FC' : 'transparent';
        });
        choose();
    }));

    /* Buy now: into the bag, then straight to checkout */
    $('[data-buy-now]', page)?.addEventListener('click', async (e) => {
        const b = e.currentTarget;
        try { await addToBag(current.id, qty, b); location.href = b.dataset.buyNow; } catch (err) { toast(err.message); }
    });

    /* Accordion */
    $$('[data-acc]', page).forEach((b) => b.addEventListener('click', () => {
        const open = b.getAttribute('aria-expanded') !== 'true';
        b.setAttribute('aria-expanded', String(open));
        b.lastElementChild.textContent = open ? '−' : '+';
        document.getElementById(b.getAttribute('aria-controls')).hidden = !open;
    }));

    /* Frequently bought together */
    const fbt = $('[data-fbt]', page);
    if (fbt) {
        const totals = JSON.parse(fbt.dataset.totals);
        const picked = () => $$('[data-fbt-item][aria-pressed="true"]', fbt).map((b) => +b.dataset.fbtItem);
        const draw = () => {
            const ids = picked();
            $('[data-fbt-total]', fbt).textContent = ids.length ? totals[ids.slice().sort((a, b) => a - b).join(',')] : '—';
            $('[data-fbt-count]', fbt).textContent = fbt.dataset.countLabel.replace('%', ids.length);
            $('[data-fbt-add]', fbt).disabled = !ids.length;
        };
        $$('[data-fbt-item]', fbt).forEach((b) => b.addEventListener('click', () => {
            const on = b.getAttribute('aria-pressed') !== 'true';
            b.setAttribute('aria-pressed', String(on));
            b.style.borderColor = on ? '#222634' : '#E1E8F2'; b.style.opacity = on ? '1' : '.55';
            const tick = b.querySelector('.product-detail__span-63'); tick.textContent = on ? '✓' : ''; tick.style.background = on ? '#222634' : 'transparent';
            draw();
        }));
        $('[data-fbt-add]', fbt).addEventListener('click', async (e) => {
            e.currentTarget.disabled = true;
            try { const json = await send(fbt.dataset.addMany, { variant_ids: picked() }); setCount(json.count); toast(json.message || B().dataset.msgAdded, true); } catch (err) { toast(err.message); } finally { e.currentTarget.disabled = false; }
        });
    }
}

/* Show or hide a block: <button data-toggle="#id"> */
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle]');
    if (!t) return;
    const box = $(t.dataset.toggle);
    if (!box) return;
    box.hidden = !box.hidden;
    t.setAttribute('aria-expanded', String(!box.hidden));
    if (!box.hidden) box.querySelector('input,textarea,select,button')?.focus();
});
