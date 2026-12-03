/* Aurelle — the design's motion (its script's fx()): sections rising into view, marquees,
   floating and glowing shapes, countdowns, the pointer ring. Switched off for visitors who ask
   for reduced motion. */
import { $, $$ } from './core.js';

const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
const anim = (sel, a) => $$(sel + ':not([data-fx])').forEach((el) => { el.setAttribute('data-fx', '1'); el.style.animation = a; });

function run() {
    if (still) return;
    const io = 'IntersectionObserver' in window ? new IntersectionObserver((es) => es.forEach((e) => {
        if (e.isIntersecting) { e.target.style.opacity = ''; e.target.style.transform = ''; io.unobserve(e.target); }
    }), { threshold: 0.06, rootMargin: '0px 0px -30px 0px' }) : null;
    $$('[data-reveal]:not([data-rv])').forEach((el) => {
        el.setAttribute('data-rv', '1');
        if (!io || el.getBoundingClientRect().top < innerHeight * 1.05) return;
        const d = +(el.getAttribute('data-reveal-delay') || 0);
        el.style.opacity = '0';
        el.style.transform = 'translateY(36px)';
        el.style.transition = 'opacity 1s cubic-bezier(.2,.7,.2,1) ' + d + 'ms, transform 1s cubic-bezier(.2,.7,.2,1) ' + d + 'ms';
        io.observe(el);
    });
    $$('[data-intro]:not([data-fx])').forEach((el) => { el.setAttribute('data-fx', '1'); el.style.animation = 'aurIntro 1.1s cubic-bezier(.2,.7,.2,1) ' + (+el.getAttribute('data-intro') * 130) + 'ms both'; });
    anim('[data-pop]', 'aurPop .38s cubic-bezier(.2,.7,.2,1) both');
    anim('[data-marquee]', 'aurMarquee 42s linear infinite');
    anim('[data-kenburns]', 'aurKen 20s ease-in-out infinite alternate');
    anim('[data-float]', 'aurFloat 4.5s ease-in-out infinite alternate');
    anim('[data-pulse]', 'aurPulse 1.6s ease-in-out infinite');
    anim('[data-spin]', 'aurSpin 18s linear infinite');
    anim('[data-marquee-r]', 'aurMarqueeR 55s linear infinite');
    anim('[data-bmq]', 'aurMarquee 34s linear infinite');
    anim('[data-bmq-r]', 'aurMarqueeR 40s linear infinite');
    anim('[data-bmq2]', 'aurMarquee 46s linear infinite');
    $$('[data-bubble]:not([data-fx])').forEach((el) => { el.setAttribute('data-fx', '1'); const i = +el.getAttribute('data-bubble'); el.style.animation = 'aurRise ' + (11 + (i % 4) * 3) + 's linear ' + (i * 1.4) + 's infinite'; });
    anim('[data-shine]', 'aurShine 5s ease-in-out infinite');
    anim('[data-glow]', 'aurGlow 12s ease-in-out infinite alternate');
}

// Countdowns: data-cd="<end time, ISO>" on the box; [data-cd-d|h|m|s] inside get two digits.
function tick() {
    $$('[data-cd]').forEach((box) => {
        const end = Date.parse(box.dataset.cd);
        if (Number.isNaN(end)) return;
        let t = Math.max(0, Math.floor((end - Date.now()) / 1000));
        const p = (n) => String(n).padStart(2, '0');
        const set = (k, v) => $$('[data-cd-' + k + ']', box).forEach((el) => { el.textContent = p(v); });
        set('d', Math.floor(t / 86400)); set('h', Math.floor((t % 86400) / 3600)); set('m', Math.floor((t % 3600) / 60)); set('s', t % 60);
    });
}

// The pointer ring (fine pointers only), as in the design.
function pointer() {
    if (still || !matchMedia('(pointer:fine)').matches) return;
    const ring = $('.sidebar__div-351');
    const dot = $('.sidebar__div-352');
    if (!ring || !dot) return;
    let tx = 0, ty = 0, cx = 0, cy = 0, seen = false;
    addEventListener('mousemove', (e) => {
        tx = e.clientX; ty = e.clientY;
        if (!seen) { seen = true; cx = tx; cy = ty; ring.style.opacity = '1'; dot.style.opacity = '1'; }
        dot.style.transform = 'translate(' + tx + 'px,' + ty + 'px)';
        const grow = !!e.target.closest('a,button,[role=button],input,select,label');
        ring.style.width = ring.style.height = grow ? '54px' : '36px';
        ring.style.margin = grow ? '-27px 0 0 -27px' : '-18px 0 0 -18px';
    }, { passive: true });
    const loop = () => { cx += (tx - cx) * 0.18; cy += (ty - cy) * 0.18; ring.style.transform = 'translate(' + cx + 'px,' + cy + 'px)'; requestAnimationFrame(loop); };
    loop();
}

export function initFx() { run(); tick(); setInterval(tick, 1000); pointer(); }
export { run as refreshFx };
