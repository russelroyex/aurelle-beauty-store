/* Aurelle — the design's moving parts on the homepage and lists: the hero slider, product
   rails with arrows, best-seller tabs, the concern tabs, the brand panel, copy-code buttons,
   the newsletter form, "add set" for combos and the small pointer effects (tilt, magnet,
   parallax). Written for the shop's real markup: every hook is a data- attribute. */
import { $, $$, rtl, send, toast, B } from './core.js';
import { setCount } from './bag.js';

const still = matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Hero slider (6 s per slide, paused while the pointer is over it) ---------- */
function hero(box) {
    const slides = $$('[data-slide]', box);
    const dots = $$('[data-dot]', box);
    const bgs = JSON.parse(box.dataset.bgs || '[]');
    if (slides.length < 2) return;
    let at = 0, hold = false, timer;
    const show = (i) => {
        at = (i + slides.length) % slides.length;
        slides.forEach((s, k) => {
            const on = k === at;
            s.style.opacity = on ? '1' : '0';
            s.style.pointerEvents = on ? 'auto' : 'none';
            s.toggleAttribute('aria-hidden', !on);
            const text = s.firstElementChild; if (text) text.style.transform = on ? 'translateY(0px)' : 'translateY(18px)';
            const pic = s.querySelector('.home-hero__div-21'); if (pic) pic.style.transform = on ? 'scale(1)' : 'scale(1.08)';
        });
        if (bgs[at]) box.style.background = bgs[at];
        dots.forEach((d, k) => {
            const on = k === at;
            d.style.width = on ? '48px' : '22px';
            const bar = d.firstElementChild;
            bar.style.transition = 'none'; bar.style.width = '0%';
            if (on && !still) requestAnimationFrame(() => requestAnimationFrame(() => { bar.style.transition = 'width 6s linear'; bar.style.width = '100%'; }));
        });
        clearTimeout(timer);
        if (!still) timer = setTimeout(() => { if (!hold) show(at + 1); else timer = setTimeout(() => show(at + 1), 6000); }, 6000);
    };
    dots.forEach((d) => d.addEventListener('click', () => show(+d.dataset.dot)));
    $('[data-prev]', box)?.addEventListener('click', () => show(at - 1));
    $('[data-next]', box)?.addEventListener('click', () => show(at + 1));
    box.addEventListener('mouseenter', () => { hold = true; });
    box.addEventListener('mouseleave', () => { hold = false; });
    show(0);
}

/* ---------- Rails: arrows scroll by 80 % of the view; the end wraps round ---------- */
function rail(box) {
    const el = $('[data-rail]', box);
    if (!el) return;
    const dir = () => (rtl() ? -1 : 1);
    $('[data-rail-prev]', box)?.addEventListener('click', () => el.scrollBy({ left: -el.clientWidth * 0.8 * dir(), behavior: 'smooth' }));
    $('[data-rail-next]', box)?.addEventListener('click', () => {
        const end = Math.abs(el.scrollLeft) + el.clientWidth >= el.scrollWidth - 8;
        if (end) el.scrollTo({ left: 0, behavior: 'smooth' }); else el.scrollBy({ left: el.clientWidth * 0.8 * dir(), behavior: 'smooth' });
    });
}

/* ---------- Tabs that filter a rail by category (best sellers) ---------- */
function tabs(box) {
    const buttons = $$('[data-tab]', box);
    buttons.forEach((b) => b.addEventListener('click', () => {
        buttons.forEach((x) => {
            const on = x === b;
            x.setAttribute('aria-selected', String(on));
            x.style.border = '1px solid ' + (on ? '#222634' : 'rgba(205,215,230,.9)');
            x.style.background = on ? '#222634' : '#FFFFFF';
            x.style.color = on ? '#FFFFFF' : '#222634';
            const ic = x.firstElementChild; ic.style.background = on ? '#F2B8C3' : '#FBE3DC'; ic.style.color = on ? '#222634' : '#B5606F';
        });
        const id = b.dataset.tab;
        $$('[data-cats]', box).forEach((c) => { c.hidden = id !== 'all' && !c.dataset.cats.split(',').includes(id); });
        $('[data-rail]', box)?.scrollTo({ left: 0 });
    }));
}

/* ---------- Shop by concern: tabs advance every 5 s until one is picked ---------- */
function concerns(box) {
    const buttons = $$('[data-concern]', box);
    let at = 0, picked = false, timer;
    const show = (i, byHand) => {
        at = i % buttons.length;
        if (byHand) picked = true;
        buttons.forEach((b, k) => {
            const on = k === at;
            b.setAttribute('aria-selected', String(on));
            b.style.border = '1px solid ' + (on ? '#222634' : 'rgba(205,215,230,.9)');
            b.style.background = on ? '#222634' : 'rgba(255,255,255,.75)';
            b.style.color = on ? '#FFFFFF' : '#222634';
            b.style.boxShadow = on ? '0 16px 30px -18px rgba(34,38,52,.7)' : 'none';
            const ic = b.firstElementChild; ic.style.background = on ? '#F2B8C3' : '#FFFFFF'; ic.style.color = on ? '#222634' : '#B5606F';
            const bar = b.lastElementChild; bar.style.transition = 'none'; bar.style.width = '0%';
            if (on && !picked && !still) requestAnimationFrame(() => requestAnimationFrame(() => { bar.style.transition = 'width 5s linear'; bar.style.width = '100%'; }));
        });
        $$('[data-concern-bg]', box).forEach((el) => { const on = +el.dataset.concernBg === at; el.style.opacity = on ? '1' : '0'; el.style.transform = on ? 'scale(1)' : 'scale(1.15)'; });
        $$('[data-concern-pane]', box).forEach((el) => { el.hidden = +el.dataset.concernPane !== at; });
        clearTimeout(timer);
        if (!picked && !still) timer = setTimeout(() => show(at + 1), 5000);
    };
    buttons.forEach((b) => b.addEventListener('click', () => show(+b.dataset.concern, true)));
    box.addEventListener('mouseenter', () => { clearTimeout(timer); });
    box.addEventListener('mouseleave', () => { if (!picked) show(at); });
    if (buttons.length) show(0);
}

/* ---------- Brands: the hovered logo fills the feature panel ---------- */
function brands(box) {
    const pick = (k) => {
        $$('[data-brand-bg]', box).forEach((el) => { const on = +el.dataset.brandBg === k; el.style.opacity = on ? '1' : '0'; el.style.transform = on ? 'scale(1)' : 'scale(1.08)'; });
        $$('[data-brand-pane]', box).forEach((el) => { el.hidden = +el.dataset.brandPane !== k; });
        $$('[data-brand]', box).forEach((el) => {
            const on = +el.dataset.brand === k;
            el.style.border = '1px solid ' + (on ? '#D98C9A' : 'rgba(205,215,230,.9)');
            el.style.background = on ? '#FFFFFF' : 'rgba(255,255,255,.55)';
            el.style.boxShadow = on ? '0 20px 40px -24px rgba(181,96,111,.6)' : 'none';
            const logo = el.firstElementChild; logo.style.filter = on ? 'none' : 'grayscale(1)'; logo.style.opacity = on ? '1' : '.7';
        });
    };
    $$('[data-brand]', box).forEach((el) => el.addEventListener('mouseenter', () => pick(+el.dataset.brand)));
}

/* ---------- Clicks: copy a code, add a combo set ---------- */
document.addEventListener('click', async (e) => {
    const copy = e.target.closest('[data-copy]');
    if (copy) {
        try { await navigator.clipboard?.writeText(copy.dataset.copy); } catch (err) { /* the toast still shows the code */ }
        const label = copy.textContent;
        copy.textContent = copy.dataset.copied;
        toast(copy.dataset.copiedToast);
        setTimeout(() => { copy.textContent = label; }, 2200);
        return;
    }
    const combo = e.target.closest('[data-combo]');
    if (combo) {
        e.preventDefault();
        combo.disabled = true;
        try { const json = await send(combo.dataset.combo); setCount(json.count); toast(json.message, true); } catch (err) { toast(err.message); } finally { combo.disabled = false; }
    }
});

/* ---------- Newsletter: sent in the background, then the thank-you line ---------- */
document.addEventListener('submit', async (e) => {
    const form = e.target.closest('[data-newsletter]');
    if (!form) return;
    e.preventDefault();
    try {
        await send(form.action, new FormData(form));
        form.hidden = true;
        const done = form.parentElement.querySelector('[data-newsletter-done]');
        if (done) { done.hidden = false; done.style.animation = 'aurPop .38s cubic-bezier(.2,.7,.2,1) both'; }
    } catch (err) { toast(err.message || B().dataset.msgError); }
});

/* ---------- Pointer effects (fine pointers only) ---------- */
function pointerFx() {
    if (still || !matchMedia('(pointer:fine)').matches) return;
    $$('[data-tilt]').forEach((el) => {
        el.addEventListener('mousemove', (e) => {
            const r = el.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
            el.style.transform = 'perspective(900px) rotateX(' + (-y * 6).toFixed(2) + 'deg) rotateY(' + (x * 8).toFixed(2) + 'deg)';
        });
        el.addEventListener('mouseleave', () => { el.style.transform = ''; });
    });
    $$('[data-magnet]').forEach((el) => {
        el.addEventListener('mousemove', (e) => {
            const r = el.getBoundingClientRect();
            el.style.transform = 'translate(' + ((e.clientX - r.left - r.width / 2) * 0.2).toFixed(1) + 'px,' + ((e.clientY - r.top - r.height / 2) * 0.3).toFixed(1) + 'px)';
        });
        el.addEventListener('mouseleave', () => { el.style.transform = ''; });
    });
    const par = $$('[data-parallax]');
    if (!par.length) return;
    let ticking = false;
    const move = () => {
        ticking = false;
        par.forEach((el) => {
            const r = el.parentElement.getBoundingClientRect();
            if (r.bottom < 0 || r.top > innerHeight) return;
            el.style.transform = 'translateY(' + ((r.top + r.height / 2 - innerHeight / 2) * -(+el.dataset.parallax)).toFixed(1) + 'px)';
        });
    };
    addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(move); } }, { passive: true });
    move();
}

$$('[data-hero]').forEach(hero);
$$('[data-rail-box]').forEach(rail);
$$('[data-rail-box]').forEach(tabs);
$$('[data-concerns]').forEach(concerns);
$$('[data-brands]').forEach(brands);
pointerFx();
