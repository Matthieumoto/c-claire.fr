// Questionnaire par étapes (amélioration progressive du formulaire HTML).
// Sans JS : un formulaire classique, validé côté serveur. Avec JS : étapes, validation
// instantanée, brouillon conservé, envoi asynchrone avec états chargement / succès / erreur.

const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const PHONE = '06 15 08 84 74';

const MSG = {
  projet: 'Choisissez votre projet.',
  typeBien: 'Choisissez le type de bien.',
  commune: 'Indiquez la commune du bien.',
  communes: 'Indiquez au moins une commune ou un secteur.',
  echeance: 'Choisissez une échéance.',
  prenom: 'Indiquez votre prénom.',
  nom: 'Indiquez votre nom.',
  email: 'Indiquez votre adresse e-mail.',
  emailBad: 'Cette adresse e-mail ne semble pas valide (exemple : prenom.nom@exemple.fr).',
  phoneBad: 'Ce numéro ne semble pas valide (exemple : 06 12 34 56 78).',
  phoneNeeded: 'Indiquez un numéro pour que Claire puisse vous rappeler.',
  message: 'Dites en quelques mots ce que vous souhaitez.',
  question: 'Écrivez votre question.',
  postal: 'Le code postal doit comporter 5 chiffres.',
};
const RANGES = {
  surface: [5, 10000, 'Surface : indiquez un nombre entre 5 et 10 000 m².'],
  pieces: [1, 50, 'Pièces : indiquez un nombre entre 1 et 50.'],
  chambres: [0, 30, 'Chambres : indiquez un nombre entre 0 et 30.'],
  terrain: [0, 1000000, 'Terrain : indiquez une surface en m².'],
  budget: [10000, 10000000, 'Budget : indiquez un montant entre 10 000 et 10 000 000 €.'],
  surfaceMin: [5, 10000, 'Surface minimale : indiquez un nombre entre 5 et 10 000 m².'],
  chambresMin: [0, 30, 'Chambres : indiquez un nombre entre 0 et 30.'],
};

const num = (v) => Number(String(v).replace(/[\s  €m²]/g, '').replace(',', '.'));

class Wizard {
  constructor(form) {
    this.form = form;
    this.single = form.hasAttribute('data-single');
    this.done = form.nextElementSibling?.matches('[data-wizard-done]') ? form.nextElementSibling : null;
    this.steps = $$('.step', form);
    this.errorBox = $('[data-wizard-error]', form);
    this.submitBtn = $('[data-submit]', form);
    this.key = 'cc-brouillon:' + (form.dataset.origin || location.pathname);
    form.noValidate = true;
    form.classList.add('is-enhanced');
    this.restoreDraft();
    this.bind();
    if (this.single) {
      this.syncConditional();
      return;
    }
    this.head = $('[data-wizard-head]', form);
    this.head.hidden = false;
    this.prevBtn = $('[data-prev]', form);
    this.nextBtn = $('[data-next]', form);
    const hasServerErrors = !!$('[data-server-errors]', form);
    this.index = 0;
    if (form.dataset.preset && this.value('projet') === form.dataset.preset && !hasServerErrors) this.index = 1;
    if (hasServerErrors) {
      const firstBad = $('[aria-invalid="true"]', form);
      const step = firstBad?.closest('.step');
      if (step) this.index = Math.max(0, this.active().indexOf(step));
    }
    this.show(false);
  }

  value(name) {
    const els = this.form.elements[name];
    if (!els) return '';
    if (els instanceof RadioNodeList) return els.value;
    if (els.type === 'checkbox') return els.checked ? els.value : '';
    return els.value.trim();
  }

  projet() { return this.value('projet'); }

  /** Étapes visibles pour le projet choisi. */
  active() {
    const p = this.projet();
    return this.steps.filter((s) => !s.dataset.when || (p && s.dataset.when.split(' ').includes(p)) || (!p && false));
  }

  bind() {
    const f = this.form;
    f.addEventListener('input', (e) => {
      this.saveDraft();
      // L'erreur disparaît dès que la saisie devient valide (pendant la frappe, pas au blur) :
      // sinon la mise en page bouge sous le doigt au moment d'appuyer sur « Envoyer ».
      const el = e.target;
      if (el.getAttribute('aria-invalid') === 'true' && !this.fieldError(el)) this.clearError(el.name);
    });
    f.addEventListener('change', (e) => {
      this.saveDraft();
      this.syncConditional();
      if (e.target.name === 'contactPrefere' || e.target.name === 'telephone') this.clearError('telephone');
      if (e.target.type === 'radio') this.clearError(e.target.name);
    });
    // Choix à la souris : passage automatique à l'étape suivante (jamais au clavier).
    f.addEventListener('click', (e) => {
      const input = e.target.closest('.choice')?.querySelector('input[type=radio]');
      if (!input || this.single || e.detail === 0) return;
      const step = input.closest('.step');
      const autos = ['projet', 'type', 'delai'];
      if (!autos.includes(step.dataset.step)) return;
      setTimeout(() => { if (input.checked && step === this.current()) this.next(); }, 260);
    });
    f.addEventListener('focusout', (e) => {
      const el = e.target;
      if (el.matches('input:not([type=radio]):not([type=checkbox]), textarea') && el.value.trim() !== '') this.validateField(el);
    });
    f.addEventListener('keydown', (e) => {
      if (this.single || e.key !== 'Enter' || e.target.matches('textarea, button')) return;
      if (this.current() !== this.active().at(-1)) { e.preventDefault(); this.next(); }
    });
    $('[data-next]', f)?.addEventListener('click', () => this.next());
    $('[data-prev]', f)?.addEventListener('click', () => this.prev());
    f.addEventListener('submit', (e) => { e.preventDefault(); this.submit(); });
    const commune = $('[data-commune-input]', f);
    if (commune) {
      commune.addEventListener('focus', () => this.loadCommunes(commune), { once: true });
      commune.addEventListener('change', () => this.fillPostal(commune));
    }
    this.syncConditional();
  }

  current() { return this.active()[this.index]; }

  show(focus = true, back = false) {
    const list = this.active();
    this.index = Math.min(this.index, list.length - 1);
    this.steps.forEach((s) => (s.hidden = s !== list[this.index]));
    const isLast = this.index === list.length - 1;
    this.prevBtn.hidden = this.index === 0;
    this.nextBtn.hidden = isLast;
    this.submitBtn.hidden = !isLast;
    this.form.classList.toggle('is-back', back);
    const total = this.projet() ? list.length : 6;
    $('[data-step-index]', this.form).textContent = this.index + 1;
    $('[data-step-total]', this.form).textContent = total;
    $('[data-progress]', this.form).style.setProperty('--p', (this.index + 1) / total);
    const step = list[this.index];
    $('[data-step-status]', this.form).textContent = `Étape ${this.index + 1} sur ${total} : ${step.dataset.label || ''}`;
    const legend = $('.step__title', step);
    if (step.dataset.step === 'type' && legend.dataset.legendAcheter) {
      legend.dataset.legendDefault ||= legend.textContent;
      legend.textContent = this.projet() === 'acheter' ? legend.dataset.legendAcheter : legend.dataset.legendDefault;
    }
    if (focus) {
      legend.focus({ preventScroll: true });
      const top = this.form.getBoundingClientRect().top;
      if (top < 0 || top > innerHeight * 0.6) this.form.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
    }
  }

  next() {
    if (!this.validateStep(this.current())) return;
    if (this.index < this.active().length - 1) { this.index++; this.show(true); }
  }

  prev() {
    if (this.index > 0) { this.index--; this.show(true, true); }
  }

  /** Champs dépendants : terrain selon le type, message requis, téléphone requis. */
  syncConditional() {
    const p = this.projet();
    const type = this.value('typeBien');
    $$('[data-show-types]', this.form).forEach((el) => {
      el.hidden = !!type && !el.dataset.showTypes.split(' ').includes(type);
    });
    const msgOpt = $('[data-message-opt]', this.form);
    if (msgOpt) msgOpt.hidden = ['autre', 'question'].includes(p);
    const contact = $('[data-contact-auto]', this.form);
    if (contact) contact.value = this.value('telephone') ? 'telephone' : 'email';
  }

  isRequired(el) {
    if (el.required) return true;
    const when = el.dataset.requiredWhen;
    return !!when && when.split(' ').includes(this.projet());
  }

  fieldError(el) {
    const name = el.name;
    const v = el.type === 'radio' ? this.value(name) : el.value.trim();
    if (!v) {
      if (name === 'telephone' && (this.value('contactPrefere') === 'telephone' || this.value('consentTel'))) return MSG.phoneNeeded;
      if (this.isRequired(el)) return name === 'message' && this.projet() === 'question' ? MSG.question : (MSG[name] || 'Ce champ est requis.');
      return null;
    }
    if (name === 'email' && !/^[^\s@,;]+@[^\s@,;]+\.[a-z]{2,}$/i.test(v)) return MSG.emailBad;
    if (name === 'telephone') {
      const d = v.replace(/[\s.\-()]/g, '');
      if (!/^(?:(?:\+33|0033)[1-9]\d{8}|0[1-9]\d{8}|\+\d{8,15})$/.test(d)) return MSG.phoneBad;
    }
    if (name === 'codePostal' && !/^\d{5}$/.test(v.replace(/\s/g, ''))) return MSG.postal;
    if (RANGES[name]) {
      const [min, max, msg] = RANGES[name];
      const n = num(v);
      if (!Number.isFinite(n) || n < min || n > max) return msg;
    }
    return null;
  }

  validateField(el) {
    const msg = this.fieldError(el);
    if (msg) this.setError(el.name, msg); else this.clearError(el.name);
    return !msg;
  }

  validateStep(step) {
    const seen = new Set();
    let first = null;
    $$('input, textarea, select', step).forEach((el) => {
      if (!el.name || el.type === 'hidden' || el.name === 'site_web' || seen.has(el.name) || el.closest('[hidden]')) return;
      seen.add(el.name);
      if (el.type === 'checkbox' && el.name !== 'consentTel') return;
      const target = el.name === 'consentTel' ? this.form.elements.telephone : el;
      if (!target) return;
      if (!this.validateField(target) && !first) first = target;
    });
    if (first) {
      const focusEl = first.type === 'radio' ? (this.form.elements[first.name][0] || first) : first;
      focusEl.focus();
      return false;
    }
    return true;
  }

  container(name) {
    const el = this.form.elements[name];
    const node = el instanceof RadioNodeList ? el[0] : el;
    return node?.type === 'radio' ? node.closest('.choices, .pills') : node;
  }

  setError(name, msg) {
    const box = this.container(name);
    if (!box) return;
    const isGroup = box.matches('.choices, .pills');
    const field = box.closest('.field') || box.parentElement;
    const id = `${this.form.dataset.origin?.replace(/\W/g, '') || 'f'}-${name}-err`;
    let p = isGroup
      ? (box.nextElementSibling?.classList.contains('field__error') ? box.nextElementSibling : null)
      : field.querySelector('.field__error');
    if (!p) {
      p = document.createElement('p');
      p.className = 'field__error';
      if (isGroup) box.insertAdjacentElement('afterend', p); else field.append(p);
    }
    p.id = id;
    p.dataset.for = name;
    p.textContent = msg;
    box.setAttribute('aria-invalid', 'true');
    const described = (box.getAttribute('aria-describedby') || '').split(' ').filter((x) => x && x !== id);
    box.setAttribute('aria-describedby', [...described, id].join(' '));
  }

  clearError(name) {
    const box = this.container(name);
    if (!box) return;
    box.removeAttribute('aria-invalid');
    if (box.matches('.choices, .pills')) {
      if (box.nextElementSibling?.classList.contains('field__error')) box.nextElementSibling.remove();
    } else {
      box.closest('.field')?.querySelectorAll('.field__error').forEach((p) => p.remove());
    }
  }

  data() {
    const out = {};
    new FormData(this.form).forEach((v, k) => { out[k] = typeof v === 'string' ? v : ''; });
    return out;
  }

  async token(refresh = false) {
    const input = this.form.elements._jeton;
    const ts = Number(atob((input.value.split('.')[0] || '').replace(/-/g, '+').replace(/_/g, '/')) || 0);
    if (refresh || !ts || Date.now() / 1000 - ts > 40 * 3600) {
      const r = await fetch('/api/jeton', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      input.value = (await r.json()).jeton;
    }
  }

  async submit(retry = true) {
    this.syncConditional();
    if (!this.single) {
      for (let i = 0; i < this.active().length; i++) {
        if (!this.validateStep(this.active()[i])) { this.index = i; this.show(false); return; }
      }
    } else if (!this.validateStep(this.steps[0])) return;
    this.errorBox.hidden = true;
    this.submitBtn.classList.add('is-loading');
    this.submitBtn.setAttribute('aria-disabled', 'true');
    $('span', this.submitBtn).dataset.label ||= $('span', this.submitBtn).textContent;
    $('span', this.submitBtn).textContent = 'Envoi en cours';
    try {
      await this.token();
      const res = await fetch('/api/demande', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(this.data()),
      });
      const json = await res.json().catch(() => ({}));
      if (res.ok && json.ok) return this.success(json.id);
      if (res.status === 400 && retry) { await this.token(true); return this.submit(false); }
      if (res.status === 422 && json.errors) {
        Object.entries(json.errors).forEach(([k, m]) => this.setError(k, m));
        const firstName = Object.keys(json.errors)[0];
        const step = this.container(firstName)?.closest('.step');
        if (!this.single && step) { this.index = Math.max(0, this.active().indexOf(step)); this.show(false); }
        this.fail(json.message || 'Quelques informations sont à corriger.', false);
        return;
      }
      this.fail(json.message || "Votre demande n'a pas pu être envoyée.");
    } catch {
      this.fail('Connexion impossible pour le moment. Vos réponses sont conservées : réessayez dans un instant.');
    } finally {
      this.submitBtn.classList.remove('is-loading');
      this.submitBtn.removeAttribute('aria-disabled');
      const span = $('span', this.submitBtn);
      if (span.dataset.label) span.textContent = span.dataset.label;
    }
  }

  fail(msg, withPhone = true) {
    this.errorBox.textContent = msg + (withPhone ? ` Vous pouvez aussi appeler Claire au ${PHONE}.` : '');
    this.errorBox.hidden = false;
  }

  success(id) {
    try { sessionStorage.removeItem(this.key); } catch {}
    this.form.hidden = true;
    if (this.done) {
      $('[data-done-id]', this.done).textContent = id;
      this.done.hidden = false;
      this.done.focus();
      this.done.scrollIntoView({ block: 'center', behavior: 'auto' });
    }
  }

  saveDraft() {
    try {
      const d = this.data();
      delete d._jeton; delete d.site_web;
      sessionStorage.setItem(this.key, JSON.stringify(d));
    } catch {}
  }

  restoreDraft() {
    if ($('[data-server-errors]', this.form)) return;
    let d;
    try { d = JSON.parse(sessionStorage.getItem(this.key) || 'null'); } catch { d = null; }
    if (!d) return;
    Object.entries(d).forEach(([k, v]) => {
      const el = this.form.elements[k];
      if (!el || ['_jeton', 'origine', 'bienRef', 'site_web'].includes(k)) return;
      if (el instanceof RadioNodeList) { [...el].forEach((r) => (r.checked = r.value === v)); return; }
      if (el.type === 'checkbox') el.checked = !!v;
      else if (el.type !== 'hidden') el.value = v;
    });
  }

  async loadCommunes(input) {
    const list = this.form.querySelector('[data-communes-list]');
    if (!list || list.childElementCount) return;
    try {
      const data = await (await fetch('/assets/data/communes-autour.json')).json();
      this.communes = data;
      const seen = new Set();
      list.append(...data.filter((c) => !seen.has(c.n) && seen.add(c.n)).map((c) => {
        const o = document.createElement('option');
        o.value = c.n;
        o.label = c.cp;
        return o;
      }));
    } catch {}
  }

  fillPostal(input) {
    const postal = this.form.querySelector('[data-postal-input]');
    if (!postal || postal.value || !this.communes) return;
    const matches = this.communes.filter((c) => c.n.toLowerCase() === input.value.trim().toLowerCase());
    if (matches.length === 1) postal.value = matches[0].cp;
  }
}

$$('[data-wizard]').forEach((f) => new Wizard(f));

// Boutons « Organiser une visite » / « Poser une question » d'une fiche.
document.addEventListener('click', (e) => {
  const a = e.target.closest('[data-preset-projet]');
  if (!a) return;
  const radio = document.querySelector(`[data-wizard] input[name="projet"][value="${a.dataset.presetProjet}"]`);
  if (radio) {
    radio.checked = true;
    radio.dispatchEvent(new Event('change', { bubbles: true }));
    setTimeout(() => document.querySelector('#b-prenom')?.focus({ preventScroll: true }), 500);
  }
});
