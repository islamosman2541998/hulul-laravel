/* Hulul site chat assistant: talks to the server (ChatbotController); the browser keeps only the chat token and what it shows. */
(() => {
  const root = document.querySelector('[data-chat]');
  if (!root) return;

  const config = JSON.parse(root.dataset.config || '{}');
  const $ = (s, el = root) => el.querySelector(s);
  const panel = $('#hchat-panel');
  const openers = [...document.querySelectorAll('[data-chat-open]')];
  const log = $('[data-chat-log]');
  const chips = $('[data-chat-chips]');
  const form = $('[data-chat-form]');
  const input = form.querySelector('textarea');
  const sendBtn = form.querySelector('button');
  const mobile = window.matchMedia('(max-width: 560px)');

  const blank = () => ({ token: null, items: [], leadDone: false });
  let state = blank();
  try { state = { ...blank(), ...JSON.parse(sessionStorage.getItem(config.storageKey) || '{}') }; } catch (e) { /* private mode */ }
  // a failed send is not kept for the next page
  state.items = state.items.filter((m) => !m.error);
  const save = () => { try { sessionStorage.setItem(config.storageKey, JSON.stringify(state)); } catch (e) { /* private mode */ } };
  let busy = false;

  // phones typed on an Arabic keyboard
  const latinDigits = (text) => text.replace(/[\u0660-\u0669\u06F0-\u06F9]/g, (d) => String(d.charCodeAt(0) & 15));
  const escape = (text) => text.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  // plain text from the assistant: [name](url) links show as their name, a bare URL as a short "open link",
  // and a phone number becomes a call link kept left to right (in an Arabic line its digit groups would show reversed); line breaks stay
  const link = (url, label) => `<a href="${url}" target="${url.startsWith(location.origin) ? '_self' : '_blank'}" rel="noopener">${label}</a>`;
  const format = (text) => escape(text)
    .replace(/\[([^\]\n]+)\]\((https?:\/\/[^\s<>"')]+)\)|https?:\/\/[^\s<>"']+[^\s<>"'.,;:!?)\]]|(?:\+|\b0)\d[\d \-]{6,}\d/g,
      (match, label, url) => {
        if (url) return link(url, label);
        if (/^https?:/.test(match)) return link(match, config.openLink);
        return `<a href="tel:${match.replace(/[^\d+]/g, '')}" dir="ltr">${match}</a>`;
      })
    .replace(/\*\*(.+?)\*\*/g, '$1')
    .replace(/\n/g, '<br>');

  const bubble = (role, text, extra = '') => {
    const el = document.createElement('div');
    el.className = `hchat__msg hchat__msg--${role === 'user' ? 'me' : 'bot'} ${extra}`.trim();
    el.setAttribute('dir', 'auto');
    el.innerHTML = format(text);
    log.append(el);
    return el;
  };

  const fromTemplate = (name) => $(`template[data-chat-${name}]`).content.firstElementChild.cloneNode(true);

  const leadForm = () => {
    const el = fromTemplate('lead');
    el.addEventListener('submit', async (event) => {
      event.preventDefault();
      const fields = { name: el.elements.name, phone: el.elements.phone };
      fields.phone.value = latinDigits(fields.phone.value);
      let ok = true;
      fields.name.setAttribute('aria-invalid', String(!fields.name.value.trim()));
      fields.phone.setAttribute('aria-invalid', String(!(/^[+0-9 ()-]{8,40}$/.test(fields.phone.value.trim()) && (fields.phone.value.match(/\d/g) || []).length >= 8)));
      Object.values(fields).forEach((f) => { if (f.getAttribute('aria-invalid') === 'true') ok = false; });
      if (!ok) { el.querySelector('[aria-invalid="true"]').focus(); return; }

      const btn = el.querySelector('button');
      btn.disabled = true;
      try {
        const res = await post(config.leadEndpoint, { token: state.token, name: fields.name.value.trim(), phone: fields.phone.value.trim(), website: el.elements.website.value });
        const data = await res.json().catch(() => ({}));
        if (res.status === 422 && data.errors) {
          Object.keys(data.errors).forEach((k) => fields[k]?.setAttribute('aria-invalid', 'true'));
          btn.disabled = false;
          return;
        }
        if (!res.ok) throw new Error(String(res.status));
        state.leadDone = true;
        state.items.push({ role: 'assistant', text: data.message });
        save();
        window.hululTrack?.('Lead', { form: 'chatbot' });
        render();
      } catch (e) {
        btn.disabled = false;
        el.after(bubble('assistant', config.network, 'hchat__msg--error'));
      }
    });
    return el;
  };

  const render = () => {
    log.textContent = '';
    if (config.welcome) bubble('assistant', config.welcome);
    const lastLead = state.items.map((m) => !!m.lead).lastIndexOf(true);
    state.items.forEach((m, i) => {
      bubble(m.role, m.text, m.error ? 'hchat__msg--error' : '');
      if (m.lead && i === lastLead && !state.leadDone) log.append(leadForm());
      if (m.whatsapp) log.append(fromTemplate('wa'));
    });
    chips.hidden = !chips.children.length || state.items.some((m) => m.role === 'user');
    log.scrollTop = log.scrollHeight;
  };

  const post = (url, body) => fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf, 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(body),
  });

  const send = async (text) => {
    text = text.trim();
    if (!text || busy) return;
    busy = true;
    sendBtn.disabled = true;
    state.items.push({ role: 'user', text });
    save();
    render();
    input.value = '';
    grow();

    const typing = document.createElement('div');
    typing.className = 'hchat__typing';
    typing.setAttribute('aria-label', config.typing);
    typing.innerHTML = '<i></i><i></i><i></i>';
    log.append(typing);
    log.scrollTop = log.scrollHeight;

    try {
      const res = await post(config.endpoint, { token: state.token, message: text, page_url: location.href });
      if (res.status === 429) {
        state.items.push({ role: 'assistant', text: config.tooFast, error: true, whatsapp: true });
        throw null;
      }
      if (!res.ok) throw new Error(String(res.status));
      const data = await res.json();
      state.token = data.token || state.token;
      state.items.push({ role: 'assistant', text: data.reply, lead: !!data.lead, whatsapp: !!data.whatsapp });
    } catch (e) {
      if (e !== null) state.items.push({ role: 'assistant', text: config.network, error: true });
    }
    save();
    busy = false;
    sendBtn.disabled = false;
    render();
    if (!mobile.matches) input.focus();
  };

  const grow = () => {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 120) + 'px';
    input.style.overflowY = input.scrollHeight > 120 ? 'auto' : 'hidden';
  };

  const setOpen = (open) => {
    panel.hidden = !open;
    root.classList.toggle('is-open', open);
    openers.forEach((opener) => opener.setAttribute('aria-expanded', String(open)));
    document.documentElement.classList.toggle('hchat-lock', open && mobile.matches);
    if (open) {
      render();
      if (!mobile.matches) setTimeout(() => input.focus(), 50);
    }
  };

  const backToOpener = () => openers[0]?.focus();
  openers.forEach((opener) => opener.addEventListener('click', () => setOpen(panel.hidden)));
  $('[data-chat-close]').addEventListener('click', () => { setOpen(false); backToOpener(); });
  $('[data-chat-reset]').addEventListener('click', () => { state = blank(); save(); render(); input.focus(); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !panel.hidden) { setOpen(false); backToOpener(); } });
  chips.addEventListener('click', (event) => { const chip = event.target.closest('[data-chat-chip]'); if (chip) send(chip.textContent); });
  form.addEventListener('submit', (event) => { event.preventDefault(); send(input.value); });
  input.addEventListener('input', grow);
  input.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); send(input.value); }
  });
})();
