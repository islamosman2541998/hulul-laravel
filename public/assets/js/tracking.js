(() => {
  'use strict';

  const config = window.hululTrackingConfig || {};
  const platforms = config.platforms || {};
  const has = (name) => Boolean(config.active && platforms[name]?.enabled && platforms[name]?.id);
  const consent = () => document.cookie.split('; ').find((part) => part.startsWith('hulul_tracking_consent='))?.split('=')[1];
  const banner = document.querySelector('[data-consent-banner]');

  const googleConsent = (granted) => {
    if (typeof window.gtag !== 'function') return;
    const state = granted ? 'granted' : 'denied';
    window.gtag('consent', 'update', {
      ad_storage: state,
      ad_user_data: state,
      ad_personalization: state,
      analytics_storage: state,
    });
  };

  const choose = (value) => {
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = 'hulul_tracking_consent=' + value + '; Max-Age=31536000; Path=/; SameSite=Lax' + secure;
    googleConsent(value === 'accepted');
    location.reload();
  };

  if (banner) {
    banner.hidden = Boolean(consent());
    document.querySelector('[data-consent-accept]')?.addEventListener('click', () => choose('accepted'));
    document.querySelector('[data-consent-reject]')?.addEventListener('click', () => choose('rejected'));
    document.querySelector('[data-consent-open]')?.addEventListener('click', () => {
      banner.hidden = false;
      banner.querySelector('button')?.focus();
    });
  }

  const track = (event, data = {}) => {
    if (!config.active) return;

    // Base tags emit one page view at initialization. Avoid a second one here.
    if (event === 'PageView') return;

    const kind = event === 'Consultation' ? 'Contact' : event;
    if (has('gtm')) window.dataLayer?.push({ event: 'hulul_' + event.toLowerCase(), ...data });
    if (has('ga4') && typeof window.gtag === 'function') {
      window.gtag('event', {
        Lead: 'generate_lead',
        Contact: data.method === 'whatsapp' ? 'whatsapp_click' : 'contact',
        ViewContent: 'view_item',
        Consultation: 'select_content',
      }[event] || event.toLowerCase(), data);
    }
    if (has('google_ads') && typeof window.gtag === 'function') {
      // the WhatsApp label counts WhatsApp only (phone and email clicks are not WhatsApp conversions)
      const label = event === 'Lead' ? config.googleAdsLeadLabel : event === 'Contact' && data.method === 'whatsapp' ? config.googleAdsWhatsappLabel : '';
      if (label) window.gtag('event', 'conversion', { send_to: platforms.google_ads.id + '/' + label });
    }
    if (has('meta') && typeof window.fbq === 'function') window.fbq('track', kind === 'ViewContent' ? 'ViewContent' : kind, data);
    if (has('tiktok') && typeof window.ttq?.track === 'function') {
      window.ttq.track(kind === 'ViewContent' ? 'ViewContent' : kind);
    }
    if (has('snapchat') && typeof window.snaptr === 'function') {
      window.snaptr('track', { Lead: 'SIGN_UP', Contact: 'CUSTOM_EVENT_1', ViewContent: 'VIEW_CONTENT' }[kind] || 'CUSTOM_EVENT_2');
    }
    if (has('x') && typeof window.twq === 'function') {
      const id = event === 'Lead' ? config.xLeadEventId : kind === 'Contact' ? config.xContactEventId : '';
      if (id) window.twq('event', id);
    }
    if (has('linkedin') && typeof window.lintrk === 'function') {
      const id = event === 'Lead' ? config.linkedinLeadConversionId : kind === 'Contact' ? config.linkedinContactConversionId : '';
      if (id) window.lintrk('track', { conversion_id: Number(id) });
    }
    if (has('pinterest') && typeof window.pintrk === 'function') {
      window.pintrk('track', kind === 'ViewContent' ? 'pagevisit' : 'lead', { lead_type: event });
    }
    if (has('clarity') && typeof window.clarity === 'function') window.clarity('event', event);
  };
  window.hululTrack = track;
  track('PageView');

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link) return;
    if (link.matches('[data-track-profile]')) track('ViewContent', { content_type: 'company_profile' });
    if (link.matches('[data-track-case-study]')) track('ViewContent', { content_type: 'case_study' });
    if (link.matches('[data-track-consultation]')) track('Consultation');
    if (/^https:\/\/(wa\.me|api\.whatsapp\.com)\//i.test(link.href) && !link.closest('.share')) track('Contact', { method: 'whatsapp' });
    if (/^tel:/i.test(link.href)) track('Contact', { method: 'phone' });
    if (/^mailto:/i.test(link.href)) track('Contact', { method: 'email' });
  });
})();
