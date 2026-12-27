/* Client success stories page: category tabs, and a card opens its full story in a dialog (/success-stories#slug opens it too). */
(() => {
  const $$ = (s, root = document) => Array.from(root.querySelectorAll(s));
  const sec = document.querySelector('[data-stories]');
  if (!sec) return;

  /* tabs */
  const cards = $$('.scard', sec);
  const desc = sec.querySelector('[data-sdesc]');
  const empty = sec.querySelector('[data-sempty]');
  $$('[data-sfilter]', sec).forEach((b) => b.addEventListener('click', () => {
    const cat = b.dataset.sfilter;
    $$('[data-sfilter]', sec).forEach((o) => { o.classList.toggle('is-on', o === b); o.setAttribute('aria-pressed', String(o === b)); });
    let shown = 0;
    cards.forEach((c) => { const on = cat === 'all' || c.dataset.cat === cat; c.classList.toggle('is-out', !on); if (on) shown += 1; });
    if (desc) { desc.textContent = b.dataset.desc || ''; desc.hidden = !b.dataset.desc; }
    if (empty) empty.hidden = shown > 0;
  }));

  /* story dialogs */
  const dialogs = new Map($$('dialog[data-story]').map((d) => [d.dataset.story, d]));
  let opener = null;
  const base = () => location.pathname + location.search;

  const open = (slug, from = null) => {
    const d = dialogs.get(slug);
    if (!d || typeof d.showModal !== 'function') return false;
    $$('dialog[open][data-story]').forEach((o) => o.close());
    opener = from;
    d.showModal();
    d.scrollTop = 0;
    document.documentElement.classList.add('has-sdlg');
    if (location.hash !== `#${slug}`) history.replaceState(null, '', `${base()}#${slug}`);
    return true;
  };

  dialogs.forEach((d) => {
    d.addEventListener('close', () => {
      document.documentElement.classList.remove('has-sdlg');
      if (location.hash === `#${d.dataset.story}`) history.replaceState(null, '', base());
      if (opener) { opener.focus({ preventScroll: true }); opener = null; }
    });
    d.addEventListener('click', (e) => { if (e.target === d) d.close(); }); // a click on the backdrop
    d.querySelector('[data-story-close]')?.addEventListener('click', () => d.close());
  });

  document.addEventListener('click', (e) => {
    const a = e.target.closest('[data-story-open]');
    if (a && open(a.dataset.storyOpen, a)) e.preventDefault();
  });

  const fromHash = () => {
    const slug = decodeURIComponent(location.hash.slice(1));
    if (dialogs.has(slug)) open(slug, document.querySelector(`[data-story-open="${CSS.escape(slug)}"]`));
  };
  window.addEventListener('hashchange', fromHash);
  fromHash();
})();
