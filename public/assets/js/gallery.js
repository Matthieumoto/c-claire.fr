// Visionneuse plein écran des photos d'un bien : clavier, balayage, vignettes,
// curseur contextuel (souris uniquement) qui indique la photo précédente / suivante.
const root = document.querySelector('[data-gallery]');
const data = root && JSON.parse(root.querySelector('[data-gallery-images]')?.textContent || '[]');

if (root && data.length) {
  const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
  let index = 0;
  let opener = null;

  const dlg = document.createElement('dialog');
  dlg.className = 'lightbox';
  dlg.setAttribute('aria-label', 'Photos du bien');
  dlg.innerHTML = `
    <div class="lightbox__top">
      <p class="lightbox__count" aria-live="polite"></p>
      <button class="lightbox__close" type="button"><span>Fermer</span>
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
    </div>
    <div class="lightbox__stage">
      <img alt="" decoding="async">
      <button class="lightbox__nav lightbox__nav--prev" type="button" aria-label="Photo précédente"></button>
      <button class="lightbox__nav lightbox__nav--next" type="button" aria-label="Photo suivante"></button>
    </div>
    <div class="lightbox__thumbs" role="group" aria-label="Vignettes"></div>`;
  document.body.append(dlg);

  const img = dlg.querySelector('.lightbox__stage img');
  const countEl = dlg.querySelector('.lightbox__count');
  const thumbs = dlg.querySelector('.lightbox__thumbs');
  const stage = dlg.querySelector('.lightbox__stage');

  data.forEach((d, i) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.setAttribute('aria-label', `Photo ${i + 1}`);
    const t = document.createElement('img');
    t.src = d.thumb;
    t.alt = '';
    t.loading = 'lazy';
    b.append(t);
    b.addEventListener('click', () => go(i));
    thumbs.append(b);
  });

  const preload = (i) => { const p = new Image(); p.src = data[(i + data.length) % data.length].src; };

  function go(i, dir = 0) {
    index = (i + data.length) % data.length;
    const d = data[index];
    const swap = () => {
      img.src = d.src;
      img.alt = d.alt;
      img.classList.remove('is-leaving');
    };
    if (dir && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      img.style.setProperty('--dir', `${dir * -24}px`);
      img.classList.add('is-leaving');
      setTimeout(swap, 160);
    } else swap();
    countEl.textContent = `${index + 1} / ${data.length}`;
    [...thumbs.children].forEach((t, k) => t.setAttribute('aria-current', String(k === index)));
    thumbs.children[index]?.scrollIntoView({ block: 'nearest', inline: 'center' });
    preload(index + 1);
    preload(index - 1);
  }

  function open(i) {
    opener = document.activeElement;
    go(i);
    dlg.showModal();
    document.documentElement.style.overflow = 'hidden';
    dlg.querySelector('.lightbox__close').focus();
  }

  dlg.addEventListener('close', () => {
    document.documentElement.style.overflow = '';
    cursor?.classList.remove('is-on');
    opener?.focus?.();
  });
  dlg.querySelector('.lightbox__close').addEventListener('click', () => dlg.close());
  dlg.querySelector('.lightbox__nav--prev').addEventListener('click', () => go(index - 1, -1));
  dlg.querySelector('.lightbox__nav--next').addEventListener('click', () => go(index + 1, 1));
  dlg.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); go(index + 1, 1); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(index - 1, -1); }
    if (e.key === 'Home') { e.preventDefault(); go(0); }
    if (e.key === 'End') { e.preventDefault(); go(data.length - 1); }
  });

  // Balayage tactile
  let x0 = null;
  stage.addEventListener('pointerdown', (e) => { if (e.pointerType !== 'mouse') x0 = e.clientX; });
  stage.addEventListener('pointerup', (e) => {
    if (x0 === null) return;
    const dx = e.clientX - x0;
    x0 = null;
    if (Math.abs(dx) > 50) go(index + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1);
  });

  // Curseur contextuel (souris)
  let cursor = null;
  if (fine) {
    cursor = document.createElement('div');
    cursor.className = 'cursor-label';
    cursor.setAttribute('aria-hidden', 'true');
    dlg.append(cursor);
    stage.classList.add('has-cursor-label');
    stage.addEventListener('pointermove', (e) => {
      const r = stage.getBoundingClientRect();
      cursor.textContent = e.clientX < r.left + r.width / 2 ? '← Précédente' : 'Suivante →';
      cursor.style.setProperty('--cx', `${e.clientX}px`);
      cursor.style.setProperty('--cy', `${e.clientY}px`);
      cursor.classList.add('is-on');
    });
    stage.addEventListener('pointerleave', () => cursor.classList.remove('is-on'));
  }

  root.addEventListener('click', (e) => {
    const t = e.target.closest('[data-gallery-open]');
    if (!t) return;
    e.preventDefault();
    open(Number(t.dataset.galleryOpen) || 0);
  });
}
