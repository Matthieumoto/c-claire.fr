// Filtres instantanés de /biens (le même formulaire fonctionne sans JS via ?type=…).
const form = document.querySelector('[data-filters]');
const grid = document.querySelector('[data-listing]');
if (form && grid) {
  const cards = [...grid.querySelectorAll('[data-pcard]')];
  const count = form.querySelector('[data-filters-count]');
  const empty = document.querySelector('[data-listing-empty]');
  const resets = document.querySelectorAll('[data-filters-reset]');
  const handoff = document.querySelector('[data-search-handoff]');
  const toggle = form.querySelector('[data-filters-toggle]');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const KEYS = ['type', 'commune', 'budget', 'surface', 'chambres', 'tri'];

  const read = () => {
    const fd = new FormData(form);
    return Object.fromEntries(KEYS.map((k) => [k, String(fd.get(k) || '')]));
  };

  const sorters = {
    recent: (a, b) => b.dataset.date - a.dataset.date,
    'prix-asc': (a, b) => a.dataset.prix - b.dataset.prix,
    'prix-desc': (a, b) => b.dataset.prix - a.dataset.prix,
    surface: (a, b) => b.dataset.surface - a.dataset.surface,
  };

  const apply = () => {
    const q = read();
    let n = 0;
    const run = () => {
      cards.forEach((c) => {
        const ok = (!q.type || c.dataset.type === q.type)
          && (!q.commune || c.dataset.commune === q.commune)
          && (!q.budget || Number(c.dataset.prix) <= Number(q.budget))
          && (!q.surface || Number(c.dataset.surface) >= Number(q.surface))
          && (!q.chambres || Number(c.dataset.chambres) >= Number(q.chambres));
        c.classList.toggle('is-filtered', !ok);
        if (ok) n++;
      });
      const sorted = [...cards].sort(sorters[q.tri] || sorters.recent);
      sorted.forEach((c) => grid.append(c));
      // Décalage d'une carte sur deux, calculé sur les cartes visibles (les masquées faussent nth-child).
      sorted.filter((c) => !c.classList.contains('is-filtered')).forEach((c, i) => c.classList.toggle('is-offset', i % 2 === 1));
      count.innerHTML = `<strong>${n}</strong> bien${n > 1 ? 's' : ''}`;
      empty.hidden = n > 0;
    };
    if (document.startViewTransition && !reduce) document.startViewTransition(run); else run();

    const active = KEYS.filter((k) => k !== 'tri' && q[k]).length;
    resets.forEach((r) => { if (r.closest('[data-filters]')) r.hidden = !active; });
    if (toggle) toggle.querySelector('span').textContent = active ? `Filtrer (${active})` : 'Filtrer';
    const params = new URLSearchParams(Object.entries(q).filter(([k, v]) => v && !(k === 'tri' && v === 'recent')));
    history.replaceState(null, '', params.toString() ? `/biens?${params}` : '/biens');
    if (handoff) {
      const h = new URLSearchParams({ projet: 'acheter' });
      if (q.type) h.set('typeBien', q.type);
      if (q.budget) h.set('budget', q.budget);
      if (q.surface) h.set('surfaceMin', q.surface);
      if (q.chambres) h.set('chambresMin', q.chambres);
      if (q.commune) h.set('communes', form.querySelector(`#f-commune option[value="${q.commune}"]`)?.textContent || '');
      handoff.href = `/contact?${h}#questionnaire`;
    }
  };

  form.addEventListener('change', apply);
  form.addEventListener('submit', (e) => { e.preventDefault(); apply(); });
  resets.forEach((r) => r.addEventListener('click', (e) => {
    e.preventDefault();
    form.reset();
    form.querySelectorAll('select').forEach((s) => (s.value = s.name === 'tri' ? 'recent' : ''));
    form.querySelector('input[name=chambres][value=""]').checked = true;
    apply();
    form.querySelector('select')?.focus();
  }));
  toggle?.addEventListener('click', () => {
    const open = form.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
  });
}
