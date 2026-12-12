const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../public/assets/js/tracking.js'), 'utf8');

function run(active) {
  const calls = [];
  const listeners = {};
  const enabled = (id) => ({ enabled: true, id });
  const window = {
    hululTrackingConfig: {
      active,
      platforms: {
        gtm: enabled('GTM-TEST'), ga4: enabled('G-TEST'), google_ads: enabled('AW-123'),
        meta: enabled('123'), tiktok: enabled('ABC'), snapchat: enabled('00000000-0000-0000-0000-000000000000'),
        x: enabled('abc'), linkedin: enabled('123'), pinterest: enabled('123'), clarity: enabled('abc'),
      },
      googleAdsLeadLabel: 'lead123', googleAdsWhatsappLabel: 'wa123',
      xLeadEventId: 'tw-abc-lead', xContactEventId: 'tw-abc-contact',
      linkedinLeadConversionId: '100', linkedinContactConversionId: '101',
    },
    dataLayer: { push: (value) => calls.push(['gtm', value.event]) },
    gtag: (...args) => calls.push(['google', args[0], args[1]]),
    fbq: (...args) => calls.push(['meta', args[0], args[1]]),
    ttq: { track: (name) => calls.push(['tiktok', name]) },
    snaptr: (...args) => calls.push(['snapchat', args[1]]),
    twq: (...args) => calls.push(['x', args[1]]),
    lintrk: (...args) => calls.push(['linkedin', args[1].conversion_id]),
    pintrk: (...args) => calls.push(['pinterest', args[1]]),
    clarity: (...args) => calls.push(['clarity', args[1]]),
  };
  const document = {
    cookie: '',
    querySelector: () => null,
    addEventListener: (name, callback) => { listeners[name] = callback; },
  };
  vm.runInNewContext(source, { window, document, location: { protocol: 'https:' } });
  return { window, calls, listeners };
}

test('lead dispatches once to each configured destination after consent', () => {
  const { window, calls } = run(true);
  window.hululTrack('PageView');
  assert.equal(calls.length, 0);
  window.hululTrack('Lead', { form: 'contact' });
  assert.equal(calls.length, 10);
  assert.equal(calls.filter(([name]) => name === 'gtm').length, 1);
  assert.ok(calls.some(([name, , event]) => name === 'google' && event === 'generate_lead'));
  assert.ok(calls.some(([name, , event]) => name === 'google' && event === 'conversion'));
  assert.ok(calls.some(([name, , event]) => name === 'meta' && event === 'Lead'));
});

test('rejected consent blocks events; WhatsApp clicks count as contact after consent', () => {
  const rejected = run(false);
  rejected.window.hululTrack('Lead');
  assert.equal(rejected.calls.length, 0);

  const accepted = run(true);
  const link = {
    href: 'https://wa.me/201000000000',
    matches: () => false,
    closest: () => null,
  };
  accepted.listeners.click({ target: { closest: () => link } });
  assert.ok(accepted.calls.some(([name, , event]) => name === 'meta' && event === 'Contact'));
  assert.ok(accepted.calls.some(([name, , event]) => name === 'google' && event === 'conversion'));
});

test('consent banner saves acceptance and updates Google consent before reloading', () => {
  const handlers = {};
  const calls = [];
  const banner = { hidden: true, querySelector: () => ({ focus() {} }) };
  const document = {
    cookie: '',
    querySelector: (selector) => selector === '[data-consent-banner]' ? banner : {
      addEventListener: (_, callback) => { handlers[selector] = callback; },
    },
    addEventListener() {},
  };
  const location = { protocol: 'https:', reload: () => calls.push('reload') };
  const window = { hululTrackingConfig: { active: false }, gtag: (...args) => calls.push(args) };
  vm.runInNewContext(source, { window, document, location });
  assert.equal(banner.hidden, false);
  handlers['[data-consent-accept]']();
  assert.match(document.cookie, /hulul_tracking_consent=accepted/);
  assert.equal(calls[0][0], 'consent');
  assert.equal(calls[0][1], 'update');
  assert.equal(calls[1], 'reload');
});
