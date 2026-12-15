// c-claire.fr — comportements communs (module chargé sur toutes les pages, ~4 Ko compressé).
// Les modules lourds (questionnaire, galerie, filtres, carte 3D) sont chargés à la demande.

const root = document.documentElement;
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

/* ------------------------------------------------- Coordonnées (anti-collecte)
   L'e-mail et les téléphones sont des images : le lien mailto:/tel: n'existe pas dans le HTML,
   il est décodé ici au clic. Sans JavaScript, le lien mène au formulaire de contact. */
document.addEventListener('click', (e) => {
  const link = e.target.closest?.('[data-contact]');
  if (!link) return;
  try {
    const target = atob(link.dataset.contact);
    if (/^(mailto|tel):/.test(target)) { e.preventDefault(); location.href = target; }
  } catch { /* lien de repli : formulaire de contact */ }
});

/* ---------------------------------------------------------------- Header */
const header = $('[data-header]');
let lastY = scrollY;
let ticking = false;
function onScroll() {
  const y = scrollY;
  header?.classList.toggle('is-solid', y > 12);
  const menuOpen = root.classList.contains('menu-open');
  const hide = !menuOpen && y > 480 && y > lastY + 4;
  const show = y < lastY - 4 || y <= 480;
  if (hide) header?.classList.add('is-hidden');
  else if (show) header?.classList.remove('is-hidden');
  root.classList.toggle('header-visible', !header?.classList.contains('is-hidden'));
  lastY = y;
  ticking = false;
}
addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
onScroll();
// Le header revient quand le focus clavier y entre.
header?.addEventListener('focusin', () => header.classList.remove('is-hidden'));

/* ----------------------------------------------------------- Menu mobile */
const toggle = $('[data-menu-toggle]');
const menu = $('[data-menu]');
if (toggle && menu) {
  $$('li', menu).forEach((li, i) => li.style.setProperty('--i', i));
  const others = () => [$('main'), $('.site-footer'), $('[data-action-bar]')].filter(Boolean);
  const open = () => {
    menu.hidden = false;
    toggle.setAttribute('aria-expanded', 'true');
    $('.menu-toggle__label', toggle).textContent = 'Fermer';
    root.classList.add('menu-open');
    others().forEach((el) => (el.inert = true));
    requestAnimationFrame(() => requestAnimationFrame(() => menu.classList.add('is-open')));
    $('a', menu)?.focus({ preventScroll: true });
  };
  const close = (focus = true) => {
    menu.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
    $('.menu-toggle__label', toggle).textContent = 'Menu';
    root.classList.remove('menu-open');
    others().forEach((el) => (el.inert = false));
    menu.hidden = true;
    if (focus) toggle.focus();
  };
  toggle.addEventListener('click', () => (toggle.getAttribute('aria-expanded') === 'true' ? close() : open()));
  addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) close(); });
  matchMedia('(min-width: 1080px)').addEventListener('change', (m) => { if (m.matches && !menu.hidden) close(false); });
  menu.addEventListener('click', (e) => { if (e.target.closest('a')) close(false); });
}

/* ------------------------------------------------ Apparitions au défilement */
const revealables = $$('.reveal, .reveal-img');
if (!reduceMotion && 'IntersectionObserver' in window) {
  const io = new IntersectionObserver((entries) => {
    // Les éléments qui entrent ensemble se décalent légèrement.
    entries.filter((e) => e.isIntersecting).forEach((e, i) => {
      e.target.style.setProperty('--delay', `${Math.min(i, 6) * 70}ms`);
      e.target.classList.add('is-in');
      io.unobserve(e.target);
    });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
  revealables.forEach((el) => io.observe(el));
} else {
  revealables.forEach((el) => el.classList.add('is-in'));
}

/* ------------------------------------------- Compteurs (données réelles) */
const fmt = new Intl.NumberFormat('fr-FR');
$$('[data-count]').forEach((el) => {
  const target = Number(el.dataset.count);
  if (reduceMotion || !Number.isFinite(target)) return;
  const io = new IntersectionObserver(([e]) => {
    if (!e.isIntersecting) return;
    io.disconnect();
    const t0 = performance.now();
    const dur = 1400;
    const tick = (t) => {
      const p = Math.min(1, (t - t0) / dur);
      el.textContent = fmt.format(Math.round(target * (1 - Math.pow(1 - p, 4))));
      if (p < 1) requestAnimationFrame(tick);
    };
    el.textContent = '0';
    requestAnimationFrame(tick);
  }, { threshold: 0.6 });
  io.observe(el);
});

/* --------------------------- Survol directionnel des biens (souris uniquement) */
if (finePointer && !reduceMotion) {
  const side = (el, e) => {
    const r = el.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width - 0.5;
    const y = (e.clientY - r.top) / r.height - 0.5;
    return Math.abs(x) > Math.abs(y) ? (x < 0 ? ['-101%', '0'] : ['101%', '0']) : (y < 0 ? ['0', '-101%'] : ['0', '101%']);
  };
  document.addEventListener('pointerover', (e) => {
    const media = e.target.closest?.('[data-dir-hover]');
    if (!media || media.contains(e.relatedTarget)) return;
    const label = $('.pcard__hover', media);
    if (!label) return;
    const [hx, hy] = side(media, e);
    label.style.transition = 'none';
    label.style.setProperty('--hx', hx);
    label.style.setProperty('--hy', hy);
    label.getBoundingClientRect();
    label.style.transition = '';
  });
  document.addEventListener('pointerout', (e) => {
    const media = e.target.closest?.('[data-dir-hover]');
    if (!media || media.contains(e.relatedTarget)) return;
    const label = $('.pcard__hover', media);
    if (!label) return;
    const [hx, hy] = side(media, e);
    label.style.setProperty('--hx', hx);
    label.style.setProperty('--hy', hy);
  });
}

/* ------------------------------------------------ Barre d'action mobile */
const bar = $('[data-action-bar]') || $('[data-bien-bar]');
if (bar) {
  const trigger = $('.hero, .page-hero, .bien-top, .claire-hero');
  const footer = $('.site-footer');
  let pastHero = !trigger;
  let footerVisible = false;
  let typing = false;
  // La barre s'efface quand un formulaire est à l'écran : elle ferait doublon
  // et pourrait glisser sous le doigt au moment d'appuyer sur « Envoyer ».
  const forms = new Set();
  const update = () => bar.classList.toggle('is-visible', pastHero && !footerVisible && !typing && forms.size === 0);
  if (trigger) new IntersectionObserver(([e]) => { pastHero = !e.isIntersecting; update(); }).observe(trigger);
  if (footer) new IntersectionObserver(([e]) => { footerVisible = e.isIntersecting; update(); }).observe(footer);
  const fio = new IntersectionObserver((entries) => {
    entries.forEach((e) => (e.isIntersecting ? forms.add(e.target) : forms.delete(e.target)));
    update();
  });
  $$('[data-wizard], [data-wizard-done]').forEach((f) => fio.observe(f));
  document.addEventListener('focusin', (e) => { typing = e.target.matches('input, textarea, select'); update(); });
  document.addEventListener('focusout', () => { typing = false; setTimeout(update, 50); });
}

/* ---------------------- Transition liste → fiche : la photo se transforme */
addEventListener('pageswap', (e) => {
  if (!e.viewTransition || !e.activation?.entry?.url) return;
  const to = new URL(e.activation.entry.url);
  if (!to.pathname.startsWith('/biens/')) return;
  const link = $$('.pcard__link').find((a) => new URL(a.href).pathname === to.pathname);
  const img = link && $('.pcard__img, .pcard__media img', link);
  if (img) {
    img.style.viewTransitionName = 'bien-photo';
    e.viewTransition.finished.finally(() => (img.style.viewTransitionName = ''));
  }
});

/* --------------------------------- Liens communes liste ↔ carte (survol) */
function linkCommunes() {
  const list = $('[data-commune-list]');
  if (!list) return;
  const labels = (slug) => $$(`.tlabel[data-commune="${slug}"]`);
  const set = (slug, on) => {
    labels(slug).forEach((l) => l.classList.toggle('is-active', on));
    $$(`[data-commune-list] [data-commune="${slug}"]`).forEach((l) => l.classList.toggle('is-active', on));
  };
  ['pointerover', 'focusin'].forEach((t) => list.addEventListener(t, (e) => { const it = e.target.closest('[data-commune]'); if (it) set(it.dataset.commune, true); }));
  ['pointerout', 'focusout'].forEach((t) => list.addEventListener(t, (e) => { const it = e.target.closest('[data-commune]'); if (it) set(it.dataset.commune, false); }));
  $$('.tlabel').forEach((l) => {
    l.addEventListener('pointerenter', () => set(l.dataset.commune, true));
    l.addEventListener('pointerleave', () => set(l.dataset.commune, false));
  });
}
linkCommunes();

/* ------------------------------------------- Infobulles des graphiques */
$$('[data-chart]').forEach((chart) => {
  const tip = $('.hist__tip', chart);
  const plot = $('.hist__plot', chart);
  if (!tip || !plot) return;
  plot.addEventListener('pointermove', (e) => {
    const slot = e.target.closest('[data-tip]');
    if (!slot) { tip.hidden = true; return; }
    const r = plot.getBoundingClientRect();
    const s = slot.getBoundingClientRect();
    tip.textContent = slot.dataset.tip;
    tip.hidden = false;
    tip.style.left = `${Math.min(Math.max(s.left + s.width / 2 - r.left, 70), r.width - 70)}px`;
    tip.style.top = `${$('.hist__bar', slot).getBoundingClientRect().top - r.top}px`;
  });
  plot.addEventListener('pointerleave', () => (tip.hidden = true));
});

/* ------------------- Contenus tiers (YouTube, visite virtuelle) : sur clic */
document.addEventListener('click', (e) => {
  const btn = e.target.closest('[data-embed-load]');
  if (!btn) return;
  const box = btn.closest('[data-embed]');
  const iframe = document.createElement('iframe');
  iframe.src = box.dataset.embed;
  iframe.title = box.dataset.title || 'Contenu intégré';
  iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen; accelerometer; gyroscope; xr-spatial-tracking';
  iframe.allowFullscreen = true;
  iframe.loading = 'lazy';
  iframe.referrerPolicy = 'strict-origin-when-cross-origin';
  $('.embed__facade', box)?.remove();
  box.append(iframe);
  iframe.focus?.();
});

/* ------------------------------------------- Film promo : lecture auto, muette, à l'écran */
// Démarre quand la vidéo est bien visible, se met en pause quand elle sort de l'écran.
// Dès que le visiteur touche aux contrôles (pause, son, position), on lui rend la main.
(() => {
  const v = $('video[data-autoplay]');
  if (!v || reduceMotion || navigator.connection?.saveData) return;
  let manual = false;
  const user = () => { manual = true; };
  v.addEventListener('pointerdown', user);
  v.addEventListener('keydown', user);
  v.addEventListener('volumechange', () => { if (!v.muted) manual = true; });
  new IntersectionObserver(([e]) => {
    if (e.isIntersecting) { if (!manual) v.play().catch(() => {}); }
    else if (!v.paused) v.pause();
  }, { threshold: 0.6 }).observe(v);
})();

/* -------------------------------------------- Modules chargés à la demande */
if ($('[data-wizard]')) import('./wizard.js');
if ($('[data-filters]')) import('./filters.js');
if ($('[data-gallery]')) import('./gallery.js');

const terr = $('[data-territory]');
if (terr) {
  const can3d = () => {
    if (reduceMotion || !finePointer || innerWidth < 960) return false;
    const c = navigator.connection;
    if (c && (c.saveData || /2g/.test(c.effectiveType || ''))) return false;
    if (navigator.deviceMemory && navigator.deviceMemory < 4) return false;
    if (navigator.hardwareConcurrency && navigator.hardwareConcurrency < 4) return false;
    return true;
  };
  if (can3d()) {
    const io = new IntersectionObserver(([e]) => {
      if (!e.isIntersecting) return;
      io.disconnect();
      import('./territory.js').then((m) => m.mount(terr)).catch(() => {});
    }, { rootMargin: '400px 0px' });
    io.observe(terr);
  }
}
