import 'bootstrap/js/dist/collapse';
import { registerPwa } from './foundation/pwa.js';
import { createTheme } from './foundation/theme.js';

const root = document.documentElement;
root.classList.add('js');
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const admin = document.body.classList.contains('admin');
const editing = document.body.classList.contains('editing');   // page editor: public look, no visitor effects

// ---------- PWA (public site only — admin is not installable). Foundation module.
if (!admin && !editing) {
  const pwa = registerPwa({
    url: '/sw.js',
    scope: '/',
    onUpdate: (update) => {
      document.getElementById('pwa-update-banner')?.removeAttribute('hidden');
      document.getElementById('pwa-reload-btn')?.addEventListener('click', update, { once: true });
    },
  });
  const installBtn = document.getElementById('pwa-install-btn');
  pwa.onInstallable((can) => installBtn?.toggleAttribute('hidden', !can));
  installBtn?.addEventListener('click', () => pwa.install());
}

// ---------- Theme (Foundation module). The site default comes from <html data-theme-mode>.
const theme = createTheme({ storageKey: 'p001.theme', initial: root.dataset.themeMode || 'auto' });
theme.apply();
document.querySelector('[data-theme-toggle]')?.addEventListener('click', () => theme.toggle());

// ---------- Confirm + loading state on forms
document.querySelectorAll('form[data-confirm]').forEach((f) =>
  f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
document.addEventListener('submit', (e) => {
  if (e.defaultPrevented) return;
  const b = e.target.querySelector?.('button:not([type=button]), input[type=submit]');
  if (b && !b.classList.contains('btn-outline-danger')) setTimeout(() => b.classList.add('is-loading'), 0);
});

// ---------- Count-up (admin tiles + public stats)
function countUp(el, to, pre = '', post = '') {
  if (reduce || !isFinite(to)) return;
  const dur = 1100, t0 = performance.now();
  const step = (t) => {
    const p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 4);
    el.textContent = pre + Math.round(to * e).toLocaleString('en-US') + post;
    if (p < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}

if (admin) {
  // sidebar (mobile)
  const close = () => document.body.classList.remove('side-open');
  document.querySelectorAll('[data-side-toggle]').forEach((b) => b.addEventListener('click', () => document.body.classList.toggle('side-open')));
  document.querySelector('[data-side-close]')?.addEventListener('click', close);
  document.querySelectorAll('.a-side a').forEach((a) => a.addEventListener('click', close));
  addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

  document.querySelectorAll('[data-count]').forEach((el) => countUp(el, parseFloat(el.dataset.count), '', el.dataset.countSuffix || ''));

  // live filter for product cards
  const q = document.querySelector('[data-filter]');
  if (q) {
    const items = [...document.querySelectorAll('[data-filter-item]')];
    const none = document.querySelector('[data-filter-empty]');
    q.addEventListener('input', () => {
      const v = q.value.trim().toLowerCase();
      let n = 0;
      items.forEach((it) => { const hit = !v || it.dataset.filterItem.includes(v); it.hidden = !hit; if (hit) n++; });
      if (none) none.hidden = n > 0;
    });
  }

  // flash message -> toast
  const fl = document.querySelector('[data-flash]');
  if (fl) {
    const t = document.createElement('div');
    t.className = 'a-toast ' + (fl.dataset.type || 'success');
    t.setAttribute('role', 'status');
    const ok = (fl.dataset.type || 'success') === 'success';
    t.innerHTML = '<span class="t-ic"><svg class="ic" aria-hidden="true"><use href="#i-' + (ok ? 'check' : 'alert') + '"/></svg></span><span></span>';
    t.lastChild.textContent = fl.textContent.trim();
    document.body.appendChild(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 450); }, 4600);
  }
} else if (editing) {
  editor();
} else {
  // ---------- Public site
  const nav = document.querySelector('.site-nav');
  const bar = document.createElement('div');
  bar.className = 'scroll-progress';
  bar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(bar);
  let tick = false;
  const onScroll = () => {
    if (tick) return;
    tick = true;
    requestAnimationFrame(() => {
      const h = document.documentElement.scrollHeight - innerHeight;
      bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, scrollY / h) : 0) + ')';
      nav?.classList.toggle('scrolled', scrollY > 8);
      tick = false;
    });
  };
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // images fade in when they finish loading
  document.querySelectorAll('img[loading="lazy"]').forEach((img) => {
    if (img.complete) return;
    img.classList.add('img-wait');
    const done = () => img.classList.remove('img-wait');
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
  });

  // stat numbers: count up when revealed
  const stat = (el) => {
    const m = el.textContent.trim().match(/^(\D*?)(\d[\d,]*)(\D*)$/);
    if (m && !/[\/:]/.test(m[3])) countUp(el, parseFloat(m[2].replace(/,/g, '')), m[1], m[3]);
  };

  // scroll reveal
  const sel = '.section-title, .section-head, .stat, .feature, .item-card, .quote, .faq details, .gallery a, .contact-list li, .cta-box, .form-card, .hours, .ph-img, .detail > *, .crumbs, .cat-chips, .empty';
  const els = [...document.querySelectorAll(sel.split(',').map((s) => '.site main ' + s.trim()).join(', '))];
  if (!reduce && 'IntersectionObserver' in window) {
    const seen = new Map();
    els.forEach((el) => {
      const p = el.parentElement;
      const i = seen.get(p) || 0;
      seen.set(p, i + 1);
      el.style.setProperty('--d', Math.min(i, 8) * 70 + 'ms');
      el.classList.add('reveal');
    });
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        en.target.classList.add('in');
        if (en.target.matches('.stat')) stat(en.target.querySelector('.stat-num'));
        io.unobserve(en.target);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    els.forEach((el) => io.observe(el));
  }

  // smooth FAQ open/close
  document.querySelectorAll('.faq details').forEach((d) => {
    const s = d.querySelector('summary');
    s?.addEventListener('click', (e) => {
      if (reduce || !d.animate) return;
      e.preventDefault();
      const open = d.open;
      const start = d.offsetHeight;
      if (!open) d.open = true;
      const end = open ? s.offsetHeight + 2 : d.scrollHeight;
      d.style.overflow = 'hidden';
      const a = d.animate({ height: [start + 'px', end + 'px'] }, { duration: 320, easing: 'cubic-bezier(.2,.8,.2,1)' });
      a.onfinish = () => { if (open) d.open = false; d.style.overflow = ''; };
    });
  });
}

// ---------- Page editor: select a block, and the "add element" dialog.
function editor() {
  const select = (block) => document.querySelectorAll('.ed-block').forEach((b) => b.classList.toggle('is-selected', b === block));
  document.querySelectorAll('[data-select]').forEach((b) => b.addEventListener('click', () => {
    const block = b.closest('.ed-block');
    select(block.classList.contains('is-selected') ? null : block);
  }));
  // The block whose panel is open: bring it above the panel once the page has its final height.
  window.addEventListener('load', () => document.querySelector('.ed-panel') && document.querySelector('.ed-block.is-selected')?.scrollIntoView({ block: 'start', behavior: 'instant' }));
  const target = location.hash && document.querySelector('.ed-block' + location.hash.replace(/[^#\w-]/g, ''));
  if (target) { select(target); window.addEventListener('load', () => target.scrollIntoView({ block: 'center', behavior: 'instant' })); }

  const dialog = document.getElementById('ed-add');
  const form = document.getElementById('ed-add-form');
  const back = dialog.querySelector('[data-back]');
  const show = (group) => {
    dialog.querySelector('[data-home]').hidden = !!group;
    dialog.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== group; });
    back.hidden = !group;
    dialog.scrollTop = 0;
  };
  document.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => {
    form.after.value = b.dataset.add;
    show('');
    dialog.showModal();
  }));
  dialog.querySelectorAll('[data-group]').forEach((b) => b.addEventListener('click', () => show(b.dataset.group)));
  back.addEventListener('click', () => show(''));
  dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
}
