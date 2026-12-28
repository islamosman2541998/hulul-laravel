/* Hulul v2 — interactions (no dependencies) */
(() => {
  const doc = document.documentElement;
  doc.classList.add('js');
  const rm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const rtl = doc.dir === 'rtl';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  requestAnimationFrame(() => setTimeout(() => doc.classList.add('is-ready'), 80));
  $$('[data-year]').forEach((el) => { el.textContent = new Date().getFullYear(); });

  /* header */
  const hdr = $('[data-header]');
  const menu = $('[data-menu]');
  let lastY = window.scrollY;
  const onScroll = () => {
    const y = window.scrollY;
    hdr.classList.toggle('is-solid', y > 30);
    const open = menu && menu.classList.contains('is-open');
    if (!open && y > 500 && y > lastY + 4) hdr.classList.add('is-hidden');
    if (y < lastY - 4 || y < 500) hdr.classList.remove('is-hidden');
    lastY = y;
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* full-screen menu */
  const openBtn = $('[data-menu-open]');
  if (menu && openBtn) {
    const open = () => {
      menu.inert = false;
      menu.setAttribute('aria-hidden', 'false');
      menu.classList.add('is-open');
      doc.classList.add('locked');
      openBtn.setAttribute('aria-expanded', 'true');
      setTimeout(() => $('[data-menu-close]', menu).focus({ preventScroll: true }), rm ? 0 : 400);
    };
    const close = (focus = true) => {
      menu.classList.remove('is-open');
      menu.setAttribute('aria-hidden', 'true');
      menu.inert = true;
      doc.classList.remove('locked');
      openBtn.setAttribute('aria-expanded', 'false');
      if (focus) openBtn.focus({ preventScroll: true });
    };
    openBtn.addEventListener('click', open);
    $('[data-menu-close]', menu).addEventListener('click', () => close());
    $$('a', menu).forEach((a) => a.addEventListener('click', () => close(false)));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && menu.classList.contains('is-open')) close(); });
  }

  /* hero: the active slide's video always plays (loaded only when its slide is shown).
     With a poster, the video waits for the visitor's first move (scroll, touch, mouse, key): the poster shows the same
     picture, and the page finishes loading without the video's megabytes. Without a poster it starts after load. */
  const heroSec = $('.hero');
  let heroVisible = true;
  let heroArmed = false;
  const heroVideo = () => heroSec && $('.hero__slide.is-active [data-hero-video]', heroSec);
  const playHero = () => {
    const v = heroVideo();
    if (!v || !heroArmed || !heroVisible || document.hidden) return;
    if (!v.getAttribute('src')) v.src = window.matchMedia('(max-width: 768px)').matches ? v.dataset.srcMobile : v.dataset.srcDesktop;
    v.play().catch(() => {});
  };
  const armHero = () => { if (heroArmed) return; heroArmed = true; playHero(); };
  if (heroSec) {
    const firstMoves = ['pointerdown', 'pointermove', 'touchstart', 'scroll', 'wheel', 'keydown'];
    const onFirstMove = () => { firstMoves.forEach((e) => window.removeEventListener(e, onFirstMove)); armHero(); };
    firstMoves.forEach((e) => window.addEventListener(e, onFirstMove, { passive: true }));
    if (!heroVideo()?.poster) {
      if (document.readyState === 'complete') armHero();
      else window.addEventListener('load', () => requestAnimationFrame(armHero), { once: true });
    }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(([entry]) => {
        if (heroVisible === entry.isIntersecting) return;
        heroVisible = entry.isIntersecting;
        if (heroVisible) playHero();
        else heroVideo()?.pause();
      }).observe(heroSec);
    }
    document.addEventListener('visibilitychange', () => { if (document.hidden) heroVideo()?.pause(); else playHero(); });
  }

  /* hero slider: changes by itself (when the progress bar fills), with the arrows, the bars, swipe/drag and the keyboard */
  const hs = $('[data-hero-slider]');
  if (hs) {
    const slides = $$('[data-slide]', hs);
    const dots = $$('[data-slide-to]', hs);
    const rtl = document.documentElement.dir === 'rtl';
    let cur = 0;
    const go = (n) => {
      n = (n + slides.length) % slides.length;
      if (n === cur) return;
      const old = $('[data-hero-video]', slides[cur]);
      if (old) old.pause();
      slides.forEach((s, i) => {
        const on = i === n;
        s.classList.toggle('is-active', on);
        s.toggleAttribute('inert', !on);
        s.setAttribute('aria-hidden', on ? 'false' : 'true');
      });
      dots.forEach((d, i) => { d.classList.toggle('is-active', i === n); if (i === n) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
      cur = n;
      playHero();
    };
    $('[data-slide-next]', hs).addEventListener('click', () => go(cur + 1));
    $('[data-slide-prev]', hs).addEventListener('click', () => go(cur - 1));
    dots.forEach((d, i) => d.addEventListener('click', () => go(i)));
    $('.hero__dots', hs).addEventListener('animationend', (e) => { if (e.animationName === 'hero-progress') go(cur + 1); });

    // pause while the visitor points at it or works inside it
    const pause = (on) => hs.classList.toggle('is-paused', on);
    hs.addEventListener('mouseenter', () => pause(true));
    hs.addEventListener('mouseleave', () => pause(false));
    hs.addEventListener('focusin', () => pause(true));
    hs.addEventListener('focusout', (e) => { if (!hs.contains(e.relatedTarget)) pause(false); });

    hs.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      const forward = (e.key === 'ArrowRight') !== rtl;
      go(cur + (forward ? 1 : -1));
    });

    // swipe (touch) and drag (mouse); links and buttons keep their clicks
    let x0 = null; let y0 = 0; let moved = false;
    hs.addEventListener('dragstart', (e) => e.preventDefault());
    hs.addEventListener('pointerdown', (e) => {
      if (e.button !== 0 || e.target.closest('a, button')) return;
      x0 = e.clientX; y0 = e.clientY; moved = false;
    });
    hs.addEventListener('pointermove', (e) => {
      if (x0 === null) return;
      if (!moved && Math.abs(e.clientX - x0) > 8 && Math.abs(e.clientX - x0) > Math.abs(e.clientY - y0)) { moved = true; hs.classList.add('is-dragging'); }
    });
    const end = (e) => {
      if (x0 === null) return;
      const dx = e.clientX - x0; const dy = e.clientY - y0;
      x0 = null; hs.classList.remove('is-dragging');
      if (!moved || Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy)) return;
      go(cur + ((dx < 0) !== rtl ? 1 : -1));
    };
    hs.addEventListener('pointerup', end);
    hs.addEventListener('pointercancel', () => { x0 = null; hs.classList.remove('is-dragging'); });
    hs.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
  }

  /* counters */
  const nums = $$('[data-count]');
  if (nums.length) {
    // data-decimals: digits after the point (e.g. 10.3), 0 by default
    const fmt = (n, d = 0) => n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
    const run = (el) => {
      const t = Number(el.dataset.count); const p = el.dataset.prefix || ''; const s = el.dataset.suffix || '';
      const d = Number(el.dataset.decimals) || 0; const f = Math.pow(10, d);
      if (rm) { el.textContent = p + fmt(t, d) + s; return; }
      const start = performance.now();
      const tick = (now) => {
        const k = Math.min((now - start) / 2800, 1);
        el.textContent = p + fmt(Math.round(t * (1 - Math.pow(1 - k, 3)) * f) / f, d) + s;
        if (k < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };
    const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { run(e.target); io.unobserve(e.target); } }), { threshold: 0.6 });
    nums.forEach((el) => { if (!rm) el.textContent = (el.dataset.prefix || '') + fmt(0, Number(el.dataset.decimals) || 0) + (el.dataset.suffix || ''); io.observe(el); });
  }

  let syncCardVideos = () => {};
  let watchCardVideos = () => {};

  /* work: filters + load more */
  $$('[data-work]').forEach((sec) => {
    const grid = $('[data-grid]', sec);
    const initial = $$('.wcard', grid);
    const featured = new Set(initial.map((c) => $('[data-work-open]', c)?.dataset.workOpen));
    const results = new Map();
    const error = $('[data-filter-error]', sec);
    let extra = [];
    let selected;
    const more = $('[data-more]', sec);
    const empty = $('[data-empty]', sec);
    const step = Number(sec.dataset.step) || 9;
    // home: "All" keeps to the featured works, a service shows all of its works
    const homeOnly = sec.hasAttribute('data-work-home');
    let filter = 'all';
    let shown = step;
    const render = () => {
      let visible = 0;
      initial.concat(extra).forEach((c) => {
        const match = filter === 'all'
          ? !homeOnly || c.hasAttribute('data-featured')
          : (c.dataset.services || '').split(' ').includes(filter);
        c.classList.toggle('is-out', !match);
        if (match) { visible += 1; c.classList.toggle('is-more', more ? visible > shown : false); }
        else c.classList.remove('is-more');
      });
      if (empty) empty.hidden = visible > 0;
      if (more) more.parentElement.hidden = visible <= shown;
      syncCardVideos();
    };
    const loadCards = async (url) => {
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('Could not load works');
      const { cards, works } = await response.json();
      const template = document.createElement('template');
      template.innerHTML = cards;
      const items = $$('.wcard', template.content).filter((c) => !featured.has($('[data-work-open]', c).dataset.workOpen));
      document.dispatchEvent(new CustomEvent('work:loaded', { detail: works }));
      return items;
    };
    $$('[data-filter]', sec).forEach((b) => b.addEventListener('click', async () => {
      selected = b;
      const url = b.dataset.cardsUrl;
      if (error) error.hidden = true;
      grid.setAttribute('aria-busy', String(!!url));
      let next = [];
      if (url) {
        if (!results.has(url)) results.set(url, loadCards(url));
        try {
          next = await results.get(url);
        } catch {
          results.delete(url);
          if (selected === b) {
            grid.removeAttribute('aria-busy');
            error.hidden = false;
          }
          return;
        }
      }
      if (selected !== b) return;
      extra.forEach((card) => card.remove());
      extra = next;
      grid.append(...extra);
      extra.forEach(watchCardVideos);
      filter = b.dataset.filter;
      shown = step;
      $$('[data-filter]', sec).forEach((o) => { o.classList.toggle('is-on', o === b); o.setAttribute('aria-pressed', String(o === b)); });
      render();
      grid.removeAttribute('aria-busy');
      sec.dispatchEvent(new Event('work:filtered'));
    }));
    if (more) more.addEventListener('click', () => { shown += step; render(); });
    render();
  });

  /* work cards on phones (home): a swiper. Touch scrolls natively (snap), a mouse drags; arrows; autoplay that
     stops while touched, dragged, focused, off screen or in a hidden tab, and starts again a moment later. */
  $$('[data-wswipe]').forEach((track) => {
    const sec = track.closest('[data-work]');
    const nav = $('[data-wswipe-nav]', sec);
    const count = $('[data-wswipe-count]', sec);
    const bar = $('[data-wswipe-bar]', sec);
    const mq = matchMedia('(max-width: 640px)');
    const dirSign = rtl ? -1 : 1;
    const behavior = rm ? 'auto' : 'smooth';
    const interval = 4500;
    const cards = () => $$('.wcard', track).filter((c) => !c.classList.contains('is-out') && !c.classList.contains('is-more'));
    const stepW = () => { const c = cards(); return c[1] ? Math.abs(c[1].offsetLeft - c[0].offsetLeft) : track.clientWidth; };
    const maxPos = () => Math.max(0, track.scrollWidth - track.clientWidth);
    const pos = () => Math.abs(track.scrollLeft);
    const last = () => Math.max(0, cards().length - 1);
    const measured = () => (pos() >= maxPos() - 2 ? last() : Math.min(last(), Math.round(pos() / stepW())));
    // the card in front; while an arrow or the autoplay moves the cards it is the one they are moving to
    let cur = 0; let flying = false; let flyTimer = 0;
    const index = () => (flying ? cur : measured());
    const land = () => { clearTimeout(flyTimer); flying = false; cur = measured(); update(); };
    const scrollToIndex = (i, b = behavior) => {
      cur = Math.min(Math.max(i, 0), last());
      flying = b === 'smooth';
      clearTimeout(flyTimer);
      if (flying) flyTimer = setTimeout(land, 'onscrollend' in window ? 2000 : 700);
      track.scrollTo({ left: Math.min(cur * stepW(), maxPos()) * dirSign, behavior: b });
    };
    track.addEventListener('scrollend', () => { if (flying) land(); });

    const update = () => {
      const n = cards().length;
      const on = mq.matches && n > 1;
      nav.hidden = !on;
      if (!on) return;
      const i = index();
      count.textContent = `${i + 1} / ${n}`;
      bar.style.setProperty('--p', `${((i + 1) / n) * 100}%`);
    };
    let raf = 0;
    track.addEventListener('scroll', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(update); }, { passive: true });

    let visible = false; let holding = false; let timer = 0; let resume = 0;
    const paused = () => rm || !mq.matches || holding || !visible || document.hidden || cards().length < 2;
    const restart = () => {
      clearInterval(timer);
      timer = paused() ? 0 : setInterval(() => goTo(index() + 1), interval);
    };
    const goTo = (i) => { scrollToIndex(i > last() ? 0 : i < 0 ? last() : i); update(); restart(); };
    // a touch, a drag or the keyboard holds the autoplay; it comes back a few seconds after the hand leaves
    const hold = () => { clearTimeout(resume); holding = true; restart(); };
    const release = (wait = 3000) => { clearTimeout(resume); resume = setTimeout(() => { holding = false; restart(); }, wait); };

    $('[data-wswipe-next]', nav).addEventListener('click', () => { goTo(index() + 1); hold(); release(6000); });
    $('[data-wswipe-prev]', nav).addEventListener('click', () => { goTo(index() - 1); hold(); release(6000); });
    track.addEventListener('touchstart', () => { flying = false; hold(); }, { passive: true });
    track.addEventListener('touchend', () => release(), { passive: true });
    track.addEventListener('touchcancel', () => release(), { passive: true });
    track.addEventListener('focusin', hold);
    track.addEventListener('focusout', () => release());
    document.addEventListener('visibilitychange', restart);
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; restart(); }, { threshold: 0.35 }).observe(track);
    const onMedia = () => { if (!mq.matches) track.scrollLeft = 0; update(); restart(); };
    mq.addEventListener ? mq.addEventListener('change', onMedia) : mq.addListener(onMedia);
    // a filter shows other cards: back to the first one
    sec.addEventListener('work:filtered', () => { scrollToIndex(0, 'auto'); update(); restart(); });

    /* mouse drag (touch screens scroll on their own) */
    let startX = 0; let startLeft = 0; let dragging = false; let moved = false;
    track.addEventListener('pointerdown', (e) => {
      if (!mq.matches || e.pointerType !== 'mouse' || e.button !== 0) return;
      dragging = true; moved = false; hold();
      startX = e.clientX; startLeft = track.scrollLeft;
    });
    track.addEventListener('pointermove', (e) => {
      if (!dragging) return;
      const dx = e.clientX - startX;
      if (!moved && Math.abs(dx) > 6) { moved = true; track.classList.add('is-drag'); track.setPointerCapture(e.pointerId); }
      if (moved) track.scrollLeft = startLeft - dx;
    });
    const endDrag = (e) => {
      if (!dragging) return;
      dragging = false;
      if (track.hasPointerCapture(e.pointerId)) track.releasePointerCapture(e.pointerId);
      if (moved) {
        const dx = (e.clientX - startX) * dirSign; // > 0 means towards the previous card
        const raw = pos() / stepW();
        track.classList.remove('is-drag');
        flying = false;
        scrollToIndex(Math.abs(dx) < 40 ? Math.round(raw) : dx > 0 ? Math.floor(raw) : Math.ceil(raw));
      }
      release();
    };
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
    // a drag is not a click: the card (and its viewer) stays closed
    track.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);

    update();
  });

  /* home 2027 sections: their cards rise in one after another when the list comes on screen */
  $$('[data-inview]').forEach((list) => {
    const lio = new IntersectionObserver(([e]) => { if (e.isIntersecting) { list.classList.add('is-in'); lio.disconnect(); } }, { threshold: 0.15 });
    lio.observe(list);
  });

  /* partner logos grid: the logos fade in one after another when it comes on screen */
  $$('[data-lgrid]').forEach((grid) => {
    const gio = new IntersectionObserver(([e]) => { if (e.isIntersecting) { grid.classList.add('is-in'); gio.disconnect(); } }, { threshold: 0.12 });
    gio.observe(grid);
  });

  /* card videos: with a mouse they play while hovered (or focused); on touch screens, while on screen */
  const videoSelector = '[data-card-video], [data-card-embed]';
  if ($(videoSelector) || $('[data-cards-url]')) {
    const vids = new Set();
    const canHover = matchMedia('(hover: hover) and (pointer: fine)').matches;
    const onScreen = new WeakMap();
    const hovered = new WeakMap();
    const syncVideo = (v) => {
      const shouldPlay = v.isConnected && onScreen.get(v) && (!canHover || hovered.get(v)) && !document.hidden && !v.closest('.is-out, .is-more');
      if (v.tagName === 'IFRAME') {
        if (shouldPlay && !v.hasAttribute('src')) v.src = v.dataset.src;
        if (!shouldPlay && v.hasAttribute('src')) { v.removeAttribute('src'); v.classList.remove('is-playing'); }
        return;
      }
      if (onScreen.get(v) && !v.src) { v.preload = 'metadata'; v.src = v.dataset.src; } // ready before the hover
      if (shouldPlay) v.play().catch(() => {});
      else v.pause();
    };
    const vio = new IntersectionObserver((es) => es.forEach(({ target, isIntersecting }) => {
      onScreen.set(target, isIntersecting);
      syncVideo(target);
    }), { threshold: 0.2 });
    watchCardVideos = (root) => $$(videoSelector, root).forEach((v) => {
      if (vids.has(v)) return;
      vids.add(v);
      if (v.tagName === 'IFRAME') v.addEventListener('load', () => { if (v.hasAttribute('src')) v.classList.add('is-playing'); });
      vio.observe(v);
      const btn = v.closest('.wcard__btn');
      if (canHover && btn) {
        const set = (on) => () => { hovered.set(v, on); syncVideo(v); };
        btn.addEventListener('mouseenter', set(true));
        btn.addEventListener('mouseleave', set(false));
        btn.addEventListener('focus', set(true));
        btn.addEventListener('blur', set(false));
      }
    });
    watchCardVideos(document);
    syncCardVideos = () => vids.forEach(syncVideo);
    document.addEventListener('visibilitychange', syncCardVideos);
  }

  /* accordion */
  $$('[data-acc]').forEach((acc) => {
    const items = $$('.acc__item', acc);
    items.forEach((it) => {
      const btn = $('.acc__btn', it);
      btn.addEventListener('click', () => {
        const willOpen = !it.classList.contains('is-open');
        items.forEach((o) => {
          const on = o === it && willOpen;
          o.classList.toggle('is-open', on);
          $('.acc__btn', o).setAttribute('aria-expanded', String(on));
          $('.acc__panel', o).hidden = !on;
        });
      });
    });
  });

  /* testimonials slider: autoplay (data-interval seconds, default 3) + arrows + drag; touch scrolls natively */
  $$('[data-tslider]').forEach((sl) => {
    const track = $('[data-track]', sl);
    const cards = $$('.tcard', sl);
    const dirSign = rtl ? -1 : 1;
    const behavior = rm ? 'auto' : 'smooth';
    const stepW = () => (cards[1] ? Math.abs(cards[1].offsetLeft - cards[0].offsetLeft) : track.clientWidth);
    const maxPos = () => track.scrollWidth - track.clientWidth;
    const pos = () => Math.abs(track.scrollLeft);
    const lastIndex = () => Math.round(maxPos() / stepW());
    const index = () => (pos() >= maxPos() - 2 ? lastIndex() : Math.round(pos() / stepW()));
    const scrollToIndex = (i) => track.scrollTo({ left: Math.min(Math.max(i, 0) * stepW(), maxPos()) * dirSign, behavior });

    /* autoplay: stops while dragging/touching, off screen or in a hidden tab */
    let visible = false; let dragging = false; let touching = false; let timer = 0;
    const paused = () => rm || dragging || touching || !visible || document.hidden;
    const restart = () => {
      clearInterval(timer);
      timer = paused() ? 0 : setInterval(() => goTo(index() + 1), (Number(sl.dataset.interval) || 3) * 1000);
    };
    const goTo = (i) => {
      const last = lastIndex();
      scrollToIndex(i > last ? 0 : i < 0 ? last : i); // wrap around at both ends
      restart();
    };
    document.addEventListener('visibilitychange', restart);
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; restart(); }, { threshold: 0.25 }).observe(sl);

    $('[data-next]', sl).addEventListener('click', () => goTo(index() + 1));
    $('[data-prev]', sl).addEventListener('click', () => goTo(index() - 1));
    track.addEventListener('touchstart', () => { touching = true; restart(); }, { passive: true });
    track.addEventListener('touchend', () => { touching = false; restart(); }, { passive: true });

    /* mouse drag */
    let startX = 0; let startLeft = 0; let moved = false;
    track.addEventListener('pointerdown', (e) => {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      dragging = true; moved = false; restart();
      startX = e.clientX; startLeft = track.scrollLeft;
      track.setPointerCapture(e.pointerId);
    });
    track.addEventListener('pointermove', (e) => {
      if (!dragging) return;
      const dx = e.clientX - startX;
      if (!moved && Math.abs(dx) > 5) { moved = true; track.classList.add('is-drag'); }
      if (moved) track.scrollLeft = startLeft - dx;
    });
    const endDrag = (e) => {
      if (!dragging) return;
      dragging = false;
      if (track.hasPointerCapture(e.pointerId)) track.releasePointerCapture(e.pointerId);
      if (moved) {
        const dx = (e.clientX - startX) * dirSign; // > 0 means towards the previous card
        const raw = pos() / stepW();
        track.classList.remove('is-drag');
        scrollToIndex(Math.abs(dx) > 40 ? (dx > 0 ? Math.floor(raw) : Math.ceil(raw)) : Math.round(raw));
      }
      restart();
    };
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
    track.addEventListener('dragstart', (e) => e.preventDefault());
  });

  /* home call-to-action: WhatsApp branch chooser */
  $$('[data-cta-wa]').forEach((box) => {
    const btn = $('button', box);
    const list = $('.cta__menu', box);
    const set = (o) => { list.hidden = !o; btn.setAttribute('aria-expanded', String(o)); };
    btn.addEventListener('click', () => { const o = list.hidden; set(o); if (o) $('a', list).focus(); });
    document.addEventListener('click', (e) => { if (!box.contains(e.target)) set(false); });
    box.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !list.hidden) { set(false); btn.focus(); } });
  });

  /* forms */
  const check = (field) => {
    const input = $('input, select, textarea', field);
    if (!input) return true;
    let ok = input.checkValidity();
    if (ok && input.type === 'email' && input.value) ok = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(input.value);
    if (ok && input.type === 'tel' && input.value) ok = input.value.replace(/\D/g, '').length >= 8;
    if (ok && input.type === 'file' && input.files[0]) ok = input.files[0].size <= Number(input.dataset.max || Infinity) && /\.(pdf|docx?)$/i.test(input.files[0].name);
    field.classList.toggle('is-bad', !ok);
    const err = $('.err', field);
    if (err) err.hidden = ok;
    input.setAttribute('aria-invalid', String(!ok));
    return ok;
  };
  const checkGroup = (scope) => {
    const fields = $$('.field', scope).filter((f) => $('[required], [data-check]', f));
    const res = fields.map(check);
    const bad = fields[res.indexOf(false)];
    if (bad) $('input, select, textarea', bad).focus();
    return !bad;
  };
  const sent = (form) => { form.classList.add('is-sent'); const d = $('[data-done]', form); d.hidden = false; d.focus(); };
  const notyf = typeof Notyf === 'function' ? new Notyf({ duration: 5000, position: { x: 'center', y: 'top' }, types: [
    { type: 'success', background: '#238C76', icon: false }, { type: 'error', background: '#B43746', icon: false },
  ] }) : null;
  const consentOk = (form) => {
    const input = $('input[name="consent"]', form);
    const ok = !!input?.checked;
    const err = $('[data-consent-err]', form);
    if (err) err.hidden = ok;
    input?.setAttribute('aria-invalid', String(!ok));
    if (!ok) input?.focus();
    return ok;
  };
  /* thank-you page: the Lead event, once per request (a reload or a direct visit does not count again);
     after load, so tracking.js (deferred) is ready */
  if ($('[data-thanks-page]')) {
    let lead = null;
    try { lead = sessionStorage.getItem('hulul-lead'); sessionStorage.removeItem('hulul-lead'); } catch (e) { /* private mode */ }
    if (lead) {
      const fire = () => window.hululTrack?.('Lead', { form: lead });
      if (document.readyState === 'complete') fire(); else window.addEventListener('load', fire, { once: true });
    }
  }
  const send = async (form) => {
    const button = $('[type="submit"]', form);
    button.disabled = true;
    const data = new FormData(form);
    data.set('page_url', location.href);
    if (document.referrer) data.set('referrer', document.referrer);
    const query = new URLSearchParams(location.search);
    ['utm_source', 'utm_medium', 'utm_campaign'].forEach((key) => { if (query.has(key)) data.set(key, query.get(key)); });
    try {
      const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      const result = await response.json();
      if (!response.ok) {
        const first = result.errors ? Object.values(result.errors).flat()[0] : null;
        notyf?.error(first || result.message || form.dataset.error);
        window.turnstile?.reset();
        return false;
      }
      // a sales lead goes on to the thank-you page (ads count conversions by its address), which fires the Lead event
      if (form.dataset.thanks && form.dataset.formName !== 'job_application') {
        try { sessionStorage.setItem('hulul-lead', form.dataset.formName || 'contact'); } catch (e) { /* private mode */ }
        location.assign(form.dataset.thanks);
        return true;
      }
      sent(form);
      // a job application is not a sales lead: it never reaches the ad platforms
      if (form.dataset.formName === 'job_application') { if (window.hululTrackingConfig?.active) window.dataLayer?.push({ event: 'hulul_job_application' }); }
      else window.hululTrack?.('Lead', { form: form.dataset.formName || 'contact' });
      notyf?.success(result.message);
      return true;
    } catch {
      notyf?.error(form.dataset.error);
      window.turnstile?.reset();
      return false;
    } finally {
      button.disabled = false;
    }
  };
  $$('.field').forEach((f) => {
    const i = $('input, select, textarea', f);
    i?.addEventListener('blur', () => { if (f.classList.contains('is-bad') || i.value) check(f); });
    i?.addEventListener('input', () => { if (f.classList.contains('is-bad')) check(f); });
  });
  /* file field (CV): show the chosen file's name, check type and size at once */
  $$('[data-file]').forEach((box) => {
    const input = $('input', box);
    const name = $('[data-file-name]', box);
    const hint = name.textContent;
    input.addEventListener('change', () => {
      const file = input.files[0];
      name.textContent = file ? file.name : hint;
      box.classList.toggle('has-file', !!file);
      check(box.closest('.field'));
    });
  });
  $$('[data-form]').forEach((form) => form.addEventListener('submit', (e) => { e.preventDefault(); if (checkGroup(form) && consentOk(form)) send(form); }));

  const wanted = new URLSearchParams(location.search).get('service');
  if (wanted) {
    $$('select[name="service"]').forEach((s) => { if ($(`option[value="${wanted}"]`, s)) s.value = wanted; });
  }

  /* WhatsApp chooser */
  const wa = $('[data-wa]');
  if (wa) {
    const btn = $('[data-wa-toggle]', wa);
    const list = $('.wa__menu', wa);
    const set = (o) => { list.hidden = !o; btn.setAttribute('aria-expanded', String(o)); };
    btn.addEventListener('click', () => { const o = list.hidden; set(o); if (o) $('a', list).focus(); });
    document.addEventListener('click', (e) => { if (!wa.contains(e.target)) set(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !list.hidden) { set(false); btn.focus(); } });
  }

  /* the "free consultation" button docked above the WhatsApp mascot ([data-fcta], in the footer, on every page).
     Home: scrolling down, the hero's button folds into a paper plane, flies a curve, lands above the mascot and
     opens back into the docked button; back at the top it flies home the same way, every time.
     Inner pages: it is simply there. */
  const fcta = $('[data-fcta]');
  if (fcta) {
    const heroBtn = () => $('.hero__slide.is-active .pill[data-fly]') || $('.pill[data-fly]');
    const AT = 40;
    const down = () => window.scrollY > AT;

    if (!heroBtn()) {
      fcta.hidden = false;
    } else if (rm) {
      /* reduced motion: no flight, the button just switches place */
      const swap = () => { fcta.hidden = !down(); doc.classList.toggle('fcta-on', down()); };
      swap();
      window.addEventListener('scroll', swap, { passive: true });
    } else {
      const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
      const centre = (r) => [r.left + r.width / 2, r.top + r.height / 2];
      let atDock = down();
      let busy = false;
      fcta.hidden = !atDock;
      doc.classList.toggle('fcta-on', atDock);

      const fly = (toDock) => {
        busy = true;
        const hero = heroBtn();
        const from = toDock ? hero : fcta;
        const to = toDock ? fcta : hero;
        const fr = from.getBoundingClientRect();
        if (toDock) {
          /* measure the dock while it is still invisible */
          fcta.hidden = false;
          fcta.classList.add('is-waiting');
        }
        const [sx, sy] = centre(fr);
        const [ex, ey] = centre(to.getBoundingClientRect());
        const W = window.innerWidth;
        const H = window.innerHeight;

        /* a copy of the button folds away where it stands, the real one hides */
        const fold = document.createElement('span');
        fold.className = 'pill fcta-fold';
        fold.setAttribute('aria-hidden', 'true');
        fold.textContent = from.textContent.trim();
        const fs = getComputedStyle(from);
        Object.assign(fold.style, { left: `${fr.left}px`, top: `${fr.top}px`, width: `${fr.width}px`, height: `${fr.height}px`, fontSize: fs.fontSize, padding: fs.padding });
        document.body.append(fold);
        if (toDock) doc.classList.add('fcta-on');
        else fcta.hidden = true;

        const plane = document.createElement('span');
        plane.className = 'fplane';
        plane.setAttribute('aria-hidden', 'true');
        plane.innerHTML = '<svg viewBox="0 0 64 64"><path class="fplane__top" d="M4 30 60 6 26 38z"/><path class="fplane__wing" d="M26 38 60 6 44 58z"/><path class="fplane__keel" d="M26 38l4 18 6-11z"/></svg>';
        document.body.append(plane);

        /* the path: up and out towards the middle of the screen, then a wide swoop down onto the target */
        const p1x = sx + (W / 2 - sx) * 0.9;
        const p1y = Math.max(70, sy - H * 0.55);
        const p2x = ex + (W / 2 - ex) * 0.55;
        const p2y = Math.max(70, Math.min(sy, ey) - H * 0.5);
        const at = (u) => {
          const v = 1 - u;
          return [
            v * v * v * sx + 3 * v * v * u * p1x + 3 * v * u * u * p2x + u * u * u * ex,
            v * v * v * sy + 3 * v * v * u * p1y + 3 * v * u * u * p2y + u * u * u * ey,
          ];
        };
        /* the plane does not fly straight: it rides gentle waves across the curve (fading out at both ends) */
        const WAVES = 2.5;
        const AMP = Math.min(38, W * 0.035);
        const pos = (k) => {
          const u = easeInOut(k);
          const [x, y] = at(u);
          const [x1, y1] = at(Math.max(0, u - 0.005));
          const [x2, y2] = at(Math.min(1, u + 0.005));
          const len = Math.hypot(x2 - x1, y2 - y1) || 1;
          const off = AMP * Math.sin(k * Math.PI * 2 * WAVES) * Math.sin(Math.PI * k);
          return [x - ((y2 - y1) / len) * off, y + ((x2 - x1) / len) * off];
        };
        /* nose along the actual (wavy) path */
        const angle = (k) => {
          const [x1, y1] = pos(Math.max(0, k - 0.008));
          const [x2, y2] = pos(Math.min(1, k + 0.008));
          return Math.atan2(y2 - y1, x2 - x1) * 180 / Math.PI;
        };

        const FOLD = 520;
        const FLY = 2900;
        /* the button starts opening while the plane is still coming in (the last stretch of the flight) */
        const OPEN = 0.78;
        let opened = false;
        const place = (x, y, rot, sc, op) => {
          plane.style.transform = `translate(${x}px, ${y}px) translate(-50%, -50%) rotate(${rot}deg) scale(${sc})`;
          plane.style.opacity = op;
        };
        const t0 = performance.now();
        const frame = (now) => {
          const t = Math.max(0, now - t0); // the first frame's time can be a little before t0
          if (t < FOLD) {
            /* 1. the button folds into the plane */
            const k = t / FOLD;
            fold.style.transform = `scale(${1 - 0.75 * k}, ${1 - 0.5 * k}) rotate(${-8 * k}deg)`;
            fold.style.opacity = String(1 - k);
            place(sx, sy, angle(0) * k, 0.35 + 0.65 * k, k);
          } else if (t < FOLD + FLY) {
            /* 2. it flies on the waves; near the end it shrinks into the button that is already opening */
            fold.style.opacity = '0';
            const k = (t - FOLD) / FLY;
            const [x, y] = pos(k);
            const end = Math.max(0, (k - OPEN) / (1 - OPEN));
            place(x, y, angle(k), (1 + 0.15 * Math.sin(k * Math.PI)) * (1 - 0.75 * end), 1 - end);
            if (!opened && k >= OPEN) {
              opened = true;
              if (toDock) fcta.classList.remove('is-waiting');
              else doc.classList.remove('fcta-on');
              to.animate([
                { transform: 'scale(.25)', opacity: 0 },
                { transform: 'scale(1.08)', opacity: 1, offset: 0.7 },
                { transform: 'scale(1)', opacity: 1 },
              ], { duration: (1 - OPEN) * FLY + 260, easing: 'ease-out' });
            }
          } else {
            plane.remove();
            fold.remove();
            atDock = toDock;
            busy = false;
            sync();
            return;
          }
          requestAnimationFrame(frame);
        };
        frame(t0);
      };

      /* one flight at a time; if the page moved the other way meanwhile, it flies back after landing */
      function sync() {
        if (!busy && down() !== atDock) fly(down());
      }
      window.addEventListener('scroll', sync, { passive: true });
    }
  }

  /* services: laptops show a list + the preview of the service under the pointer;
     below 1024px the previews are a two-card slider (autoplay, drag/swipe, arrows, dots) */
  $$('[data-svx]').forEach((root) => {
    const items = $$('.svx__item', root);
    const panels = $$('.svx__panel', root);
    const track = $('[data-svx-track]', root);
    const dotsBox = $('[data-svx-dots]', root);
    const wide = window.matchMedia('(min-width: 1024px)');
    const ar = doc.lang === 'ar';

    /* laptop: list + preview */
    const show = (i) => {
      items.forEach((it, j) => { it.classList.toggle('is-active', j === i); $('button', it).setAttribute('aria-expanded', String(j === i)); });
      panels.forEach((p, j) => p.classList.toggle('is-active', j === i));
    };
    items.forEach((it, i) => {
      const b = $('button', it);
      b.addEventListener('mouseenter', () => { if (wide.matches) show(i); });
      b.addEventListener('focus', () => { if (wide.matches) show(i); });
      b.addEventListener('click', () => show(i));
    });

    /* smaller screens: slider */
    let page = 0;
    let timer = 0;
    let inView = false;
    let hold = false;
    const per = () => (wide.matches ? 1 : 2);
    const pages = () => Math.max(1, panels.length - per() + 1);
    const offset = (i) => i ? panels[0].offsetLeft - panels[i].offsetLeft : 0;
    const place = (x) => { track.style.transform = wide.matches ? '' : `translate3d(${x}px, 0, 0)`; };
    const dots = () => {
      dotsBox.replaceChildren(...Array.from({ length: pages() }, (_, i) => {
        const d = document.createElement('button');
        d.type = 'button';
        d.setAttribute('aria-label', (ar ? 'الانتقال إلى الخدمة ' : 'Go to service ') + (i + 1));
        d.addEventListener('click', () => { go(i); restart(); });
        return d;
      }));
    };
    const go = (i) => {
      const n = pages();
      page = ((i % n) + n) % n;
      place(offset(page));
      $$('button', dotsBox).forEach((d, j) => d.setAttribute('aria-current', String(j === page)));
    };
    const stop = () => { clearInterval(timer); timer = 0; };
    const restart = () => {
      stop();
      if (!rm && !wide.matches && inView && !hold && !document.hidden) timer = setInterval(() => go(page + 1), 4500);
    };
    const prevBtn = $('[data-svx-prev]', root);
    const nextBtn = $('[data-svx-next]', root);
    prevBtn.addEventListener('click', () => { go(page - 1); restart(); });
    nextBtn.addEventListener('click', () => { go(page + 1); restart(); });

    /* drag / swipe: follows the finger, then snaps to the nearest card */
    let sx = 0; let sy = 0; let base = 0; let dx = 0; let dragging = false; let moved = false;
    track.addEventListener('pointerdown', (e) => {
      if (wide.matches || (e.pointerType === 'mouse' && e.button !== 0)) return;
      dragging = true; moved = false; sx = e.clientX; sy = e.clientY; dx = 0; base = offset(page);
      stop();
    });
    window.addEventListener('pointermove', (e) => {
      if (!dragging) return;
      dx = e.clientX - sx;
      if (!moved && Math.abs(dx) > 8 && Math.abs(dx) > Math.abs(e.clientY - sy)) { moved = true; track.classList.add('is-dragging'); }
      if (moved) place(base + dx);
    });
    const end = () => {
      if (!dragging) return;
      dragging = false;
      track.classList.remove('is-dragging');
      if (moved) {
        const step = panels.length > 1 ? Math.abs(offset(1)) : 1;
        const n = Math.round(Math.abs(dx) / step) || (Math.abs(dx) > 50 ? 1 : 0);
        /* RTL: dragging to the right shows the next cards */
        const dir = (dx > 0) === rtl ? 1 : -1;
        go(Math.min(Math.max(page + dir * n, 0), pages() - 1));
      }
      restart();
    };
    window.addEventListener('pointerup', end);
    window.addEventListener('pointercancel', end);
    track.addEventListener('click', (e) => { if (moved) { e.preventDefault(); moved = false; } }, true);
    track.addEventListener('dragstart', (e) => e.preventDefault());

    root.addEventListener('mouseenter', () => { hold = true; stop(); });
    root.addEventListener('mouseleave', () => { hold = false; restart(); });
    root.addEventListener('focusin', () => { hold = true; stop(); });
    root.addEventListener('focusout', () => { hold = false; restart(); });
    document.addEventListener('visibilitychange', restart);
    new IntersectionObserver(([en]) => { inView = en.isIntersecting; restart(); }, { threshold: 0.3 }).observe(root);

    const mode = () => { dots(); go(wide.matches ? 0 : Math.min(page, pages() - 1)); restart(); };
    wide.addEventListener('change', mode);
    window.addEventListener('resize', () => { if (!wide.matches) go(page); }, { passive: true });
    mode();
  });

  /* blog: category filter */
  $$('[data-blog]').forEach((sec) => {
    const items = $$('.bfeat, .bcard', sec);
    const empty = $('[data-bempty]', sec);
    $$('[data-bfilter]', sec).forEach((b) => b.addEventListener('click', () => {
      const cat = b.dataset.bfilter;
      $$('[data-bfilter]', sec).forEach((o) => { o.classList.toggle('is-on', o === b); o.setAttribute('aria-pressed', String(o === b)); });
      let shown = 0;
      items.forEach((it) => { const on = cat === 'all' || it.dataset.cat === cat; it.classList.toggle('is-out', !on); if (on) shown += 1; });
      if (empty) empty.hidden = shown > 0;
    }));
  });

  /* careers: department filter */
  $$('[data-jobs]').forEach((sec) => {
    const items = $$('[data-dept]', sec);
    $$('[data-jfilter]', sec).forEach((b) => b.addEventListener('click', () => {
      const dept = b.dataset.jfilter;
      $$('[data-jfilter]', sec).forEach((o) => { o.classList.toggle('is-on', o === b); o.setAttribute('aria-pressed', String(o === b)); });
      items.forEach((it) => { it.hidden = dept !== 'all' && it.dataset.dept !== dept; });
    }));
  });

  /* article share links (built from the current address) + copy link */
  const shareUrl = encodeURIComponent(location.href.split('#')[0]);
  const shareTitle = encodeURIComponent(document.title);
  const shareTo = {
    whatsapp: `https://wa.me/?text=${shareTitle}%20${shareUrl}`,
    linkedin: `https://www.linkedin.com/sharing/share-offsite/?url=${shareUrl}`,
    facebook: `https://www.facebook.com/sharer/sharer.php?u=${shareUrl}`,
    x: `https://twitter.com/intent/tweet?url=${shareUrl}&text=${shareTitle}`,
  };
  $$('[data-share]').forEach((a) => { a.href = shareTo[a.dataset.share]; });
  $$('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
    const note = $('[data-copy-note]', btn.closest('.share'));
    try { await navigator.clipboard.writeText(location.href.split('#')[0]); } catch { return; }
    if (note) { note.textContent = btn.dataset.copied; setTimeout(() => { note.textContent = ''; }, 2500); }
  }));

  /* back to top: shows once the hero (or the inner-page hero) is scrolled past, ring = scroll progress */
  const top = $('[data-totop]');
  if (top) {
    const ringEl = $('[data-totop-ring]', top);
    const heroEl = $('.hero, .phero');
    const heroEnd = () => (heroEl ? heroEl.offsetTop + heroEl.offsetHeight : window.innerHeight) - (hdr ? hdr.offsetHeight : 0);
    let ticking = false;
    const sync = () => {
      ticking = false;
      const max = doc.scrollHeight - window.innerHeight;
      const y = window.scrollY;
      const on = max > 0 && y > heroEnd();
      top.classList.toggle('is-on', on);
      top.tabIndex = on ? 0 : -1;
      ringEl.style.strokeDashoffset = String(100 - Math.min(Math.max(max > 0 ? y / max : 0, 0), 1) * 100);
    };
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(sync); } }, { passive: true });
    window.addEventListener('resize', sync);
    top.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: rm ? 'auto' : 'smooth' });
      top.blur();
    });
    sync();
  }

  /* walking mascot: walks with the scroll (progress = position), faces the scroll direction,
     waves at the top, jumps at the bottom, stands still in between */
  const walker = $('[data-walker]');
  if (walker) {
    const body = $('[data-walker-body]', walker);
    const rtl = document.documentElement.dir === 'rtl';
    let cur = 0, target = 0, raf = 0, idle = 0, moving = false, lastY = window.scrollY;
    const maxY = () => doc.scrollHeight - window.innerHeight;
    const pose = (p) => { if (walker.dataset.pose !== p) walker.dataset.pose = p; };
    const rest = () => { const m = maxY(), y = window.scrollY; pose(y < 40 ? 'wave' : m > 0 && y >= m - 4 ? 'jump' : 'stand'); };
    const place = () => { body.style.transform = `translate3d(${(rtl ? -1 : 1) * cur * Math.max(walker.clientWidth - body.offsetWidth, 0)}px, 0, 0)`; };
    const loop = () => {
      cur += (target - cur) * 0.12;
      if (rm || Math.abs(target - cur) < 0.0005) cur = target;
      place();
      raf = cur !== target ? requestAnimationFrame(loop) : 0;
      if (!raf && !moving) rest();
    };
    const update = () => { const m = maxY(); target = m > 0 ? Math.min(Math.max(window.scrollY / m, 0), 1) : 0; if (!raf) raf = requestAnimationFrame(loop); };
    window.addEventListener('scroll', () => {
      const y = window.scrollY;
      if (y !== lastY) walker.classList.toggle('is-flip', (y > lastY) === rtl);
      lastY = y;
      moving = true; pose('walk');
      clearTimeout(idle);
      idle = setTimeout(() => { moving = false; if (!raf) rest(); }, 160);
      update();
    }, { passive: true });
    window.addEventListener('resize', () => { update(); place(); });
    update(); rest();
  }

  /* cursor ring */
  const ring = $('[data-cursor]');
  if (ring && window.matchMedia('(hover: hover) and (pointer: fine)').matches && !rm) {
    let x = 0, y = 0, rx = 0, ry = 0, raf = 0;
    const loop = () => {
      rx += (x - rx) * 0.22; ry += (y - ry) * 0.22;
      ring.style.transform = `translate3d(${rx}px, ${ry}px, 0)`;
      raf = Math.abs(x - rx) + Math.abs(y - ry) > 0.2 ? requestAnimationFrame(loop) : 0;
    };
    document.addEventListener('pointermove', (e) => {
      x = e.clientX; y = e.clientY;
      ring.classList.add('is-on');
      ring.classList.toggle('is-hover', !!e.target.closest('a, button, label'));
      if (!raf) raf = requestAnimationFrame(loop);
    }, { passive: true });
    document.addEventListener('pointerleave', () => ring.classList.remove('is-on'));
  }
  /* YouTube / Vimeo on the work page: load the player only when asked (lite embed) */
  document.addEventListener('click', (e) => {
    const box = e.target.closest('[data-embed]');
    if (!box) return;
    e.preventDefault();
    const f = document.createElement('iframe');
    f.src = box.dataset.embed;
    f.allow = 'autoplay; fullscreen; picture-in-picture';
    f.allowFullscreen = true;
    f.title = box.closest('figure')?.querySelector('figcaption')?.textContent || 'video';
    box.replaceChildren(f);
    box.removeAttribute('data-embed');
  });
  /* article table of contents: mark the section being read */
  const tocLinks = [...document.querySelectorAll('.toc--side [data-toc-link]')];
  if (tocLinks.length && 'IntersectionObserver' in window) {
    const byId = new Map(tocLinks.map((a) => [decodeURIComponent(a.hash.slice(1)), a]));
    const heads = [...byId.keys()].map((id) => document.getElementById(id)).filter(Boolean);
    const seen = new Set();
    const mark = () => {
      const current = heads.filter((h) => seen.has(h)).at(0) || heads.filter((h) => h.getBoundingClientRect().top < 120).at(-1);
      tocLinks.forEach((a) => a.classList.toggle('is-on', !!current && byId.get(current.id) === a));
    };
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => (en.isIntersecting ? seen.add(en.target) : seen.delete(en.target)));
      mark();
    }, { rootMargin: '-80px 0px -60% 0px' });
    heads.forEach((h) => io.observe(h));
  }
})();
