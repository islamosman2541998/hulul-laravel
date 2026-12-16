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

  /* hero: the active slide's video always plays (loaded only when its slide is shown) */
  const heroSec = $('.hero');
  const heroVideo = () => heroSec && $('.hero__slide.is-active [data-hero-video]', heroSec);
  const playHero = () => {
    const v = heroVideo();
    if (!v) return;
    if (!v.getAttribute('src')) v.src = window.matchMedia('(max-width: 768px)').matches ? v.dataset.srcMobile : v.dataset.srcDesktop;
    v.play().catch(() => {});
  };
  if (heroSec) {
    playHero();
    document.addEventListener('touchstart', playHero, { once: true, passive: true });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) playHero(); });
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
    const fmt = (n) => n.toLocaleString('en-US');
    const run = (el) => {
      const t = Number(el.dataset.count); const p = el.dataset.prefix || ''; const s = el.dataset.suffix || '';
      if (rm) { el.textContent = p + fmt(t) + s; return; }
      const start = performance.now();
      const tick = (now) => {
        const k = Math.min((now - start) / 2800, 1);
        el.textContent = p + fmt(Math.round(t * (1 - Math.pow(1 - k, 3)))) + s;
        if (k < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };
    const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { run(e.target); io.unobserve(e.target); } }), { threshold: 0.6 });
    nums.forEach((el) => { if (!rm) el.textContent = (el.dataset.prefix || '') + '0' + (el.dataset.suffix || ''); io.observe(el); });
  }

  let syncCardVideos = () => {};

  /* work: filters + load more */
  $$('[data-work]').forEach((sec) => {
    const cards = $$('.wcard', sec);
    const more = $('[data-more]', sec);
    const empty = $('[data-empty]', sec);
    const step = Number(sec.dataset.step) || 9;
    let filter = 'all';
    let shown = step;
    const render = () => {
      let visible = 0;
      cards.forEach((c) => {
        const match = filter === 'all' || c.dataset.cat === filter;
        c.classList.toggle('is-out', !match);
        if (match) { visible += 1; c.classList.toggle('is-more', more ? visible > shown : false); }
        else c.classList.remove('is-more');
      });
      if (empty) empty.hidden = visible > 0;
      if (more) more.parentElement.hidden = visible <= shown;
      syncCardVideos();
    };
    $$('[data-filter]', sec).forEach((b) => b.addEventListener('click', () => {
      filter = b.dataset.filter;
      shown = step;
      $$('[data-filter]', sec).forEach((o) => { o.classList.toggle('is-on', o === b); o.setAttribute('aria-pressed', String(o === b)); });
      render();
    }));
    if (more) more.addEventListener('click', () => { shown += step; render(); });
    render();
  });

  /* card videos play while on screen */
  const vids = $$('[data-card-video], [data-card-embed]');
  if (vids.length) {
    const onScreen = new WeakMap();
    const syncVideo = (v) => {
      const shouldPlay = onScreen.get(v) && !document.hidden && !v.closest('.is-out, .is-more');
      if (v.tagName === 'IFRAME') {
        if (shouldPlay && !v.hasAttribute('src')) v.src = v.dataset.src;
        if (!shouldPlay && v.hasAttribute('src')) { v.removeAttribute('src'); v.classList.remove('is-playing'); }
        return;
      }
      if (shouldPlay) { if (!v.src) v.src = v.dataset.src; v.play().catch(() => {}); }
      else v.pause();
    };
    const vio = new IntersectionObserver((es) => es.forEach(({ target, isIntersecting }) => {
      onScreen.set(target, isIntersecting);
      syncVideo(target);
    }), { threshold: 0.2 });
    vids.forEach((v) => {
      if (v.tagName === 'IFRAME') v.addEventListener('load', () => { if (v.hasAttribute('src')) v.classList.add('is-playing'); });
      vio.observe(v);
    });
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

  /* the hero's main button ([data-fly]: "free consultation" on home, the round "start your project"
     on inner pages): on the first scroll it flies along an arc and docks above the WhatsApp mascot;
     back at the top it flies home again */
  const heroCta = () => $('.hero__slide.is-active [data-fly]') || $('[data-fly]');
  if (heroCta()) {
    const fc = document.createElement('a');
    fc.className = 'pill fcta';
    fc.hidden = true;
    /* inner pages: the ring sits right by the WhatsApp mascot, so it docks across from it,
       on the other side of the screen (above the back-to-top button) */
    const far = heroCta().classList.contains('ring');
    if (far) { fc.classList.add('fcta--far'); document.body.append(fc); }
    else if (wa) wa.insertBefore(fc, $('.wa__row', wa));
    else { fc.classList.add('fcta--solo'); document.body.append(fc); }

    /* rocket trail: while it flies a glowing gold streak, sparks and a little smoke stay behind it,
       drawn on a screen-size canvas under the button, and fade out after it lands */
    const trail = (() => {
      const cv = document.createElement('canvas');
      cv.className = 'fcta-trail';
      cv.setAttribute('aria-hidden', 'true');
      cv.hidden = true;
      document.body.prepend(cv);
      const g = cv.getContext('2d');
      let parts = [];
      let path = [];
      let on = false;
      let loop = 0;
      let last = null;
      let r0 = 20;
      const TAIL = 380; /* ms of streak kept behind the button */
      const MAX = 220;
      const draw = (now) => {
        g.setTransform(1, 0, 0, 1, 0, 0);
        g.clearRect(0, 0, cv.width, cv.height);
        const dpr = cv.width / window.innerWidth;
        g.setTransform(dpr, 0, 0, dpr, 0, 0);
        path = path.filter((p) => now - p.t < TAIL);
        parts = parts.filter((p) => now - p.t < p.life);
        /* smoke first, under the glow */
        g.globalCompositeOperation = 'source-over';
        parts.forEach((p) => {
          if (!p.smoke) return;
          const k = (now - p.t) / p.life;
          const dt = now - p.t;
          const x = p.x + p.vx * dt;
          const y = p.y + p.vy * dt;
          const r = p.r * (1 + 1.8 * k);
          const puff = g.createRadialGradient(x, y, 0, x, y, r);
          puff.addColorStop(0, `rgba(196, 200, 232, ${0.2 * (1 - k)})`);
          puff.addColorStop(1, 'rgba(196, 200, 232, 0)');
          g.fillStyle = puff;
          g.beginPath();
          g.arc(x, y, r, 0, Math.PI * 2);
          g.fill();
        });
        g.globalCompositeOperation = 'lighter';
        /* the streak: wide soft glow, then a thin hot core, thinning out towards its end */
        for (let pass = 0; pass < 2; pass += 1) {
          for (let i = 1; i < path.length; i += 1) {
            const a = path[i - 1];
            const b = path[i];
            const k = 1 - (now - b.t) / TAIL;
            g.strokeStyle = pass ? `rgba(255, 236, 160, ${0.85 * k})` : `rgba(242, 191, 4, ${0.32 * k})`;
            g.lineWidth = Math.max(0.5, (pass ? r0 * 0.32 : r0 * 1.1) * k);
            g.lineCap = 'round';
            g.beginPath();
            g.moveTo(a.x, a.y);
            g.lineTo(b.x, b.y);
            g.stroke();
          }
        }
        /* sparks: gold turning orange as they cool */
        parts.forEach((p) => {
          if (p.smoke) return;
          const k = (now - p.t) / p.life;
          const dt = now - p.t;
          const r = p.r * (1 - k * 0.7);
          const x = p.x + p.vx * dt;
          const y = p.y + p.vy * dt;
          const grd = g.createRadialGradient(x, y, 0, x, y, r);
          grd.addColorStop(0, `hsla(${48 - 26 * k}, 100%, ${70 - 20 * k}%, ${1 - k})`);
          grd.addColorStop(1, `hsla(${40 - 26 * k}, 100%, 50%, 0)`);
          g.fillStyle = grd;
          g.beginPath();
          g.arc(x, y, r, 0, Math.PI * 2);
          g.fill();
        });
        if (on || path.length || parts.length) { loop = requestAnimationFrame(draw); return; }
        loop = 0;
        cv.hidden = true;
      };
      return {
        start(height) {
          r0 = height / 2;
          last = null;
          path = [];
          const dpr = Math.min(window.devicePixelRatio || 1, 2);
          cv.width = Math.round(window.innerWidth * dpr);
          cv.height = Math.round(window.innerHeight * dpr);
          cv.hidden = false;
          on = true;
          if (!loop) loop = requestAnimationFrame(draw);
        },
        /* the button's centre this frame: sparks and smoke are left along the way it moved */
        point(x, y, now) {
          path.push({ x, y, t: now });
          if (last) {
            const mx = x - last.x;
            const my = y - last.y;
            const dist = Math.hypot(mx, my);
            const n = Math.min(Math.round(dist / 5), 8);
            const ux = dist ? mx / dist : 0;
            const uy = dist ? my / dist : 0;
            for (let i = 0; i < n && parts.length < MAX; i += 1) {
              const f = Math.random();
              const px = last.x + mx * f + (Math.random() - 0.5) * r0 * 0.6;
              const py = last.y + my * f + (Math.random() - 0.5) * r0 * 0.6;
              const kick = 0.04 + Math.random() * 0.08;
              const side = (Math.random() - 0.5) * 0.08;
              const smoke = Math.random() < 0.3;
              parts.push({
                x: px, y: py, t: now,
                vx: -ux * kick - uy * side, vy: -uy * kick + ux * side + (smoke ? -0.015 : 0.02),
                r: smoke ? r0 * (0.5 + Math.random() * 0.4) : r0 * (0.25 + Math.random() * 0.35),
                life: smoke ? 700 + Math.random() * 400 : 380 + Math.random() * 320,
                smoke,
              });
            }
          }
          last = { x, y };
        },
        stop() { on = false; last = null; },
      };
    })();

    const AT = 40;
    const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
    let docked = false;
    let raf = 0;

    /* home = true: from the dock back onto the hero button */
    const fly = (home) => {
      cancelAnimationFrame(raf);
      fc.getAnimations().forEach((a) => a.cancel());
      fc.style.transform = '';
      const b = heroCta();
      const d = fc.getBoundingClientRect();
      const h = b.getBoundingClientRect();
      const dx = h.left + h.width / 2 - (d.left + d.width / 2);
      const dy = h.top + h.height / 2 - (d.top + d.height / 2);
      const s0 = h.width / d.width;
      /* the path first swings away from the WhatsApp side (towards the middle of the screen) and up,
         then loops back down onto the mascot, so the trip reads even when the two start close */
      const W = window.innerWidth;
      const H = window.innerHeight;
      const away = rtl ? 1 : -1;
      const dcx = d.left + d.width / 2;
      const dcy = d.top + d.height / 2;
      const edge = d.width / 2 + 24;
      const clampX = (v) => Math.min(Math.max(v, edge), W - edge);
      const top = 110 - dcy;
      let ax = clampX(dcx + dx + away * W * 0.3) - dcx;
      let ay = Math.max(dy - H * 0.2, top);
      let bx = clampX(dcx + away * W * 0.42) - dcx;
      let by = Math.max(-H * 0.45, top);
      if (far) {
        /* across the screen: one wide arc rising above both ends */
        ax = dx * 0.7;
        ay = Math.max(Math.min(dy, 0) - H * 0.24, top);
        bx = dx * 0.25;
        by = Math.max(Math.min(dy, 0) - H * 0.3, top);
      }
      const t0 = performance.now();
      const dur = 1250;
      fc.classList.add('is-flying');
      trail.start(d.height);
      const frame = (now) => {
        const k = Math.min((now - t0) / dur, 1);
        const e = ease(k);
        const u = home ? 1 - e : e; /* 0 = on the hero button, 1 = docked */
        const v = 1 - u;
        const x = v * v * v * dx + 3 * v * v * u * ax + 3 * v * u * u * bx;
        const y = v * v * v * dy + 3 * v * v * u * ay + 3 * v * u * u * by;
        const vx = 3 * v * v * (ax - dx) + 6 * v * u * (bx - ax) - 3 * u * u * bx;
        /* lean into the motion with the real speed, so it starts and ends level */
        const speed = (k < 0.5 ? 12 * k * k : 3 * (2 - 2 * k) ** 2) / 3;
        const tilt = Math.max(-12, Math.min(12, vx * 0.012)) * speed * (home ? -1 : 1);
        const lift = Math.sin(Math.PI * u);
        const sc = (1 + (s0 - 1) * v) * (1 + 0.1 * lift);
        fc.style.transform = `translate(${x}px, ${y}px) rotate(${tilt}deg) scale(${sc})`;
        trail.point(dcx + x, dcy + y, now);
        if (k < 1) { raf = requestAnimationFrame(frame); return; }
        fc.style.transform = '';
        fc.classList.remove('is-flying');
        trail.stop();
        /* the trip down is the trip home played backwards: no bounce on landing */
        if (home) {
          fc.hidden = true;
          doc.classList.remove('fcta-on');
        }
      };
      /* place it on the start point now, so it never shows a frame at the dock before lifting off */
      frame(t0);
    };

    /* copy the current hero button's link and label onto the floating one and show it */
    const dress = () => {
      const b = heroCta();
      fc.href = b.href;
      fc.textContent = b.textContent.trim();
      fc.toggleAttribute('data-track-consultation', b.hasAttribute('data-track-consultation'));
      fc.hidden = false;
      return b;
    };

    const update = () => {
      const want = window.scrollY > AT;
      if (want === docked) return;
      docked = want;
      if (want) {
        dress();
        /* the copy takes the hero button's place and lifts off from it */
        doc.classList.add('fcta-on');
        if (!rm) fly(false);
      } else if (rm) {
        fc.hidden = true;
        doc.classList.remove('fcta-on');
      } else {
        fly(true);
      }
    };

    if (window.scrollY > AT) {
      /* opened mid-page (reload, anchor): dock it straight away */
      dress();
      doc.classList.add('fcta-on');
      docked = true;
    }
    window.addEventListener('scroll', update, { passive: true });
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
    const offset = (i) => panels[0].offsetLeft - panels[i].offsetLeft;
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
