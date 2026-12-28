/* Hulul — work viewer (spec 4.5). Full screen, opened from a work card; no dependencies.
   Data comes from <script type="application/json" data-work-data> next to the cards.
   - each item at its natural size (contain) over a blurred copy of itself
   - details panel, thumbnails, arrows, keyboard (arrows flip in Arabic), swipe
   - the link becomes /work/{slug} while open; Back closes it
   - only the current item is loaded */
(() => {
  const blocks = [...document.querySelectorAll('[data-work-data]')];
  if (!blocks.length) return;

  const works = Object.create(null);
  document.addEventListener('work:loaded', (event) => Object.assign(works, event.detail));
  let L = {};
  blocks.forEach((b) => {
    try {
      const d = JSON.parse(b.textContent);
      L = d.labels || L;
      Object.assign(works, d.works || {});
    } catch (e) { /* bad data: cards stay plain links */ }
  });

  const doc = document.documentElement;
  const rtl = doc.dir === 'rtl';
  const listUrl = location.href;
  const h = (tag, cls, attrs = {}) => {
    const el = document.createElement(tag);
    if (cls) el.className = cls;
    Object.entries(attrs).forEach(([k, v]) => { if (v !== null && v !== undefined) el.setAttribute(k, v); });
    return el;
  };
  const svg = (d) => `<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="${d}" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
  const ICON = {
    close: svg('M6 6l12 12M18 6 6 18'),
    prev: svg('M15 6l-6 6 6 6'),
    next: svg('M9 6l6 6-6 6'),
    out: svg('M7 17 17 7M9 7h8v8'),
    down: svg('M12 4v11m-4.5-4.5L12 15l4.5-4.5M5 19.5h14'),
    play: '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7.5v9l7.5-4.5z" fill="currentColor"/></svg>',
    video: svg('m15.5 10.5 5-3v9l-5-3M5.5 6h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-8a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z'),
    pdf: svg('M14 3.5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8.5zM14 3.5v5h5'),
    site: svg('M5 4.5h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-11a2 2 0 0 1 2-2zM3 9h18'),
  };

  /* ---------- the dialog ---------- */
  const dlg = h('dialog', 'wv', { 'aria-labelledby': 'wv-title' });
  dlg.innerHTML = `
    <div class="wv__main">
      <div class="wv__stage" data-stage>
        <div class="wv__bg" data-bg aria-hidden="true"></div>
        <div class="wv__item" data-item aria-live="polite"></div>
        <button type="button" class="wv__nav wv__nav--prev" data-prev aria-label="${L.prev || ''}">${rtl ? ICON.next : ICON.prev}</button>
        <button type="button" class="wv__nav wv__nav--next" data-next aria-label="${L.next || ''}">${rtl ? ICON.prev : ICON.next}</button>
        <span class="wv__count" data-count></span>
      </div>
      <ol class="wv__thumbs" data-thumbs aria-label="${L.thumbs || ''}"></ol>
    </div>
    <aside class="wv__info">
      <p class="wv__type" data-type></p>
      <h2 class="wv__title" id="wv-title" data-title></h2>
      <dl class="wv__facts" data-facts></dl>
      <p class="wv__summary" data-summary></p>
      <div class="wv__actions" data-actions></div>
    </aside>
    <button type="button" class="wv__close" data-close aria-label="${L.close || ''}">${ICON.close}</button>`;
  document.body.appendChild(dlg);
  const $ = (s) => dlg.querySelector(s);
  const stage = $('[data-stage]');
  const bg = $('[data-bg]');
  const box = $('[data-item]');
  const thumbs = $('[data-thumbs]');

  let work = null;
  let index = 0;
  let pushed = false;
  let opener = null;

  const fmt = (s, vars) => String(s || '').replace(/:(\w+)/g, (m, k) => (k in vars ? vars[k] : m));

  /* ---------- items ---------- */
  const setBg = (url) => { bg.style.backgroundImage = url ? `url("${url}")` : ''; };

  /* a website scrolls down by itself once its shot has loaded, the phone following at the same pace through its
     own page; any wheel, touch, click or key from the visitor hands the control back to them */
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const autoScroll = (wrap, page, phone) => {
    const followPage = () => {
      if (!phone) return;
      const max = page.scrollHeight - page.clientHeight;
      phone.scrollTop = max > 0 ? (page.scrollTop / max) * (phone.scrollHeight - phone.clientHeight) : 0;
    };
    page.addEventListener('scroll', followPage, { passive: true });
    if (reduceMotion.matches) return;
    let stopped = false;
    let last = 0;
    let pos = 0; // kept apart from scrollTop, which may round each small step away
    const stop = () => { stopped = true; };
    ['wheel', 'touchstart', 'pointerdown', 'keydown'].forEach((type) => wrap.addEventListener(type, stop, { passive: true }));
    const step = (time) => {
      if (stopped || !wrap.isConnected) return;
      const dt = last ? Math.min(time - last, 50) : 0;
      last = time;
      const max = page.scrollHeight - page.clientHeight;
      pos = Math.min(max, pos + dt * 0.11);
      page.scrollTop = pos;
      if (pos < max) requestAnimationFrame(step);
    };
    const begin = () => setTimeout(() => requestAnimationFrame(step), 1200);
    const shot = page.querySelector('img');
    if (shot.complete) begin();
    else shot.addEventListener('load', begin, { once: true });
  };

  const render = (it) => {
    switch (it.type) {
      case 'image': {
        const fig = h('div', 'wv-img');
        const img = h('img', '', { src: it.src, srcset: it.srcset || null, sizes: '(max-width: 900px) 100vw, 70vw', alt: it.alt || '', decoding: 'async' });
        fig.appendChild(img);
        // zoom: click to enlarge, the point under the pointer follows the mouse
        const zoom = h('button', 'wv-img__zoom', { type: 'button', 'aria-label': L.zoom || '', 'aria-pressed': 'false' });
        zoom.addEventListener('click', (e) => {
          const on = !fig.classList.contains('is-zoom');
          fig.classList.toggle('is-zoom', on);
          zoom.setAttribute('aria-pressed', String(on));
          if (on) move(e);
        });
        const move = (e) => {
          if (!fig.classList.contains('is-zoom')) return;
          const r = fig.getBoundingClientRect();
          img.style.transformOrigin = `${((e.clientX - r.left) / r.width) * 100}% ${((e.clientY - r.top) / r.height) * 100}%`;
        };
        fig.addEventListener('pointermove', move);
        fig.appendChild(zoom);
        setBg(it.thumb || it.src);
        return fig;
      }
      case 'video': {
        const v = h('video', 'wv-video', { src: it.src, poster: it.poster, controls: '', playsinline: '', preload: 'metadata' });
        v.autoplay = true;
        setBg(it.poster);
        return v;
      }
      case 'embed': {
        const wrap = h('div', 'wv-embed');
        const btn = h('button', 'wv-embed__play', { type: 'button', 'aria-label': L.play || '' });
        if (it.thumb) btn.style.backgroundImage = `url("${it.thumb}")`;
        btn.innerHTML = `<span>${ICON.play}</span>`;
        const start = () => {
          const f = h('iframe', '', { src: it.src, title: it.caption || work.title, allow: 'autoplay; fullscreen; picture-in-picture', allowfullscreen: '' });
          wrap.replaceChildren(f);
        };
        btn.addEventListener('click', start);
        wrap.appendChild(btn);
        setBg(it.thumb);
        // opened by a click (the visitor asked to watch): start at once; a page load or Back keeps the play button
        if (navigator.userActivation?.isActive) start();
        return wrap;
      }
      case 'pdf': {
        const wrap = h('div', 'wv-pdf');
        const f = h('iframe', '', { src: `${it.src}#view=FitH`, title: it.title || 'PDF', loading: 'lazy' });
        const bar = h('div', 'wv-pdf__bar');
        bar.innerHTML = `<span>${ICON.pdf} ${it.title || 'PDF'}</span>`;
        const dl = h('a', 'wv-pdf__dl', { href: it.src, download: '' });
        dl.innerHTML = `${ICON.down} ${L.download || ''}`;
        bar.appendChild(dl);
        wrap.append(f, bar);
        setBg(it.cover);
        return wrap;
      }
      case 'website': {
        const wrap = h('div', 'wv-site');
        const browser = h('div', 'wv-site__browser');
        browser.innerHTML = `<div class="wv-site__bar" aria-hidden="true"><i></i><i></i><i></i><span>${work.domain || ''}</span></div>`;
        const scroll = h('div', 'wv-site__scroll', { tabindex: '0' });
        scroll.appendChild(h('img', '', { src: it.src, alt: it.caption || work.title, decoding: 'async' }));
        browser.appendChild(scroll);
        wrap.appendChild(browser);
        if (it.mobile) {
          const phone = h('div', 'wv-site__phone', { 'aria-label': L.mobile || '' });
          const ps = h('div', 'wv-site__scroll', { tabindex: '0' });
          ps.appendChild(h('img', '', { src: it.mobile, alt: '', decoding: 'async' }));
          phone.appendChild(ps);
          wrap.appendChild(phone);
        }
        setBg(it.thumb);
        autoScroll(wrap, ...wrap.querySelectorAll('.wv-site__scroll'));
        return wrap;
      }
      default:
        return h('div');
    }
  };

  const show = (i) => {
    const items = work.items;
    if (!items.length) return;
    index = (i + items.length) % items.length;
    // stop and drop the previous item: only the current one is loaded
    box.querySelectorAll('video').forEach((v) => v.pause());
    const it = items[index];
    const el = render(it);
    const frame = h('figure', `wv__frame wv__frame--${it.type}`);
    frame.appendChild(el);
    if (it.caption && it.type !== 'pdf') {
      const cap = h('figcaption', 'wv__cap');
      cap.textContent = it.caption;
      frame.appendChild(cap);
    }
    box.replaceChildren(frame);
    $('[data-count]').textContent = items.length > 1 ? fmt(L.counter, { n: index + 1, total: items.length }) : '';
    stage.classList.toggle('is-single', items.length < 2);
    [...thumbs.children].forEach((li, n) => {
      const b = li.firstElementChild;
      if (n === index) { b.setAttribute('aria-current', 'true'); li.scrollIntoView({ block: 'nearest', inline: 'nearest' }); }
      else b.removeAttribute('aria-current');
    });
  };

  const fillInfo = () => {
    $('[data-type]').textContent = work.type || '';
    $('[data-title]').textContent = work.title || '';
    const facts = $('[data-facts]');
    facts.replaceChildren();
    [[L.client, work.client], [L.services, (work.services || []).join('، ')], [L.year, work.year]].forEach(([k, v]) => {
      if (!v) return;
      const row = h('div');
      const dt = h('dt'); dt.textContent = k;
      const dd = h('dd'); dd.textContent = v;
      row.append(dt, dd);
      facts.appendChild(row);
    });
    $('[data-summary]').textContent = work.summary || '';
    const acts = $('[data-actions]');
    acts.replaceChildren();
    const link = (href, text, cls, ext = true) => {
      const a = h('a', cls, ext ? { href, target: '_blank', rel: 'noopener' } : { href });
      a.innerHTML = text;
      acts.appendChild(a);
      return a;
    };
    if (work.website) link(work.website, `${L.visit} ${ICON.out}`, 'pill pill--gold wv__visit');
    if (work.appStore) link(work.appStore, L.appStore, 'pill pill--ghost');
    if (work.playStore) link(work.playStore, L.playStore, 'pill pill--ghost');
    work.items.filter((it) => it.type === 'pdf').forEach((it) => {
      const a = link(it.src, `${ICON.down} ${it.title || L.download}`, 'tlink wv__dl', false);
      a.setAttribute('download', '');
    });
    link(work.url, `${L.details} ${ICON.out}`, 'tlink wv__more', false);
  };

  const fillThumbs = () => {
    thumbs.replaceChildren();
    thumbs.hidden = work.items.length < 2;
    work.items.forEach((it, n) => {
      const li = h('li');
      const b = h('button', `wv__thumb wv__thumb--${it.type}`, { type: 'button', 'aria-label': `${n + 1} / ${work.items.length}${it.caption ? ` — ${it.caption}` : ''}` });
      if (it.thumb) b.style.backgroundImage = `url("${it.thumb}")`;
      const icon = { video: ICON.video, embed: ICON.video, pdf: ICON.pdf, website: ICON.site }[it.type];
      if (icon) b.innerHTML = `<span class="wv__thumb-ic">${icon}</span>`;
      b.addEventListener('click', () => show(n));
      li.appendChild(b);
      thumbs.appendChild(li);
    });
  };

  /* a website on its work page: the same frames, scrolling by themselves once they come into view */
  if ('IntersectionObserver' in window) {
    const sites = new IntersectionObserver((entries) => entries.forEach(({ target, isIntersecting }) => {
      if (!isIntersecting) return;
      sites.unobserve(target);
      const phone = target.querySelector('.wsite__phone .wsite__scroll');
      autoScroll(target, target.querySelector('.wsite__browser .wsite__scroll'), phone && getComputedStyle(phone.parentElement).display !== 'none' ? phone : null);
    }), { threshold: 0.4 });
    document.querySelectorAll('.wsite').forEach((site) => sites.observe(site));
  }

  /* ---------- open / close ---------- */
  const open = (slug, push = true, at = 0) => {
    work = works[slug];
    if (!work || !work.items.length) return false;
    fillInfo();
    fillThumbs();
    if (!dlg.open) {
      dlg.showModal();
      doc.classList.add('locked');
    }
    show(at);
    if (push) {
      history.pushState({ work: slug }, '', work.url);
      pushed = true;
    }
    $('[data-close]').focus();
    return true;
  };

  const cleanUp = () => {
    box.querySelectorAll('video').forEach((v) => v.pause());
    box.replaceChildren();
    setBg('');
    doc.classList.remove('locked');
    if (opener && document.contains(opener)) opener.focus();
  };

  dlg.addEventListener('close', () => {
    cleanUp();
    if (pushed) {
      pushed = false;
      if (history.state && history.state.work) history.back();
      else history.replaceState(null, '', listUrl);
    }
  });

  window.addEventListener('popstate', (e) => {
    const slug = e.state && e.state.work;
    if (slug && works[slug]) {
      open(slug, false);
      pushed = true;
    } else if (dlg.open) {
      pushed = false;
      dlg.close();
    }
  });

  document.addEventListener('click', (e) => {
    const a = e.target.closest('[data-work-open]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    opener = a;
    // a picture on the work's own page opens at itself and keeps the address as it is
    if (open(a.dataset.workOpen, !a.hasAttribute('data-work-stay'), Number(a.dataset.workAt) || 0)) e.preventDefault();
  });

  /* ---------- controls ---------- */
  $('[data-close]').addEventListener('click', () => dlg.close());
  $('[data-prev]').addEventListener('click', () => show(index - 1));
  $('[data-next]').addEventListener('click', () => show(index + 1));
  dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
  // "Full details" goes to the address the viewer already put in the bar: the browser would replace that entry,
  // and Back would only change the address. Give the entry back to the list first, so the page gets its own entry.
  dlg.addEventListener('click', (e) => {
    if (!pushed || !e.target.closest('.wv__more') || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    pushed = false;
    history.replaceState(null, '', listUrl);
  });
  dlg.addEventListener('keydown', (e) => {
    if (e.target.closest('input, textarea, iframe')) return;
    const fwd = rtl ? 'ArrowLeft' : 'ArrowRight';
    const back = rtl ? 'ArrowRight' : 'ArrowLeft';
    if (e.key === fwd) { e.preventDefault(); show(index + 1); }
    else if (e.key === back) { e.preventDefault(); show(index - 1); }
  });

  // swipe on touch screens
  let sx = null;
  let sy = null;
  stage.addEventListener('touchstart', (e) => { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
  stage.addEventListener('touchend', (e) => {
    if (sx === null) return;
    const dx = e.changedTouches[0].clientX - sx;
    const dy = e.changedTouches[0].clientY - sy;
    sx = null;
    if (Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy) || box.querySelector('.is-zoom')) return;
    // swiping toward the reading direction goes forward
    show(index + ((dx < 0) !== rtl ? 1 : -1));
  }, { passive: true });
})();
